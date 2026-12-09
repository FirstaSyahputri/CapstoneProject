<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Us02AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PASSWORD = 'Sandi-Uji-US02!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        Notification::fake();
    }

    #[DataProvider('roles')]
    public function test_valid_credentials_redirect_to_the_correct_existing_home(
        string $role,
        string $home,
        string $view,
    ): void {
        $user = User::factory()->create(['role' => $role, 'password' => self::PASSWORD]);
        $form = '/login?role='.$role;
        $this->get($form)->assertOk();
        $sessionId = session()->getId();

        $this->withCookie(config('session.cookie'), $sessionId)
            ->post($form, ['role' => $role, 'email' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect($home);

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionId, session()->getId());
        $this->withCookie(config('session.cookie'), session()->getId())->get($home)->assertOk()->assertViewIs($view);
        $this->get('/login')->assertRedirect($home);
    }

    public function test_wrong_credentials_show_an_indonesian_message_in_the_same_form(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate', 'password' => self::PASSWORD]);
        $form = '/login?role=candidate';
        $message = 'Email, kata sandi, atau peran tidak sesuai.';

        $this->from($form)->post($form, [
            'role' => 'candidate', 'email' => $candidate->email, 'password' => 'wrong-password',
        ])->assertRedirect($form)->assertSessionHasErrors(['email' => $message]);

        $this->assertGuest();
        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($form)->assertOk()->assertSee($message)->assertDontSee('wrong-password');
    }

    public function test_blank_credentials_show_both_field_errors(): void
    {
        $form = '/login?role=recruiter';
        $messages = ['email' => 'Email wajib diisi.', 'password' => 'Kata sandi wajib diisi.'];

        $this->from($form)->post($form, ['role' => 'recruiter', 'email' => '', 'password' => ''])
            ->assertRedirect($form)->assertSessionHasErrors($messages);

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($form)->assertOk()->assertSee($messages['email'])->assertSee($messages['password']);
        $this->assertGuest();
    }

    public function test_a_valid_password_cannot_sign_in_under_a_different_role(): void
    {
        $candidate = User::factory()->create(['role' => 'candidate', 'password' => self::PASSWORD]);
        $form = '/login?role=recruiter';

        $this->from($form)->post($form, [
            'role' => 'recruiter', 'email' => $candidate->email, 'password' => self::PASSWORD,
        ])->assertRedirect($form)->assertSessionHasErrors(['email' => 'Email, kata sandi, atau peran tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_malformed_email_and_unknown_role_are_rejected_before_authentication(): void
    {
        $this->postJson('/login', ['role' => 'admin', 'email' => 'bukan-email', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonValidationErrors(['role', 'email']);

        $this->assertGuest();
    }

    #[DataProvider('roles')]
    public function test_registration_keeps_the_role_and_stores_a_hashed_password(string $role, string $home, string $view): void
    {
        $form = '/register?role='.$role;
        $email = 'new-'.$role.'@example.test';

        $this->post($form, [
            'role' => $role,
            'name' => 'Akun Uji',
            'email' => $email,
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1, Pontianak',
            'company_name' => $role === 'recruiter' ? 'PT Contoh' : null,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/login?role='.$role);

        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame($role, $user->role);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertGuest();

        // US-01: akun baru harus masuk lewat halaman login, lalu verifikasi email.
        $this->post('/login?role='.$role, [
            'role' => $role,
            'email' => $email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/email/verify');

        $code = null;
        Notification::assertSentTo($user, VerifyEmailCode::class, function (VerifyEmailCode $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        $this->post('/email/verify', ['code' => $code])->assertRedirect($home);
        $this->withCookie(config('session.cookie'), session()->getId())->get($home)->assertOk()->assertViewIs($view);
    }

    public function test_registration_rejects_unknown_roles_and_unconfirmed_passwords(): void
    {
        $this->postJson('/register', [
            'role' => 'admin', 'name' => 'Akun Uji', 'email' => 'fresh@example.test',
            'phone' => '081234567890', 'address' => 'Jl. Contoh No. 1, Pontianak',
            'password' => self::PASSWORD, 'password_confirmation' => 'different-password',
        ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'password']);

        $this->assertDatabaseMissing('users', ['email' => 'fresh@example.test']);
    }

    public function test_logout_ends_the_session_and_returns_to_welcome(): void
    {
        $user = User::factory()->create(['role' => 'candidate']);
        $this->actingAs($user)->withSession(['probe' => 'old']);
        $sessionId = session()->getId();

        $this->post('/logout')->assertRedirect('/')->assertSessionMissing('probe');

        $this->assertGuest();
        $this->assertNotSame($sessionId, session()->getId());
    }

    public function test_repeated_failed_logins_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/login', ['role' => 'candidate', 'email' => 'unknown@example.test', 'password' => self::PASSWORD])
                ->assertUnprocessable();
        }

        $this->postJson('/login', ['role' => 'candidate', 'email' => 'unknown@example.test', 'password' => self::PASSWORD])
            ->assertTooManyRequests();
        $this->assertGuest();
    }

    public static function roles(): array
    {
        return [
            'skenario 1: pelamar' => ['candidate', '/seeker/beranda', 'Seeker.beranda'],
            'skenario 2: penyedia' => ['recruiter', '/recruiter/dashboard', 'Recruiter.dashboard-penyedia'],
        ];
    }
}
