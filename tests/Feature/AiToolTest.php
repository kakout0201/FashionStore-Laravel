<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\ChatContextToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AiToolTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const SECRET = 'test-internal-secret';

    private Customer $customer;
    private Customer $other;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.ai.secret' => self::SECRET]);
        $this->travelTo(now()->setDate(2026, 9, 13)->setTime(10, 0));
        $this->customer = Customer::where('UserName', 'nguyenvana')->firstOrFail();
        $this->other = Customer::whereHas('orders')->where('CustomerID', '!=', $this->customer->CustomerID)->firstOrFail();
    }

    private function tool(string $name, array $args = [], ?int $as = null, ?string $token = null, ?string $secret = self::SECRET): TestResponse
    {
        // Mỗi lời gọi thật là một request riêng, không được dùng lại danh tính của lời gọi trước.
        return $this->withHeaders(['X-Chat-Context' => $token ?? ChatContextToken::issue($as)])
            ->withToken((string) $secret)
            ->postJson("/api/internal/ai/$name", $args);
    }

    public function test_internal_api_rejects_wrong_secret_and_bad_tokens(): void
    {
        $this->tool('search_products')->assertOk();
        $this->tool('search_products', secret: 'sai')->assertForbidden();
        $this->tool('search_products', secret: '')->assertForbidden();

        $token = ChatContextToken::issue($this->customer->CustomerID);
        $this->tool('list_my_orders', token: $token)->assertOk();
        $this->tool('list_my_orders', token: '')->assertForbidden();
        $this->tool('list_my_orders', token: substr($token, 0, -6) . 'AAAAAA')->assertForbidden();
        // Chuỗi do Laravel mã hóa cho việc khác (ví dụ cookie) không dùng làm token được.
        $this->tool('list_my_orders', token: Crypt::encryptString('{"customer_id":1,"exp":9999999999}'))->assertForbidden();

        $this->travel(61)->seconds();
        $this->tool('list_my_orders', token: $token)->assertForbidden();
    }

    public function test_internal_api_is_closed_when_secret_is_not_configured(): void
    {
        config(['services.ai.secret' => '']);

        $this->tool('search_products', secret: '')->assertForbidden();
    }

    public function test_customer_cannot_read_another_customers_order(): void
    {
        $mine = Order::where('CustomerID', $this->customer->CustomerID)->firstOrFail();
        $theirs = Order::where('CustomerID', $this->other->CustomerID)->firstOrFail();
        $me = $this->customer->CustomerID;

        $this->tool('get_my_order', ['order_id' => $mine->OrderID], $me)->assertOk()->assertJsonPath('order_id', $mine->OrderID);

        $foreign = $this->tool('get_my_order', ['order_id' => $theirs->OrderID, 'customer_id' => $this->other->CustomerID], $me)->assertNotFound();
        $missing = $this->tool('get_my_order', ['order_id' => 999999], $me)->assertNotFound();
        $this->assertSame($missing->getContent(), $foreign->getContent());

        $ids = $this->tool('list_my_orders', ['customer_id' => $this->other->CustomerID], $me)->assertOk()->json('orders.*.order_id');
        $this->assertNotEmpty($ids);
        $this->assertSame(0, Order::whereIn('OrderID', $ids)->where('CustomerID', '!=', $me)->count());
    }

    public function test_order_result_has_no_personal_data(): void
    {
        $order = Order::where('CustomerID', $this->customer->CustomerID)->firstOrFail();
        $order->update(['TransactionCode' => 'GD-SECRET-1']);
        $order->statusHistories()->create(['NewStatus' => 'Pending', 'ChangedBy' => 'nhanvien9', 'ChangedAt' => now(), 'Note' => 'ghi chú nội bộ']);

        $body = $this->tool('get_my_order', ['order_id' => $order->OrderID], $this->customer->CustomerID)->assertOk()->json();
        $text = json_encode($body, JSON_UNESCAPED_UNICODE);

        foreach ([$order->FullName, $order->PhoneNumber, $order->ShippingAddress, 'GD-SECRET-1', 'nhanvien9', 'ghi chú nội bộ'] as $private) {
            $this->assertStringNotContainsString($private, $text);
        }
        $this->assertSame((int) $order->TotalAmount, $body['total']);
    }

    public function test_guest_and_locked_account_must_log_in_for_private_tools(): void
    {
        $order = Order::where('CustomerID', $this->customer->CustomerID)->firstOrFail();
        $calls = ['list_my_orders' => [], 'get_my_order' => ['order_id' => $order->OrderID], 'check_voucher' => ['code' => 'ABC']];

        foreach ($calls as $name => $args) {
            $this->tool($name, $args)->assertUnauthorized();
        }

        $this->customer->update(['IsActive' => false]);
        foreach ($calls as $name => $args) {
            $this->tool($name, $args, $this->customer->CustomerID)->assertUnauthorized();
        }
    }

    public function test_search_filters_colour_size_and_stock_on_the_same_variant(): void
    {
        $product = Product::findOrFail(1);
        ProductVariant::where('ProductID', 1)->update(['Stock' => 0]);
        // Đen còn M, Trắng còn L: hỏi "đen size L" không được trả về.
        ProductVariant::where(['ProductID' => 1, 'ColorID' => 1, 'SizeID' => 2])->update(['Stock' => 5]);
        ProductVariant::where(['ProductID' => 1, 'ColorID' => 2, 'SizeID' => 3])->update(['Stock' => 5]);

        $ids = fn (array $args) => $this->tool('search_products', $args)->assertOk()->json('products.*.id');

        $this->assertContains(1, $ids(['colors' => ['Đen'], 'size' => 'M']));
        $this->assertNotContains(1, $ids(['colors' => ['Đen'], 'size' => 'L']));

        $row = collect($this->tool('search_products', ['colors' => ['Đen']])->json('products'))->firstWhere('id', 1);
        $this->assertSame([(int) $product->BasePrice, ['Đen'], ['M']], [$row['price'], $row['colors'], $row['sizes']]);
        $this->assertArrayNotHasKey('discount', $row);

        ProductVariant::where('ProductID', 1)->update(['Status' => 'Unavailable']);
        $this->assertNotContains(1, $ids([]));
    }

    public function test_search_filters_price_group_category_and_hidden_products(): void
    {
        $rows = $this->tool('search_products', ['group' => 'Thời trang Nữ', 'min_price' => 200000, 'max_price' => 400000])->assertOk()->json('products');
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            $this->assertStringEndsWith('Nữ', $row['category']);
            $this->assertTrue($row['price'] >= 200000 && $row['price'] <= 400000);
        }

        $categories = $this->tool('search_products', ['categories' => ['Áo hoodie Nam', 'Áo hoodie Nữ']])->json('products.*.category');
        $this->assertEqualsCanonicalizing(['Áo hoodie Nam', 'Áo hoodie Nữ'], array_values(array_unique($categories)));

        Product::whereKey(1)->update(['IsActive' => false]);
        $this->assertNotContains(1, $this->tool('search_products')->json('products.*.id'));
        $this->tool('get_product_reviews', ['product_id' => 1])->assertNotFound();
        $this->tool('search_products', ['min_price' => 'abc'])->assertUnprocessable();
    }

    public function test_reviews_have_no_author_and_are_truncated(): void
    {
        ProductReview::where('ProductID', 1)->delete();
        ProductReview::create(['ProductID' => 1, 'CustomerID' => $this->customer->CustomerID, 'Rating' => 4, 'Comment' => str_repeat('a', 900)]);

        $body = $this->tool('get_product_reviews', ['product_id' => 1])->assertOk()->json();

        $this->assertSame([1, 4], [$body['reviews_count'], (int) $body['rating']]);
        $this->assertSame(['rating', 'comment'], array_keys($body['reviews'][0]));
        $this->assertLessThanOrEqual(303, mb_strlen($body['reviews'][0]['comment']));
    }

    public function test_voucher_uses_the_customers_cart_after_the_daily_discount_and_limits_guessing(): void
    {
        $id = $this->customer->CustomerID;
        Cart::where('CustomerID', $id)->delete();
        Voucher::create(['Code' => 'TEST10', 'DiscountType' => 'Percent', 'DiscountValue' => 10, 'IsActive' => true, 'CreatedAt' => now()]);

        $this->tool('check_voucher', ['code' => 'TEST10'], $id)->assertOk()->assertJsonPath('valid', false);

        $cart = Cart::create(['CustomerID' => $id, 'CartToken' => 'ai-test', 'CreatedAt' => now(), 'UpdatedAt' => now()]);
        $variant = ProductVariant::where('ProductID', 1)->firstOrFail();
        CartItem::create(['CartID' => $cart->CartID, 'VariantID' => $variant->VariantID, 'Quantity' => 2, 'AddedAt' => now()]);
        $total = (int) Product::find(1)->BasePrice * 2;

        $this->tool('check_voucher', ['code' => 'test10'], $id)->assertJson(['valid' => true, 'cart_amount' => $total, 'discount' => $total / 10]);

        // Ngày trùng tháng được giảm 30% trước khi tính mã.
        $this->travelTo(now()->setDate(2026, 9, 9));
        $this->tool('check_voucher', ['code' => 'TEST10'], $id)->assertJson(['cart_amount' => $total * 0.7]);

        $this->tool('check_voucher', ['code' => 'SAI1'], $id)->assertJsonPath('valid', false);
        $this->tool('check_voucher', ['code' => 'SAI2'], $id);
        $this->assertStringContainsString('quá nhiều', $this->tool('check_voucher', ['code' => 'TEST10'], $id)->json('message'));
    }
}
