<?php

namespace App\Http\Controllers\Internal;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidOperationException;
use App\Helpers\CustomerSession;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\CartService;
use App\Services\VoucherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Năm tool chỉ đọc cho AI service. Khách luôn lấy từ context token, không nhận customer_id từ tham số. */
class AiToolController extends Controller
{
    private const MAX_PRODUCTS = 200;
    private const VOUCHER_TRIES = 5;
    private const VOUCHER_WINDOW_SECONDS = 600;

    public function searchProducts(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'group' => 'nullable|string|max:100',
            'categories' => 'nullable|array|max:20',
            'categories.*' => 'string|max:100',
            'colors' => 'nullable|array|max:20',
            'colors.*' => 'string|max:50',
            'size' => 'nullable|string|max:20',
            'min_price' => 'nullable|integer|min:0',
            'max_price' => 'nullable|integer|min:0',
        ]);

        // Màu, size và tồn kho phải khớp trên cùng một biến thể.
        $inStock = fn ($query) => $query->where('Stock', '>', 0)->where('Status', 'Available')
            ->when($filters['colors'] ?? null, fn ($q, $colors) => $q->whereHas('color', fn ($c) => $c->whereIn('ColorName', $colors)))
            ->when($filters['size'] ?? null, fn ($q, $size) => $q->whereHas('size', fn ($s) => $s->where('SizeName', $size)));

        $products = Product::where('IsActive', true)
            ->whereHas('productVariants', $inStock)
            ->when($filters['group'] ?? null, fn ($q, $group) => $q->whereHas('category.categoryGroup', fn ($g) => $g->where('GroupName', $group)))
            ->when($filters['categories'] ?? null, fn ($q, $names) => $q->whereHas('category', fn ($c) => $c->whereIn('CategoryName', $names)))
            ->when(isset($filters['min_price']), fn ($q) => $q->where('BasePrice', '>=', $filters['min_price']))
            ->when(isset($filters['max_price']), fn ($q) => $q->where('BasePrice', '<=', $filters['max_price']))
            ->with(['category', 'productVariants' => fn ($q) => $inStock($q)->with(['color', 'size'])])
            ->withAvg('reviews', 'Rating')
            ->withCount('reviews')
            ->orderBy('ProductID')
            ->limit(self::MAX_PRODUCTS)
            ->get();

        return response()->json(['products' => $products->map(fn (Product $product) => [
            'id' => $product->ProductID,
            'name' => $product->ProductName,
            'category' => $product->category?->CategoryName,
            'description' => $product->Description,
            'price' => (int) $product->BasePrice,
            'colors' => $product->productVariants->pluck('color.ColorName')->unique()->values(),
            'sizes' => $product->productVariants->sortBy('SizeID')->pluck('size.SizeName')->unique()->values(),
            'rating' => $product->reviews_count ? round((float) $product->reviews_avg_rating, 1) : null,
            'reviews_count' => $product->reviews_count,
        ])]);
    }

    public function productReviews(Request $request): JsonResponse
    {
        $id = $request->validate(['product_id' => 'required|integer|min:1'])['product_id'];
        $product = Product::where('IsActive', true)->withAvg('reviews', 'Rating')->withCount('reviews')->find($id);

        if ($product === null) {
            return response()->json(['message' => 'Không tìm thấy sản phẩm.'], 404);
        }

        return response()->json([
            'id' => $product->ProductID,
            'name' => $product->ProductName,
            'price' => (int) $product->BasePrice,
            'rating' => $product->reviews_count ? round((float) $product->reviews_avg_rating, 1) : null,
            'reviews_count' => $product->reviews_count,
            'reviews' => ProductReview::where('ProductID', $id)->orderByDesc('CreatedAt')->limit(20)->get()
                ->map(fn (ProductReview $review) => [
                    'rating' => $review->Rating,
                    'comment' => Str::limit((string) $review->Comment, 300),
                ]),
        ]);
    }

    public function checkVoucher(Request $request, CartService $cartService, VoucherService $voucherService): JsonResponse
    {
        $code = $request->validate(['code' => 'required|string|max:50'])['code'];

        if (! CustomerSession::check()) {
            return $this->loginRequired();
        }

        // Chặn dò mã qua chat.
        if (! RateLimiter::attempt('ai-voucher:' . CustomerSession::id(), self::VOUCHER_TRIES, fn () => true, self::VOUCHER_WINDOW_SECONDS)) {
            return response()->json(['valid' => false, 'message' => 'Bạn đã thử quá nhiều mã. Vui lòng thử lại sau 10 phút.']);
        }

        $items = $cartService->items($cartService->currentCart());
        if ($items->isEmpty()) {
            return response()->json(['valid' => false, 'message' => 'Giỏ hàng đang trống, cần thêm sản phẩm trước khi kiểm tra mã.']);
        }

        $summary = $cartService->summarize($items, null);
        $orderAmount = round($summary['SubTotal'] - $summary['TotalDiscount'], 2);

        try {
            $applied = $voucherService->preview($code, $orderAmount);
        } catch (InvalidOperationException $e) {
            return response()->json(['valid' => false, 'message' => $e->getMessage()]);
        }

        return response()->json([
            'valid' => true,
            'code' => $applied['code'],
            'cart_amount' => (int) $orderAmount,
            'discount' => (int) $applied['discount'],
            'amount_after_discount' => (int) round($orderAmount - $applied['discount']),
        ]);
    }

    public function listMyOrders(): JsonResponse
    {
        if (! CustomerSession::check()) {
            return $this->loginRequired();
        }

        $orders = Order::where('CustomerID', CustomerSession::id())->orderByDesc('OrderID')->limit(5)->get();

        return response()->json(['orders' => $orders->map(fn (Order $order) => $this->orderSummary($order))]);
    }

    public function getMyOrder(Request $request): JsonResponse
    {
        $id = $request->validate(['order_id' => 'required|integer|min:1'])['order_id'];

        if (! CustomerSession::check()) {
            return $this->loginRequired();
        }

        $order = Order::with(['orderDetails.productVariant' => fn ($q) => $q->with(['product', 'color', 'size']), 'statusHistories'])
            ->where('CustomerID', CustomerSession::id())
            ->find($id);

        // Đơn của người khác và đơn không tồn tại phải trả lời giống hệt nhau.
        if ($order === null) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng này trong tài khoản của bạn.'], 404);
        }

        // Không trả tên, số điện thoại, địa chỉ, ChangedBy, Note, TransactionCode: dữ liệu này sẽ sang bên thứ ba.
        return response()->json($this->orderSummary($order) + [
            'shipping_fee' => (int) $order->ShippingFee,
            'voucher_code' => $order->VoucherCode,
            'voucher_discount' => (int) $order->VoucherDiscount,
            'payment_method' => PaymentMethod::labelOf($order->PaymentMethod),
            'payment_status' => $order->paymentStatusEnum()->label(),
            'items' => $order->orderDetails->map(fn (OrderDetail $detail) => [
                'name' => $detail->productVariant?->product?->ProductName,
                'color' => $detail->productVariant?->color?->ColorName,
                'size' => $detail->productVariant?->size?->SizeName,
                'quantity' => $detail->Quantity,
                'unit_price' => (int) $detail->Price,
            ]),
            'timeline' => $order->statusHistories->sortBy('ChangedAt')->values()->map(fn (OrderStatusHistory $history) => [
                'status' => OrderStatus::parse($history->NewStatus)?->label(),
                'at' => $history->ChangedAt?->format('d/m/Y H:i'),
            ]),
        ]);
    }

    private function orderSummary(Order $order): array
    {
        return [
            'order_id' => $order->OrderID,
            'date' => $order->OrderDate?->format('d/m/Y'),
            'status' => $order->statusEnum()?->label(),
            'total' => (int) $order->TotalAmount,
        ];
    }

    private function loginRequired(): JsonResponse
    {
        return response()->json(['message' => 'Khách chưa đăng nhập.'], 401);
    }
}
