@extends('layouts.app')

@section('title', 'Thanh toán chuyển khoản - Đơn #' . $order->OrderID)

@section('content')
    <section class="py-5">
        <div class="container" style="max-width: 680px;">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center">
                    <h2 class="h4 fw-bold mb-2">Thanh toán chuyển khoản VietQR</h2>
                    <p class="text-muted mb-4">
                        Đơn hàng <strong>#{{ $order->OrderID }}</strong> — Số tiền: <strong class="text-danger">{{ vnd($order->TotalAmount) }}</strong>
                    </p>

                    @if ($qrUrl)
                        <div class="mb-4">
                            <img src="{{ $qrUrl }}" alt="VietQR đơn hàng #{{ $order->OrderID }}" class="img-fluid rounded border" style="max-width: 300px;">
                        </div>
                    @endif

                    <div class="text-start bg-light rounded p-3 mb-4">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Ngân hàng:</span>
                            <strong>{{ $bankId }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-1">
                            <span class="text-muted">Số tài khoản:</span>
                            <div class="d-flex align-items-center gap-2">
                                <strong id="copyAccountNo">{{ $accountNo }}</strong>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="copyText('{{ $accountNo }}', this)">Sao chép</button>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Chủ tài khoản:</span>
                            <strong>{{ $accountName }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Số tiền:</span>
                            <strong class="text-danger">{{ vnd($order->TotalAmount) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center py-1">
                            <span class="text-muted">Nội dung chuyển khoản:</span>
                            <div class="d-flex align-items-center gap-2">
                                <code>{{ $transferNote }}</code>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="copyText('{{ $transferNote }}', this)">Sao chép</button>
                            </div>
                        </div>
                    </div>

                    <p class="small text-muted mb-4">
                        Sau khi chuyển khoản thành công, cửa hàng sẽ kiểm tra và xác nhận thanh toán cho đơn hàng của bạn.
                    </p>

                    <div class="d-flex justify-content-center gap-2">
                        <a href="{{ route('order.index') }}" class="btn btn-dark">Xem đơn hàng của tôi</a>
                        <a href="{{ route('order.invoice', $order->OrderID) }}" class="btn btn-outline-secondary">Tải hóa đơn PDF</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('scripts')
    <script>
        function copyText(text, btn) {
            if (!navigator.clipboard) return;
            navigator.clipboard.writeText(text).then(function () {
                const orig = btn.textContent;
                btn.textContent = 'Đã chép';
                btn.classList.replace('btn-outline-secondary', 'btn-success');
                setTimeout(function () {
                    btn.textContent = orig;
                    btn.classList.replace('btn-success', 'btn-outline-secondary');
                }, 1800);
            });
        }
    </script>
@endsection
