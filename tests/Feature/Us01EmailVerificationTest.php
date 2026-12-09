<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Us01EmailVerificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PASSWORD = 'Sandi-Uji-OTP!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        Notification::fake();
    }

    public function test_registration_sends_a_six_digit_code_and_leaves_the_account_unverified(): void
    {
        $this->register('otp-new@example.test');

        $user = User::where('email', 'otp-new@example.test')->sole();
        $this->assertNull($user->email_verified_at);
        $this->assertNotNull($user->email_verification_code);
        $this->assertNotSame('', $user->email_verification_code);

        Notification::assertSentTo($user, VerifyEmailCode::class, function (VerifyEmailCode $notification) {
            return preg_match('/^\d{6}$/', $notification->code) === 1;
        });
    }

    public function test_unverified_user_must_verify_before_reaching_the_role_home(): void
    {
        $this->register('otp-login@example.test');
        $this->post('/login?role=candidate', [
            'role' => 'candidate', 'email' => 'otp-login@example.test', 'password' => self::PASSWORD,
        ])->assertRedirect('/email/verify');

        $this->get('/seeker/beranda')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()
            ->assertSee('Verifikasi email')
            ->assertSee('otp-login@example.test')
            ->assertDontSee('data-verification-code', false);
    }

    public function test_correct_code_verifies_the_email_and_opens_the_role_home(): void
    {
        $this->register('otp-correct@example.test');
        $user = User::where('email', 'otp-correct@example.test')->sole();
        $code = $this->sentCode($user);

        $this->post('/login?role=candidate', [
            'role' => 'candidate', 'email' => $user->email, 'password' => self::PASSWORD,
        ])->assertRedirect('/email/verify');

        $this->post('/email/verify', ['code' => $code])->assertRedirect('/seeker/beranda');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->email_verification_code);
        $this->get('/seeker/beranda')->assertOk();
    }

    public function test_wrong_code_is_rejected_and_counted(): void
    {
        $this->register('otp-wrong@example.test');
        $user = User::where('email', 'otp-wrong@example.test')->sole();
        $code = $this->sentCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->post('/login?role=candidate', [
            'role' => 'candidate', 'email' => $user->email, 'password' => self::PASSWORD,
        ]);

        $this->from('/email/verify')->post('/email/verify', ['code' => $wrong])
            ->assertRedirect('/email/verify')
            ->assertSessionHasErrors(['code' => 'Kode verifikasi salah atau sudah kedaluwarsa.']);

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertSame(1, $user->email_verification_attempts);
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'candidate']);
        $code = $user->issueEmailVerificationCode();
        $user->forceFill(['email_verification_expires_at' => now()->subMinute()])->save();

        $this->actingAs($user)->post('/email/verify', ['code' => $code])
            ->assertSessionHasErrors(['code' => 'Kode verifikasi salah atau sudah kedaluwarsa.']);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_attempt_limit_blocks_further_guesses(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'candidate']);
        $code = $user->issueEmailVerificationCode();
        $user->forceFill(['email_verification_attempts' => 5])->save();

        $this->actingAs($user)->post('/email/verify', ['code' => $code])
            ->assertSessionHasErrors(['code']);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_issues_a_new_code_and_invalidates_the_previous_one(): void
    {
        $this->register('otp-resend@example.test');
        $user = User::where('email', 'otp-resend@example.test')->sole();
        $first = $this->sentCode($user);

        $this->post('/login?role=candidate', [
            'role' => 'candidate', 'email' => $user->email, 'password' => self::PASSWORD,
        ]);
        $this->post('/email/verification-notification')->assertRedirect()
            ->assertSessionHas('status', 'Kode verifikasi baru sudah dikirim ke emailmu.');

        Notification::assertSentToTimes($user->fresh(), VerifyEmailCode::class, 2);
        $this->actingAs($user->fresh())->post('/email/verify', ['code' => $first])
            ->assertSessionHasErrors(['code']);
    }

    public function test_verified_user_logs_in_without_the_verification_step(): void
    {
        $user = User::factory()->create(['role' => 'recruiter', 'password' => self::PASSWORD]);

        $this->post('/login?role=recruiter', [
            'role' => 'recruiter', 'email' => $user->email, 'password' => self::PASSWORD,
        ])->assertRedirect('/recruiter/dashboard');

        $this->get('/recruiter/dashboard')->assertOk();
    }

    public function test_code_entry_rejects_non_six_digit_input(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'candidate']);
        $user->issueEmailVerificationCode();

        $this->actingAs($user)->postJson('/email/verify', ['code' => '12ab'])
            ->assertUnprocessable()->assertJsonValidationErrors(['code']);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    private function register(string $email): void
    {
        $this->post('/register?role=candidate', [
            'role' => 'candidate',
            'name' => 'Akun OTP',
            'email' => $email,
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 9, Pontianak',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/login?role=candidate');
    }

    private function sentCode(User $user): string
    {
        $code = null;
        Notification::assertSentTo($user, VerifyEmailCode::class, function (VerifyEmailCode $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        return (string) $code;
    }
}
