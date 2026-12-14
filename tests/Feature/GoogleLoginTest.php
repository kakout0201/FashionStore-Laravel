<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'test-client-secret',
            'services.google.redirect' => 'http://127.0.0.1:8000/Account/GoogleCallback',
        ]);
    }

    private function mockGoogleUser(string $id, string $email, string $name = 'Nguyễn Văn Google', bool $verified = true): void
    {
        $user = (new GoogleUser())->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verified])->map([
            'id' => $id,
            'email' => $email,
            'name' => $name,
            'avatar' => 'https://lh3.googleusercontent.com/a/avatar-' . $id,
        ]);

        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_login_and_register_pages_show_google_button(): void
    {
        $this->get('/Account/Login')->assertOk()
            ->assertSee('Đăng nhập bằng Google')
            ->assertSee(route('account.google'), false);

        $this->get('/Account/Register')->assertOk()
            ->assertSee(route('account.google'), false);
    }

    public function test_redirect_goes_to_google(): void
    {
        $response = $this->get('/Account/GoogleLogin');

        $response->assertRedirect();
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/auth', $response->headers->get('Location'));
        $this->assertStringContainsString('client_id=test-client-id', $response->headers->get('Location'));
    }

    public function test_redirect_shows_error_when_not_configured(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/Account/GoogleLogin')
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors('UserName');
    }

    public function test_new_google_user_becomes_customer_without_password(): void
    {
        $this->mockGoogleUser('109876543210', 'nguoi.moi@gmail.com');

        $this->get('/Account/GoogleCallback?code=abc&state=xyz')
            ->assertRedirect(route('product.index'))
            ->assertSessionHas('Success', 'Đăng nhập thành công');

        $customer = Customer::where('GoogleID', '109876543210')->first();
        $this->assertNotNull($customer);
        $this->assertSame('nguoi.moi@gmail.com', $customer->Email);
        $this->assertSame('nguoi.moi', $customer->UserName);
        $this->assertNull($customer->PasswordHash);
        $this->assertSame(Role::CUSTOMER, $customer->RoleID);
        $this->assertStringContainsString('avatar-109876543210', $customer->Avatar);
        $this->assertSame('Nguyễn Văn Google', CustomerProfile::find($customer->CustomerID)->FullName);
        $this->assertSame($customer->CustomerID, session('CustomerID'));

        $this->get('/Account/Logout');
        $this->get('/Account/GoogleCallback?code=abc&state=xyz')->assertRedirect(route('product.index'));
        $this->assertSame(1, Customer::where('Email', 'nguoi.moi@gmail.com')->count());
    }

    public function test_google_login_links_existing_account_by_email(): void
    {
        $existing = Customer::where('UserName', 'nguyenvana')->first();
        $this->mockGoogleUser('555', $existing->Email);

        $countBefore = Customer::count();

        $this->get('/Account/GoogleCallback?code=abc')
            ->assertRedirect(route('product.index'))
            ->assertSessionHas('CustomerID', $existing->CustomerID);

        $this->assertSame($countBefore, Customer::count());
        $this->assertSame('555', $existing->fresh()->GoogleID);
        $this->assertNotNull($existing->fresh()->PasswordHash);
    }

    public function test_admin_email_goes_to_dashboard(): void
    {
        $admin = Customer::where('UserName', 'admin')->first();
        $this->mockGoogleUser('777', $admin->Email);

        $this->get('/Account/GoogleCallback?code=abc')
            ->assertRedirect(route('admin.dashboard.index'));
    }

    public function test_username_collision_gets_number_suffix(): void
    {
        // Đã có tài khoản UserName "nguyenvana" với email khác
        $this->mockGoogleUser('888', 'nguyenvana@another-mail.com');

        $this->get('/Account/GoogleCallback?code=abc')->assertRedirect(route('product.index'));

        $this->assertSame('nguyenvana1', Customer::where('GoogleID', '888')->value('UserName'));
    }

    public function test_locked_account_cannot_log_in_with_google(): void
    {
        $existing = Customer::where('UserName', 'nguyenvana')->first();
        $existing->update(['IsActive' => false]);
        $this->mockGoogleUser('999', $existing->Email);

        $this->get('/Account/GoogleCallback?code=abc')
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors(['UserName' => 'Tài khoản đã bị khoá']);
        $this->assertNull(session('CustomerID'));
    }

    public function test_unverified_email_is_rejected(): void
    {
        $this->mockGoogleUser('1000', 'chua.xac.minh@gmail.com', verified: false);

        $this->get('/Account/GoogleCallback?code=abc')
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors('UserName');
        $this->assertDatabaseMissing('Customers', ['Email' => 'chua.xac.minh@gmail.com']);
    }

    public function test_cancel_or_provider_error_returns_to_login(): void
    {
        $this->get('/Account/GoogleCallback?error=access_denied')
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors(['UserName' => 'Bạn đã hủy đăng nhập bằng Google.']);

        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andThrow(new RuntimeException('invalid state'));
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get('/Account/GoogleCallback?code=abc')
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors('UserName');
    }

    public function test_debug_mode_shows_cause_of_google_error(): void
    {
        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('user')->andThrow(new \Laravel\Socialite\Two\InvalidStateException());
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        config(['app.debug' => true]);
        $this->followingRedirects()->get('/Account/GoogleCallback?code=abc')
            ->assertSee('InvalidStateException')
            ->assertSee('cùng 127.0.0.1 hoặc cùng localhost');

        config(['app.debug' => false]);
        $this->followingRedirects()->get('/Account/GoogleCallback?code=abc')
            ->assertSee('Không thể đăng nhập bằng Google. Vui lòng thử lại.')
            ->assertDontSee('InvalidStateException');
    }

    public function test_google_only_account_gets_hint_when_using_password_form(): void
    {
        $this->mockGoogleUser('1234', 'chi.google@gmail.com');
        $this->get('/Account/GoogleCallback?code=abc');
        $this->get('/Account/Logout');

        $this->from('/Account/Login')
            ->post('/Account/Login', ['UserName' => 'chi.google@gmail.com', 'Password' => 'bat-ky'])
            ->assertRedirect('/Account/Login')
            ->assertSessionHasErrors('UserName');
        $this->assertNull(session('CustomerID'));
    }
}
