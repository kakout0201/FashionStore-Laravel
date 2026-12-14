<?php

namespace App\Services;

use App\Exceptions\InvalidOperationException;
use App\Models\Voucher;

class VoucherService
{
    /**
     * Kiểm tra mã giảm giá và tính số tiền được giảm trên tổng tiền hàng sau giảm tự động.
     *
     * @return array{voucher: Voucher, code: string, discount: float}
     *
     * @throws InvalidOperationException
     */
    public function preview(string $rawCode, float $orderAmount): array
    {
        $code = Voucher::normalizeCode($rawCode);
        if ($code === '') {
            throw new InvalidOperationException('Vui lòng nhập mã giảm giá.');
        }

        $voucher = Voucher::where('Code', $code)->first();

        return $this->evaluate($voucher, $orderAmount);
    }

    /**
     * Phải gọi trong DB::transaction(): khóa dòng voucher bằng lockForUpdate() để tránh dùng vượt UsageLimit.
     *
     * @return array{voucher: Voucher, code: string, discount: float}
     *
     * @throws InvalidOperationException
     */
    public function redeem(string $rawCode, float $orderAmount): array
    {
        $code = Voucher::normalizeCode($rawCode);
        $voucher = Voucher::where('Code', $code)->lockForUpdate()->first();
        $result = $this->evaluate($voucher, $orderAmount);

        $voucher->increment('UsedCount');

        return $result;
    }

    /**
     * @return array{voucher: Voucher, code: string, discount: float}
     *
     * @throws InvalidOperationException
     */
    private function evaluate(?Voucher $voucher, float $orderAmount): array
    {
        if ($voucher === null || ! $voucher->IsActive) {
            throw new InvalidOperationException('Mã giảm giá không tồn tại hoặc đã bị vô hiệu hóa.');
        }

        $now = now();
        if ($voucher->StartDate !== null && $now->lt($voucher->StartDate)) {
            throw new InvalidOperationException('Mã giảm giá chưa đến thời gian áp dụng.');
        }

        if ($voucher->EndDate !== null && $now->gt($voucher->EndDate)) {
            throw new InvalidOperationException('Mã giảm giá đã hết hạn sử dụng.');
        }

        if ($voucher->UsageLimit !== null && $voucher->UsedCount >= $voucher->UsageLimit) {
            throw new InvalidOperationException('Mã giảm giá đã hết lượt sử dụng.');
        }

        $minOrder = (float) $voucher->MinOrderAmount;
        if ($orderAmount < $minOrder) {
            throw new InvalidOperationException(sprintf(
                'Đơn hàng tối thiểu %s để áp dụng mã này.',
                vnd($minOrder)
            ));
        }

        $value = (float) $voucher->DiscountValue;
        if ($voucher->DiscountType === Voucher::TYPE_PERCENT) {
            $discount = round($orderAmount * $value / 100, 2);
            if ($voucher->MaxDiscount !== null && (float) $voucher->MaxDiscount > 0) {
                $discount = min($discount, (float) $voucher->MaxDiscount);
            }
        } else {
            $discount = $value;
        }

        $discount = max(0.0, min($discount, $orderAmount));

        return [
            'voucher' => $voucher,
            'code' => $voucher->Code,
            'discount' => round($discount, 2),
        ];
    }
}
