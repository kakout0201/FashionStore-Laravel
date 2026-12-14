<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Cập nhật đơn hàng #{{ $order->OrderID }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #222; background: #f6f6f6; margin: 0; padding: 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 6px; padding: 24px; border: 1px solid #e5e5e5;">
    <h2 style="margin-top: 0; color: #111;">Cập nhật trạng thái đơn hàng #{{ $order->OrderID }}</h2>
    <p>Xin chào <strong>{{ $order->FullName ?? $order->customer?->UserName ?? 'Quý khách' }}</strong>,</p>
    <p>Đơn hàng <strong>#{{ $order->OrderID }}</strong> của bạn vừa được cập nhật sang trạng thái:</p>
    <p style="display: inline-block; padding: 8px 16px; background: #111; color: #fff; border-radius: 4px; font-weight: bold;">
        {{ $statusLabel }}
    </p>

    @if (! empty($note))
        <p style="background: #f8f9fa; padding: 12px; border-left: 3px solid #0d6efd;">
            <strong>Ghi chú từ cửa hàng:</strong> {{ $note }}
        </p>
    @endif

    <table style="width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 14px;">
        <tr>
            <td style="padding: 6px 0; color: #666;">Ngày đặt:</td>
            <td style="padding: 6px 0; text-align: right;">{{ $order->OrderDate?->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; color: #666;">Tổng thanh toán:</td>
            <td style="padding: 6px 0; text-align: right; font-weight: bold;">{{ vnd($order->TotalAmount) }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0; color: #666;">Thanh toán:</td>
            <td style="padding: 6px 0; text-align: right;">{{ $order->paymentStatusEnum()->label() }}</td>
        </tr>
    </table>

    <p style="margin-top: 24px;">
        <a href="{{ route('order.index') }}" style="display: inline-block; padding: 10px 18px; background: #0d6efd; color: #fff; text-decoration: none; border-radius: 4px;">
            Xem đơn hàng của tôi
        </a>
    </p>
    <p style="font-size: 12px; color: #777; margin-top: 24px;">Cảm ơn bạn đã mua sắm tại {{ config('app.name', 'URBAN') }}.</p>
</div>
</body>
</html>
