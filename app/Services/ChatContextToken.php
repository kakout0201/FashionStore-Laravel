<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** Danh tính khách cho một lượt chat. AI service chỉ chuyển tiếp, không đọc và không tạo được. */
class ChatContextToken
{
    private const LIFETIME_SECONDS = 60;

    public static function issue(?int $customerId): string
    {
        return Crypt::encryptString(json_encode([
            'purpose' => 'chat',
            'customer_id' => $customerId,
            'exp' => now()->getTimestamp() + self::LIFETIME_SECONDS,
        ]));
    }

    /** @return array{customer_id: ?int}|null null khi token bị sửa, sai mục đích hoặc hết hạn */
    public static function read(?string $token): ?array
    {
        try {
            $data = json_decode(Crypt::decryptString((string) $token), true);
        } catch (DecryptException) {
            return null;
        }

        if (($data['purpose'] ?? null) !== 'chat' || ($data['exp'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return ['customer_id' => $data['customer_id']];
    }
}
