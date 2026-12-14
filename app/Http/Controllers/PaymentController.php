<?php

namespace App\Http\Controllers;

use App\Helpers\CustomerSession;
use App\Mail\OrderInvoiceMail;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $paymentService)
    {
    }

    public function qr(string $id)
    {
        $order = ctype_digit($id) ? Order::find((int) $id) : null;
        abort_if($order === null, 404);
        abort_if((int) $order->CustomerID !== CustomerSession::id(), 403);

        return view('order.payment-qr', [
            'order' => $order,
            'qrUrl' => $this->paymentService->vietQrUrl($order),
            'bankId' => (string) config('services.vietqr.bank_id'),
            'accountNo' => (string) config('services.vietqr.account_no'),
            'accountName' => (string) config('services.vietqr.account_name', 'FASHIONSTORE'),
            'transferNote' => 'FS' . $order->OrderID,
        ]);
    }

    public function vnpayReturn(Request $request)
    {
        $query = $request->query();
        if (! $this->paymentService->verifyVnpaySignature($query)) {
            return redirect()->route('order.index')->with('Error', 'Chữ ký thanh toán VNPay không hợp lệ.');
        }

        $orderId = (int) ($query['vnp_TxnRef'] ?? 0);
        $responseCode = (string) ($query['vnp_ResponseCode'] ?? '');
        $vnpAmount = (int) ($query['vnp_Amount'] ?? 0);
        $txnNo = trim((string) ($query['vnp_TransactionNo'] ?? ''));

        $order = Order::with('customer')->find($orderId);
        if ($order === null) {
            return redirect()->route('order.index')->with('Error', 'Không tìm thấy đơn hàng tương ứng.');
        }

        if ($responseCode !== '00') {
            return redirect()->route('order.index')->with('Error', "Thanh toán VNPay cho đơn #{$order->OrderID} chưa hoàn tất (mã lỗi: {$responseCode}).");
        }

        if ($vnpAmount !== (int) round((float) $order->TotalAmount * 100)) {
            return redirect()->route('order.index')->with('Error', 'Số tiền thanh toán VNPay không khớp với đơn hàng.');
        }

        $justPaid = false;
        DB::transaction(function () use ($order, $txnNo, &$justPaid) {
            $locked = Order::lockForUpdate()->findOrFail($order->OrderID);
            if (! $locked->isPaid()) {
                $this->paymentService->markPaid($locked, $txnNo !== '' ? 'VNP-' . $txnNo : null);
                $justPaid = true;
            }
        });

        if ($justPaid && filled($order->customer?->Email)) {
            try {
                Mail::to($order->customer->Email)->send(new OrderInvoiceMail($order->fresh()));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('order.index')->with('Success', "Thanh toán VNPay thành công cho đơn hàng #{$order->OrderID}.");
    }

    public function vnpayIpn(Request $request)
    {
        $query = $request->query();
        if (! $this->paymentService->verifyVnpaySignature($query)) {
            return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature']);
        }

        $order = Order::find((int) ($query['vnp_TxnRef'] ?? 0));
        if ($order === null) {
            return response()->json(['RspCode' => '01', 'Message' => 'Order not found']);
        }

        $vnpAmount = (int) ($query['vnp_Amount'] ?? 0);
        if ($vnpAmount !== (int) round((float) $order->TotalAmount * 100)) {
            return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount']);
        }

        if ($order->isPaid()) {
            return response()->json(['RspCode' => '02', 'Message' => 'Order already confirmed']);
        }

        if ((string) ($query['vnp_ResponseCode'] ?? '') === '00') {
            $txnNo = trim((string) ($query['vnp_TransactionNo'] ?? ''));
            DB::transaction(function () use ($order, $txnNo) {
                $locked = Order::lockForUpdate()->findOrFail($order->OrderID);
                $this->paymentService->markPaid($locked, $txnNo !== '' ? 'VNP-' . $txnNo : null);
            });
        }

        return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
    }
}
