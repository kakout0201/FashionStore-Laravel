<?php

namespace App\Helpers;

/**
 * Mật khẩu mới dùng bcrypt; vẫn xác thực được định dạng cũ base64(salt[16] + HMAC-SHA256) để tương thích tài khoản cũ.
 */
class PasswordHasher
{
    private const SALT_LENGTH = 16;

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verifyPassword(string $password, ?string $stored): bool
    {
        if ($stored === null || $stored === '') {
            return false;
        }

        if (self::isModernHash($stored)) {
            return password_verify($password, $stored);
        }

        $data = base64_decode($stored, true);

        if ($data === false || strlen($data) <= self::SALT_LENGTH) {
            return false;
        }

        $salt = substr($data, 0, self::SALT_LENGTH);
        $storedHash = substr($data, self::SALT_LENGTH);
        $computedHash = hash_hmac('sha256', $password, $salt, true);

        return hash_equals($storedHash, $computedHash);
    }

    public static function needsRehash(?string $stored): bool
    {
        if ($stored === null || $stored === '' || ! self::isModernHash($stored)) {
            return true;
        }

        return password_needs_rehash($stored, PASSWORD_BCRYPT);
    }

    private static function isModernHash(string $stored): bool
    {
        return str_starts_with($stored, '$2y$')
            || str_starts_with($stored, '$2a$')
            || str_starts_with($stored, '$2b$')
            || str_starts_with($stored, '$argon2');
    }
}
