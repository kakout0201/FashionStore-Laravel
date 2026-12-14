<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderStatus $newStatus,
        public ?string $note = null,
    ) {
        $this->order->loadMissing('customer');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf(
                'Đơn hàng #%d - %s | %s',
                $this->order->OrderID,
                $this->newStatus->label(),
                config('app.name', 'URBAN')
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status-changed',
            with: [
                'order' => $this->order,
                'statusLabel' => $this->newStatus->label(),
                'note' => $this->note,
            ],
        );
    }
}
