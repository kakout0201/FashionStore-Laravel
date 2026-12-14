<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Helpers\CustomerSession;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, string $id)
    {
        $product = ctype_digit($id) ? Product::find((int) $id) : null;
        abort_if($product === null, 404);

        $customerId = CustomerSession::id();

        if (! self::customerHasPurchased($customerId, $product->ProductID)) {
            return redirect()->route('product.details', $product->ProductID)
                ->with('Error', 'Chỉ khách hàng đã mua và hoàn thành đơn hàng chứa sản phẩm này mới có thể đánh giá.');
        }

        $data = $request->validate([
            'Rating' => ['required', 'integer', 'min:1', 'max:5'],
            'Comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'Rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'Rating.min' => 'Số sao từ 1 đến 5.',
            'Rating.max' => 'Số sao từ 1 đến 5.',
            'Comment.max' => 'Nội dung đánh giá tối đa 1000 ký tự.',
        ]);

        ProductReview::updateOrCreate(
            ['ProductID' => $product->ProductID, 'CustomerID' => $customerId],
            [
                'Rating' => (int) $data['Rating'],
                'Comment' => trim((string) ($data['Comment'] ?? '')) ?: null,
                'CreatedAt' => now(),
            ]
        );

        return redirect()->route('product.details', $product->ProductID)
            ->with('Success', 'Cảm ơn bạn đã đánh giá sản phẩm!');
    }

    public static function customerHasPurchased(?int $customerId, int $productId): bool
    {
        if ($customerId === null) {
            return false;
        }

        return Order::where('CustomerID', $customerId)
            ->where('Status', OrderStatus::Completed->value)
            ->whereHas('orderDetails.productVariant', fn ($q) => $q->where('ProductID', $productId))
            ->exists();
    }
}
