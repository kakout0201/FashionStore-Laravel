<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index()
    {
        return view('admin.voucher.index', [
            'vouchers' => Voucher::orderByDesc('VoucherID')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['Code' => Voucher::normalizeCode($request->input('Code'))]);

        $data = $request->validate([
            'Code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_\-]+$/', Rule::unique('Vouchers', 'Code')],
            'DiscountType' => ['required', Rule::in([Voucher::TYPE_PERCENT, Voucher::TYPE_FIXED])],
            'DiscountValue' => ['required', 'numeric', 'min:1'],
            'MaxDiscount' => ['nullable', 'numeric', 'min:0'],
            'MinOrderAmount' => ['nullable', 'numeric', 'min:0'],
            'UsageLimit' => ['nullable', 'integer', 'min:1'],
            'StartDate' => ['nullable', 'date'],
            'EndDate' => ['nullable', 'date', 'after_or_equal:StartDate'],
        ], [
            'Code.required' => 'Vui lòng nhập mã giảm giá.',
            'Code.regex' => 'Mã chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.',
            'Code.unique' => 'Mã giảm giá đã tồn tại.',
            'DiscountValue.min' => 'Giá trị giảm phải lớn hơn 0.',
            'EndDate.after_or_equal' => 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.',
        ]);

        if ($data['DiscountType'] === Voucher::TYPE_PERCENT && (float) $data['DiscountValue'] > 100) {
            return back()->withInput()->with('Error', 'Giảm theo phần trăm không được vượt quá 100%.');
        }

        Voucher::create([
            'Code' => $data['Code'],
            'DiscountType' => $data['DiscountType'],
            'DiscountValue' => $data['DiscountValue'],
            'MaxDiscount' => $data['DiscountType'] === Voucher::TYPE_PERCENT ? (($data['MaxDiscount'] ?? null) ?: null) : null,
            'MinOrderAmount' => $data['MinOrderAmount'] ?? 0,
            'UsageLimit' => ($data['UsageLimit'] ?? null) ?: null,
            'UsedCount' => 0,
            'StartDate' => ($data['StartDate'] ?? null) ?: null,
            'EndDate' => ($data['EndDate'] ?? null) ?: null,
            'IsActive' => true,
            'CreatedAt' => now(),
        ]);

        return redirect()->route('admin.voucher.index')->with('Success', "Đã tạo mã giảm giá {$data['Code']}.");
    }

    public function toggle(string $id)
    {
        $voucher = ctype_digit($id) ? Voucher::find((int) $id) : null;
        if ($voucher === null) {
            return redirect()->route('admin.voucher.index')->with('Error', 'Mã giảm giá không tồn tại.');
        }

        $voucher->update(['IsActive' => ! $voucher->IsActive]);

        return redirect()->route('admin.voucher.index')->with('Success', "Đã cập nhật trạng thái mã {$voucher->Code}.");
    }

    public function delete(string $id)
    {
        $voucher = ctype_digit($id) ? Voucher::find((int) $id) : null;
        if ($voucher === null) {
            return redirect()->route('admin.voucher.index')->with('Error', 'Mã giảm giá không tồn tại.');
        }

        $code = $voucher->Code;
        $voucher->delete();

        return redirect()->route('admin.voucher.index')->with('Success', "Đã xóa mã giảm giá {$code}.");
    }
}
