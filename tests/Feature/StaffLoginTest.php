<?php

namespace Tests\Feature;

use App\Mail\LoginCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reset_password_with_a_one_time_email_code(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['is_admin' => true, 'admin_otp_verified_at' => now()]);
        $this->get(route('staff.password.request'))->assertOk();
        $this->post(route('staff.password.request'), ['email' => $admin->email])
            ->assertRedirect(route('staff.password.reset'));
        $this->get(route('staff.password.reset'))->assertOk()->assertSee('Mã OTP');
        $mail = Mail::sent(\App\Mail\PasswordResetCode::class)->sole();
        $this->assertTrue($mail->hasTo($admin->email));

        $fields = ['password' => 'New-Admin42!', 'password_confirmation' => 'New-Admin42!'];
        $this->post(route('staff.password.reset'), $fields + ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->post(route('staff.password.reset'), $fields + ['code' => $mail->code])
            ->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->post(route('staff.password.reset'), $fields + ['code' => $mail->code])
            ->assertRedirect(route('staff.password.request'));
        $this->post(route('login'), ['email' => $admin->email, 'password' => $fields['password']])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_invalid_credentials_are_shown_on_the_login_page(): void
    {
        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'invalid@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Email hoặc mật khẩu không chính xác.');
    }

    public function test_admin_access_requires_an_emailed_otp(): void
    {
        Mail::fake();
        $password = 'Strong-Admin42!';
        $admin = User::factory()->create(['is_admin' => true, 'password' => $password]);

        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $admin->email, 'password' => $password, 'remember' => true])
            ->assertRedirect(route('staff.otp'));
        $this->assertGuest('web');
        $this->get('/admin/users')->assertRedirect(route('login'));
        $this->get(route('staff.otp'))->assertOk()->assertSee('Nhập mã OTP');

        $mail = Mail::sent(LoginCode::class)->sole();
        $this->assertTrue($mail->hasTo($admin->email));
        $this->from(route('staff.otp'))->post(route('staff.otp'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest('web');

        $this->post(route('staff.otp'), ['code' => $mail->code])
            ->assertRedirect(route('admin.dashboard'))->assertSessionMissing('staff_login_challenge');
        $this->assertAuthenticatedAs($admin, 'web');
        $this->get('/admin/users')->assertOk();
    }

    public function test_expired_code_is_rejected(): void
    {
        Mail::fake();
        $password = 'Strong-Admin42!';
        $admin = User::factory()->create(['is_admin' => true, 'password' => $password]);
        $this->post(route('login'), ['email' => $admin->email, 'password' => $password])
            ->assertRedirect(route('staff.otp'));

        $this->travel(5)->minutes();
        $this->post(route('staff.otp'), ['code' => Mail::sent(LoginCode::class)->sole()->code])
            ->assertRedirect(route('login'))->assertSessionMissing('staff_login_challenge');
        $this->assertGuest('web');
    }

    public function test_admin_only_needs_otp_on_the_first_successful_login(): void
    {
        Mail::fake();
        $password = 'Strong-Admin42!';
        $admin = User::factory()->create(['is_admin' => true, 'password' => $password]);

        $this->withSession(['url.intended' => route('judge.projects')]);
        $this->post(route('login'), ['email' => $admin->email, 'password' => $password])
            ->assertRedirect(route('staff.otp'));
        $this->post(route('staff.otp'), ['code' => Mail::sent(LoginCode::class)->sole()->code])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($admin->fresh()->admin_otp_verified_at);

        $this->post(route('logout'));
        Mail::fake();

        $this->post(route('login'), ['email' => $admin->email, 'password' => $password])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'web');
        Mail::assertNothingSent();
    }

    public function test_session_created_before_otp_is_rejected(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $guard = auth('web');

        $this->withSession([$guard->getName() => $admin->getAuthIdentifier()])
            ->get('/admin/users')->assertRedirect(route('login'));
        $this->assertGuest('web');
    }
}
