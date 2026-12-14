<?php

namespace Tests\Feature;

use App\Mail\OrderInvoiceMail;
use App\Mail\OrderStatusChangedMail;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UpgradeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private Customer $customer;
    private Customer $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 9, 13)->setTime(10, 0));
        $this->customer = Customer::where('UserName', 'nguyenvana')->firstOrFail();
        $this->admin = Customer::where('RoleID', 1)->firstOrFail();
        Cart::where('CustomerID', $this->customer->CustomerID)->delete();
    }

    private function asCustomer(?Customer $user = null): static
    {
        return $this->withSession(['CustomerID' => ($user ?? $this->customer)->CustomerID]);
    }

    private function asAdmin(): static
    {
        return $this->withSession(['CustomerID' => $this->admin->CustomerID]);
    }

    private function activeVariant(int $minStock = 5): ProductVariant
    {
        return ProductVariant::with('product')
            ->where('Stock', '>=', $minStock)
            ->whereHas('product', fn ($q) => $q->where('IsActive', true))
            ->orderBy('VariantID')
            ->firstOrFail();
    }

    public function test_legacy_hmac_password_is_lazily_rehashed_to_bcrypt_on_login(): void
    {
        $salt = random_bytes(16);
        $legacyHash = base64_encode($salt . hash_hmac('sha256', 'secret123', $salt, true));
        $this->customer->update(['PasswordHash' => $legacyHash]);

        $this->post('/Account/Login', [
            'UserName' => $this->customer->UserName,
            'Password' => 'secret123',
        ])->assertRedirect(route('product.index'));

        $updatedHash = $this->customer->fresh()->PasswordHash;
        $this->assertTrue(str_starts_with($updatedHash, '$2y$'));
        $this->assertTrue(password_verify('secret123', $updatedHash));
    }

    public function test_admin_dashboard_and_product_filter_show_low_stock_alerts(): void
    {
        $variant = $this->activeVariant();
        $variant->update(['Stock' => 3]);

        $this->asAdmin()->get('/Admin/Dashboard/Index')
            ->assertOk()
            ->assertSee('Cảnh báo tồn kho thấp')
            ->assertSee($variant->SKU);

        $this->asAdmin()->get('/Admin/Product/Index?stock=low')
            ->assertOk()
            ->assertSee($variant->product->ProductName);

        $variant->update(['Stock' => 0]);
        $this->asAdmin()->get('/Admin/Product/Index?stock=out')
            ->assertOk()
            ->assertSee($variant->product->ProductName);
    }

    public function test_pdf_invoice_access_and_order_status_change_email(): void
    {
        Mail::fake();
        $order = Order::where('CustomerID', $this->customer->CustomerID)->firstOrFail();
        $order->update(['Status' => 'Pending']);
        $otherCustomer = Customer::where('RoleID', 3)->where('CustomerID', '!=', $this->customer->CustomerID)->firstOrFail();

        $this->asCustomer()->get(route('order.invoice', $order->OrderID))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asCustomer($otherCustomer)->get(route('order.invoice', $order->OrderID))
            ->assertForbidden();

        $this->asAdmin()->get(route('admin.order.invoice', $order->OrderID))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->asAdmin()->post('/Admin/Order/EditStatus', [
            'id' => $order->OrderID,
            'status' => 'Processing',
            'note' => 'Đang đóng gói hàng',
        ])->assertRedirect(route('admin.order.details', $order->OrderID));

        Mail::assertSent(OrderStatusChangedMail::class, function (OrderStatusChangedMail $mail) use ($order) {
            return $mail->hasTo($this->customer->Email)
                && $mail->order->OrderID === $order->OrderID
                && $mail->note === 'Đang đóng gói hàng';
        });
    }

    public function test_voucher_admin_crud_and_checkout_redemption(): void
    {
        Mail::fake();
        $this->asAdmin()->post(route('admin.voucher.store'), [
            'Code' => 'save50k',
            'DiscountType' => 'Fixed',
            'DiscountValue' => 50000,
            'MinOrderAmount' => 100000,
            'UsageLimit' => 1,
        ])->assertRedirect(route('admin.voucher.index'));

        $voucher = Voucher::where('Code', 'SAVE50K')->firstOrFail();
        $variant = $this->activeVariant();

        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $variant->ProductID,
            'ColorId' => $variant->ColorID,
            'SizeId' => $variant->SizeID,
            'Quantity' => 2,
        ]);

        $this->asCustomer()->post('/Cart/ApplyVoucher', ['code' => 'save50k'])
            ->assertOk()
            ->assertJson(['success' => true, 'code' => 'SAVE50K', 'voucherDiscount' => 50000]);

        $this->asCustomer()->post('/Cart/Checkout', [
            'CustomerProfile' => [
                'FullName' => 'Nguyễn Văn A',
                'PhoneNumber' => '0901234567',
                'City' => 'Thành phố Hồ Chí Minh',
                'District' => 'Quận Tân Phú',
                'Address' => '140 Lê Trọng Tấn',
            ],
            'ShippingMethod' => 'Standard',
            'PaymentMethod' => 'COD',
            'VoucherCode' => 'save50k',
        ])->assertRedirect(route('order.index'));

        $order = Order::where('CustomerID', $this->customer->CustomerID)->latest('OrderID')->firstOrFail();
        $this->assertSame('SAVE50K', $order->VoucherCode);
        $this->assertSame(50000.0, (float) $order->VoucherDiscount);
        $this->assertSame(1, $voucher->fresh()->UsedCount);

        // Hết lượt sử dụng (UsageLimit = 1)
        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $variant->ProductID,
            'ColorId' => $variant->ColorID,
            'SizeId' => $variant->SizeID,
            'Quantity' => 1,
        ]);
        $this->asCustomer()->post('/Cart/ApplyVoucher', ['code' => 'SAVE50K'])
            ->assertOk()
            ->assertJson(['success' => false]);
    }

    public function test_product_review_requires_completed_purchase(): void
    {
        $variant = $this->activeVariant();
        Order::where('CustomerID', $this->customer->CustomerID)->delete();

        $this->asCustomer()->post(route('product.review.store', $variant->ProductID), [
            'Rating' => 5,
            'Comment' => 'Chưa mua thử gửi',
        ])->assertRedirect(route('product.details', $variant->ProductID))
            ->assertSessionHas('Error');

        $this->assertSame(0, ProductReview::count());

        $order = Order::create([
            'CustomerID' => $this->customer->CustomerID,
            'OrderDate' => now(),
            'Status' => 'Completed',
            'FullName' => 'Nguyễn Văn A',
            'PhoneNumber' => '0901234567',
            'ShippingAddress' => 'HCM',
            'TotalAmount' => $variant->product->BasePrice,
            'PaymentMethod' => 'COD',
            'ShippingMethod' => 'Standard',
            'ShippingFee' => 0,
        ]);
        OrderDetail::create([
            'OrderID' => $order->OrderID,
            'VariantID' => $variant->VariantID,
            'Quantity' => 1,
            'Price' => $variant->product->BasePrice,
            'DiscountPercent' => 0,
        ]);

        $this->asCustomer()->post(route('product.review.store', $variant->ProductID), [
            'Rating' => 5,
            'Comment' => 'Vải đẹp, đúng size!',
        ])->assertRedirect(route('product.details', $variant->ProductID))
            ->assertSessionHas('Success');

        $this->assertDatabaseHas('ProductReviews', [
            'ProductID' => $variant->ProductID,
            'CustomerID' => $this->customer->CustomerID,
            'Rating' => 5,
        ]);

        $this->get(route('product.details', $variant->ProductID))
            ->assertOk()
            ->assertSee('Vải đẹp, đúng size!')
            ->assertSee('5.0/5');
    }

    public function test_vnpay_sandbox_return_ipn_and_vietqr_mark_paid(): void
    {
        Mail::fake();
        config([
            'services.vnpay.tmn_code' => 'TESTTMN',
            'services.vnpay.hash_secret' => 'TESTSECRETKEY123456',
            'services.vietqr.bank_id' => 'MB',
            'services.vietqr.account_no' => '0123456789',
        ]);

        $variant = $this->activeVariant();

        // 1. EWallet → redirect VNPay Sandbox (chưa Paid)
        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $variant->ProductID,
            'ColorId' => $variant->ColorID,
            'SizeId' => $variant->SizeID,
            'Quantity' => 1,
        ]);

        $vnpResponse = $this->asCustomer()->post('/Cart/Checkout', [
            'CustomerProfile' => [
                'FullName' => 'Nguyễn Văn A',
                'PhoneNumber' => '0901234567',
                'City' => 'Thành phố Hồ Chí Minh',
                'District' => 'Quận Tân Phú',
                'Address' => '140 Lê Trọng Tấn',
            ],
            'ShippingMethod' => 'Standard',
            'PaymentMethod' => 'EWallet',
        ]);

        $vnpOrder = Order::where('CustomerID', $this->customer->CustomerID)->latest('OrderID')->firstOrFail();
        $this->assertFalse($vnpOrder->isPaid());
        $this->assertStringContainsString('vnp_SecureHash=', (string) $vnpResponse->headers->get('Location'));

        // Chữ ký sai bị từ chối ở IPN
        $this->get('/Payment/VnpayIpn?vnp_TxnRef=' . $vnpOrder->OrderID . '&vnp_SecureHash=invalid')
            ->assertOk()
            ->assertJson(['RspCode' => '97']);

        // Chữ ký đúng ở Return URL đánh dấu Paid + gửi hóa đơn
        $callback = [
            'vnp_Amount' => (string) ((int) round((float) $vnpOrder->TotalAmount * 100)),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionNo' => '99887766',
            'vnp_TxnRef' => (string) $vnpOrder->OrderID,
        ];
        ksort($callback);
        $callback['vnp_SecureHash'] = hash_hmac('sha512', http_build_query($callback, '', '&', PHP_QUERY_RFC1738), 'TESTSECRETKEY123456');

        $this->get('/Payment/VnpayReturn?' . http_build_query($callback))
            ->assertRedirect(route('order.index'))
            ->assertSessionHas('Success');

        $this->assertTrue($vnpOrder->fresh()->isPaid());
        $this->assertSame('VNP-99887766', $vnpOrder->fresh()->TransactionCode);
        Mail::assertSent(OrderInvoiceMail::class);

        // IPN gọi lại phải idempotent (RspCode = 02)
        $this->get('/Payment/VnpayIpn?' . http_build_query($callback))
            ->assertOk()
            ->assertJson(['RspCode' => '02']);

        // 2. BankTransfer khi có VietQR → redirect /Payment/Qr/{id} + Admin xác nhận đã thanh toán
        $this->asCustomer()->post('/Cart/AddToCart', [
            'ProductID' => $variant->ProductID,
            'ColorId' => $variant->ColorID,
            'SizeId' => $variant->SizeID,
            'Quantity' => 1,
        ]);

        $qrRedirect = $this->asCustomer()->post('/Cart/Checkout', [
            'CustomerProfile' => [
                'FullName' => 'Nguyễn Văn A',
                'PhoneNumber' => '0901234567',
                'City' => 'Thành phố Hồ Chí Minh',
                'District' => 'Quận Tân Phú',
                'Address' => '140 Lê Trọng Tấn',
            ],
            'ShippingMethod' => 'Standard',
            'PaymentMethod' => 'BankTransfer',
        ]);

        $qrOrder = Order::where('CustomerID', $this->customer->CustomerID)->latest('OrderID')->firstOrFail();
        $qrRedirect->assertRedirect(route('payment.qr', $qrOrder->OrderID));
        $this->assertFalse($qrOrder->isPaid());

        $this->asCustomer()->get(route('payment.qr', $qrOrder->OrderID))
            ->assertOk()
            ->assertSee('img.vietqr.io')
            ->assertSee('FS' . $qrOrder->OrderID);

        $this->asAdmin()->post(route('admin.order.mark-paid', $qrOrder->OrderID))
            ->assertRedirect(route('admin.order.details', $qrOrder->OrderID));

        $this->assertTrue($qrOrder->fresh()->isPaid());
    }
}
