<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Hóa đơn #{{ $order->OrderID }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #222; }
        .header { border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 20px; letter-spacing: 1px; }
        .meta { width: 100%; margin-bottom: 16px; }
        .meta td { vertical-align: top; padding: 3px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #ddd; padding: 7px; }
        table.items th { background: #f2f2f2; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals { width: 48%; margin-left: 52%; margin-top: 14px; border-collapse: collapse; }
        .totals td { padding: 5px 6px; }
        .totals tr.grand td { border-top: 2px solid #111; font-weight: bold; font-size: 13px; }
        .footer { margin-top: 28px; text-align: center; font-size: 11px; color: #666; }
    </style>
</head>
<body>
<div class="header">
    <h1>{{ config('app.name', 'URBAN') }} — HÓA ĐƠN BÁN HÀNG</h1>
    <div>Mã đơn hàng: <strong>#{{ $order->OrderID }}</strong> | Ngày đặt: {{ $order->OrderDate?->format('d/m/Y H:i') }}</div>
</div>

<table class="meta">
    <tr>
        <td style="width: 55%;">
            <strong>Người nhận:</strong> {{ $order->FullName }}<br>
            <strong>Điện thoại:</strong> {{ $order->PhoneNumber }}<br>
            <strong>Địa chỉ:</strong> {{ $order->ShippingAddress }}
        </td>
        <td style="width: 45%;">
            <strong>Trạng thái đơn:</strong> {{ \App\Enums\OrderStatus::labelOf($order->Status) }}<br>
            <strong>Thanh toán:</strong> {{ \App\Enums\PaymentMethod::labelOf($order->PaymentMethod) }} ({{ $order->paymentStatusEnum()->label() }})<br>
            @if ($order->TransactionCode)
                <strong>Mã giao dịch:</strong> {{ $order->TransactionCode }}<br>
            @endif
            @if ($order->VoucherCode)
                <strong>Mã giảm giá:</strong> {{ $order->VoucherCode }}
            @endif
        </td>
    </tr>
</table>

<table class="items">
    <thead>
    <tr>
        <th style="width: 6%;" class="text-center">#</th>
        <th>Sản phẩm</th>
        <th style="width: 14%;" class="text-center">Phân loại</th>
        <th style="width: 8%;" class="text-center">SL</th>
        <th style="width: 18%;" class="text-right">Đơn giá</th>
        <th style="width: 20%;" class="text-right">Thành tiền</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($lines as $i => $line)
        <tr>
            <td class="text-center">{{ $i + 1 }}</td>
            <td>{{ $line['name'] }}</td>
            <td class="text-center">{{ trim(($line['color'] ?? '') . ' / ' . ($line['size'] ?? ''), ' /') ?: '—' }}</td>
            <td class="text-center">{{ $line['quantity'] }}</td>
            <td class="text-right">{{ n0($line['unitPrice']) }} đ</td>
            <td class="text-right">{{ n0($line['lineTotal']) }} đ</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals">
    <tr>
        <td>Tạm tính:</td>
        <td class="text-right">{{ n0($subTotal) }} đ</td>
    </tr>
    @if ($discountTotal > 0)
        <tr>
            <td>Giảm giá:</td>
            <td class="text-right">-{{ n0($discountTotal) }} đ</td>
        </tr>
    @endif
    <tr>
        <td>Phí vận chuyển:</td>
        <td class="text-right">{{ n0($shippingFee) }} đ</td>
    </tr>
    <tr class="grand">
        <td>Tổng thanh toán:</td>
        <td class="text-right">{{ n0($total) }} đ</td>
    </tr>
</table>

<div class="footer">
    Cảm ơn quý khách đã tin tưởng mua sắm tại {{ config('app.name', 'URBAN') }}.
</div>
</body>
</html>
