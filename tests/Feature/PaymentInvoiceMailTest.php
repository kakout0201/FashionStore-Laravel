<?php

namespace Tests\Feature;

use App\Mail\OrderInvoiceMail;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class PaymentInvoiceMailTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 9, 13)->setTime(10, 0));
        $this->customer = Customer::where('UserName', 'nguyenvana')->firstOrFail();
        Cart::where('CustomerID', $this->customer->CustomerID)->delete();
    }

    private function asCustomer(): static
    {
        return $this->withSession(['CustomerID' => $this->customer->CustomerID]);
    }

    private function variant(): ProductVariant
    {
        return ProductVariant::with('product')
            ->where('Stock', '>=', 5)
            ->whereHas('product', fn ($q) => $q->where('IsActive', true))
            ->orderBy('VariantID')
            ->firstOrFail();
    }

    private function checkout(string $paymentMethod, int $quantity = 2)
    {
        $variant = $this->variant();
        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $variant->ProductID,
            'ColorId' => $variant->ColorID,
            'SizeId' => $variant->SizeID,
            'Quantity' => $quantity,
        ]);

        return $this->asCustomer()->post('/Cart/Checkout', [
            'CustomerProfile' => [
                'FullName' => 'Nguyễn Văn A',
                'PhoneNumber' => '0901234567',
                'City' => 'Thành phố Hồ Chí Minh',
                'District' => 'Quận Tân Phú',
                'Address' => '140 Lê Trọng Tấn',
            ],
            'ShippingMethod' => 'Standard',
            'PaymentMethod' => $paymentMethod,
        ]);
    }

    private function latestOrder(): Order
    {
        return Order::where('CustomerID', $this->customer->CustomerID)->latest('OrderID')->firstOrFail();
    }

    public function test_online_payment_is_simulated_as_paid_and_invoice_is_emailed(): void
    {
        Mail::fake();

        $response = $this->checkout('BankTransfer');
        $order = $this->latestOrder();

        $response->assertRedirect(route('order.index'))->assertSessionHas(
            'Success',
            "Thanh toán thành công. Mã đơn hàng #{$order->OrderID}. Hóa đơn đã được gửi tới email {$this->customer->Email}."
        );

        $this->assertSame('BankTransfer', $order->PaymentMethod);
        $this->assertSame('Paid', $order->PaymentStatus);
        $this->assertNotNull($order->PaidAt);
        $this->assertMatchesRegularExpression('/^SIM20260913-\d{6}-[A-Z0-9]{6}$/', $order->TransactionCode);
        $this->assertSame('Pending', $order->Status);

        Mail::assertSent(OrderInvoiceMail::class, function (OrderInvoiceMail $mail) use ($order) {
            return $mail->hasTo($this->customer->Email) && $mail->order->OrderID === $order->OrderID;
        });
        Mail::assertSentCount(1);
    }

    public function test_ewallet_is_also_paid(): void
    {
        Mail::fake();

        $this->checkout('EWallet');

        $this->assertTrue($this->latestOrder()->isPaid());
        Mail::assertSent(OrderInvoiceMail::class);
    }

    public function test_cod_order_is_unpaid_until_completed_but_still_gets_invoice(): void
    {
        Mail::fake();

        $this->checkout('COD');
        $order = $this->latestOrder();

        $this->assertSame('Unpaid', $order->PaymentStatus);
        $this->assertNull($order->TransactionCode);
        Mail::assertSent(OrderInvoiceMail::class);

        $admin = Customer::where('RoleID', 1)->firstOrFail();
        foreach (['Processing', 'Shipped', 'Completed'] as $status) {
            $this->withSession(['CustomerID' => $admin->CustomerID])
                ->post('/Admin/Order/EditStatus', ['id' => $order->OrderID, 'status' => $status]);
        }

        $order->refresh();
        $this->assertSame('Completed', $order->Status);
        $this->assertSame('Paid', $order->PaymentStatus);
        $this->assertNotNull($order->PaidAt);
    }

    public function test_invoice_contains_products_quantities_prices_and_total(): void
    {
        Mail::fake();
        $variant = $this->variant()->load('product', 'color', 'size');

        $this->checkout('BankTransfer', 2);
        $order = $this->latestOrder();

        $html = (new OrderInvoiceMail($order))->render();
        $mail = new OrderInvoiceMail($order);

        $mail->assertHasSubject("Hóa đơn đơn hàng #{$order->OrderID} - " . config('app.name'));
        $this->assertStringContainsString('#' . $order->OrderID, $html);
        $this->assertStringContainsString(e($variant->product->ProductName), $html);
        $this->assertStringContainsString(e($variant->size->SizeName), $html);
        $this->assertStringContainsString(vnd($variant->product->BasePrice), $html);
        $this->assertStringContainsString(vnd($variant->product->BasePrice * 2), $html);
        $this->assertStringContainsString(vnd($order->ShippingFee), $html);
        $this->assertStringContainsString(vnd($order->TotalAmount), $html);
        $this->assertStringContainsString('Đã thanh toán', $html);
        $this->assertStringContainsString($order->TransactionCode, $html);
        $this->assertStringContainsString('140 Lê Trọng Tấn', $html);
    }

    public function test_mail_failure_does_not_break_the_order(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP không kết nối được'));
        $variant = $this->variant();

        $response = $this->checkout('BankTransfer');
        $order = $this->latestOrder();

        $response->assertRedirect(route('order.index'))->assertSessionHas(
            'Success',
            "Thanh toán thành công. Mã đơn hàng #{$order->OrderID}. Chưa gửi được email hóa đơn, bạn có thể xem chi tiết tại Đơn hàng của tôi."
        );
        $this->assertTrue($order->isPaid());
        $this->assertSame($variant->Stock - 2, $variant->fresh()->Stock);
        $this->assertSame(0, Cart::where('CustomerID', $this->customer->CustomerID)->first()->cartItems()->count());
    }

    public function test_invalid_payment_method_is_rejected(): void
    {
        Mail::fake();
        $before = Order::count();

        $this->checkout('Bitcoin')->assertRedirect(route('cart.checkout'));

        $this->assertSame($before, Order::count());
        Mail::assertNothingSent();
    }

    public function test_checkout_page_and_order_history_show_payment_info(): void
    {
        Mail::fake();
        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $this->variant()->ProductID,
            'ColorId' => $this->variant()->ColorID,
            'SizeId' => $this->variant()->SizeID,
            'Quantity' => 1,
        ]);

        $this->asCustomer()->get('/Cart/Checkout')
            ->assertOk()
            ->assertSee('Chuyển khoản ngân hàng')
            ->assertSee('Ví điện tử')
            ->assertSee('Hóa đơn sẽ được gửi về email');

        $this->checkout('EWallet', 1);
        $order = $this->latestOrder();

        $this->asCustomer()->get(route('order.index'))
            ->assertOk()
            ->assertSee('Đã thanh toán')
            ->assertSee($order->TransactionCode);
    }
}
