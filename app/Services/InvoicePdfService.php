<?php

namespace App\Services;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class InvoicePdfService
{
    public function download(Order $order): Response
    {
        $order->loadMissing([
            'customer',
            'orderDetails.productVariant.product',
            'orderDetails.productVariant.color',
            'orderDetails.productVariant.size',
        ]);

        $lines = $order->orderDetails->map(function ($detail) {
            $variant = $detail->productVariant;
            $discount = (float) ($detail->DiscountPercent ?? 0);
            $unitPrice = round((float) $detail->Price * (1 - $discount / 100), 2);

            return [
                'name' => $variant?->product?->ProductName ?? 'Sản phẩm #' . $detail->VariantID,
                'color' => $variant?->color?->ColorName,
                'size' => $variant?->size?->SizeName,
                'quantity' => (int) $detail->Quantity,
                'unitPrice' => $unitPrice,
                'lineTotal' => round($unitPrice * $detail->Quantity, 2),
            ];
        });

        $subTotal = $order->orderDetails->sum(fn ($d) => (float) $d->Price * $d->Quantity);
        $shippingFee = (float) ($order->ShippingFee ?? 0);
        $total = (float) $order->TotalAmount;

        $pdf = Pdf::loadView('order.invoice-pdf', [
            'order' => $order,
            'lines' => $lines,
            'subTotal' => $subTotal,
            'discountTotal' => max(0, round($subTotal + $shippingFee - $total, 2)),
            'shippingFee' => $shippingFee,
            'total' => $total,
        ])->setPaper('a4');

        return $pdf->download("hoa-don-{$order->OrderID}.pdf");
    }
}
