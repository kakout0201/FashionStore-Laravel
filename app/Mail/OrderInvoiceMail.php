<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing(['customer', 'orderDetails.productVariant.product', 'orderDetails.productVariant.color', 'orderDetails.productVariant.size']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('Hóa đơn đơn hàng #%d - %s', $this->order->OrderID, config('app.name', 'URBAN')),
        );
    }

    public function content(): Content
    {
        $lines = $this->order->orderDetails->map(function ($detail) {
            $variant = $detail->productVariant;
            $discount = (float) ($detail->DiscountPercent ?? 0);
            $unitPrice = round((float) $detail->Price * (1 - $discount / 100), 2);

            return [
                'name' => $variant?->product?->ProductName ?? 'Sản phẩm #' . $detail->VariantID,
                'color' => $variant?->color?->ColorName,
                'size' => $variant?->size?->SizeName,
                'quantity' => (int) $detail->Quantity,
                'price' => (float) $detail->Price,
                'discount' => $discount,
                'unitPrice' => $unitPrice,
                'lineTotal' => round($unitPrice * $detail->Quantity, 2),
            ];
        });

        $subTotal = $this->order->orderDetails->sum(fn ($d) => (float) $d->Price * $d->Quantity);
        $shippingFee = (float) $this->order->ShippingFee;
        $total = (float) $this->order->TotalAmount;

        return new Content(
            view: 'emails.order-invoice',
            with: [
                'order' => $this->order,
                'lines' => $lines,
                'subTotal' => $subTotal,
                'discountTotal' => max(0, round($subTotal + $shippingFee - $total, 2)),
                'shippingFee' => $shippingFee,
                'total' => $total,
            ],
        );
    }
}
