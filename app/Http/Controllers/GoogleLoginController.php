<?php

namespace App\Http\Controllers;

use App\Helpers\CustomerSession;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleLoginController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (CustomerSession::check()) {
            return redirect()->route('home.index');
        }

        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return $this->fail('Chức năng đăng nhập bằng Google chưa được cấu hình (thiếu GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(CartService $cartService): RedirectResponse
    {
        if (request()->has('error')) {
            return $this->fail('Bạn đã hủy đăng nhập bằng Google.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Không thể đăng nhập bằng Google. Vui lòng thử lại.' . $this->debugDetail($e));
        }

        $email = trim((string) $googleUser->getEmail());

        if ($email === '' || ! $this->emailVerified($googleUser)) {
            return $this->fail('Tài khoản Google chưa có email đã xác minh.');
        }

        try {
            $customer = $this->findOrCreateCustomer($googleUser, $email);
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Đăng nhập bằng Google thất bại. Vui lòng thử lại.' . $this->debugDetail($e));
        }

        if ($customer->IsActive === false) {
            return $this->fail('Tài khoản đã bị khoá');
        }

        CustomerSession::login($customer);

        try {
            $cartService->mergeGuestCartIntoCustomer($customer->CustomerID);
        } catch (Throwable $e) {
            report($e);
        }

        if ($customer->isAdmin()) {
            return redirect()->route('admin.dashboard.index');
        }

        return redirect()->route('product.index')->with('Success', 'Đăng nhập thành công');
    }

    private function findOrCreateCustomer(SocialiteUser $googleUser, string $email): Customer
    {
        $googleId = (string) $googleUser->getId();

        $customer = Customer::where('GoogleID', $googleId)->first();

        if ($customer) {
            if ($googleUser->getAvatar() && $customer->Avatar !== $googleUser->getAvatar()) {
                $customer->update(['Avatar' => $googleUser->getAvatar()]);
            }

            return $customer;
        }

        $customer = Customer::where('Email', $email)->first();

        if ($customer) {
            $customer->update([
                'GoogleID' => $googleId,
                'Avatar' => $customer->Avatar ?: $googleUser->getAvatar(),
            ]);

            return $customer;
        }

        return DB::transaction(function () use ($googleUser, $googleId, $email) {
            $customer = Customer::create([
                'UserName' => $this->uniqueUserName($email),
                'Email' => $email,
                'PasswordHash' => null,
                'GoogleID' => $googleId,
                'Avatar' => $googleUser->getAvatar(),
                'CreatedAt' => now(),
                'IsActive' => true,
                'RoleID' => Role::CUSTOMER,
            ]);

            CustomerProfile::create([
                'ProfileID' => $customer->CustomerID,
                'FullName' => Str::limit(trim((string) $googleUser->getName()), 100, '') ?: null,
                'Address' => '140 Lê Trọng Tấn',
                'City' => 'Hồ Chí Minh',
                'District' => 'Quận Tân Phú',
                'DateOfBirth' => '1900-01-01',
                'Gender' => 'Nam',
            ]);

            return $customer;
        });
    }

    private function uniqueUserName(string $email): string
    {
        $base = Str::ascii(Str::before($email, '@'));
        $base = preg_replace('/[^A-Za-z0-9_.\-]/', '', $base) ?: 'google';
        $base = Str::limit($base, 40, '');

        $userName = $base;
        $i = 1;

        while (Customer::where('UserName', $userName)->exists()) {
            $userName = $base . $i++;
        }

        return $userName;
    }

    private function emailVerified(SocialiteUser $googleUser): bool
    {
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : [];
        $verified = $raw['email_verified'] ?? $raw['verified_email'] ?? false;

        return filter_var($verified, FILTER_VALIDATE_BOOLEAN);
    }

    private function debugDetail(Throwable $e): string
    {
        if (! config('app.debug')) {
            return '';
        }

        $hint = match (true) {
            $e instanceof \Laravel\Socialite\Two\InvalidStateException
                => ' Gợi ý: mở web và GOOGLE_REDIRECT_URI phải cùng một địa chỉ (cùng 127.0.0.1 hoặc cùng localhost), rồi xóa cookie và thử lại.',
            str_contains($e->getMessage(), 'cURL error 60') || str_contains($e->getMessage(), 'SSL certificate')
                => ' Gợi ý: PHP chưa có chứng chỉ SSL, khai báo curl.cainfo và openssl.cafile trỏ tới cacert.pem trong php.ini.',
            str_contains($e->getMessage(), 'invalid_client') || str_contains($e->getMessage(), 'unauthorized_client')
                => ' Gợi ý: kiểm tra lại GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET rồi chạy php artisan config:clear.',
            default => '',
        };

        return ' [' . class_basename($e) . ': ' . Str::limit($e->getMessage(), 300) . ']' . $hint;
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('account.login')->withErrors(['UserName' => $message]);
    }
}
