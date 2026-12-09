<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Us02FormRegressionTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    public function test_invalid_form_values_are_not_rendered_as_errors_in_the_template(): void
    {
        $form = '/register?role=candidate';
        $this->from($form)->post($form, [
            'role' => 'candidate', 'name' => ['invalid'], 'email' => ['invalid'],
        ])->assertRedirect($form)->assertSessionHasErrors(['name', 'email']);

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($form)->assertOk()
            ->assertSee('Masukkan nama lengkap yang valid.')
            ->assertSee('Masukkan alamat email yang valid.')
            ->assertSee('name="name" type="text" value=""', false)
            ->assertSee('name="email" type="email" value=""', false);
    }

    public function test_old_name_and_email_strings_are_preserved_and_escaped(): void
    {
        $form = '/register?role=candidate';
        $this->from($form)->post($form, [
            'role' => 'candidate', 'name' => 'Nama <Uji>', 'email' => 'candidate@example.test',
        ])->assertRedirect($form)->assertSessionHasErrors(['password']);

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get($form)->assertOk()
            ->assertSee('value="Nama &lt;Uji&gt;"', false)
            ->assertSee('value="candidate@example.test"', false);
    }

    #[DataProvider('invalidBcryptPasswords')]
    public function test_registration_rejects_invalid_bcrypt_passwords(string $password): void
    {
        $email = 'invalid-password@example.test';
        $this->postJson('/register', [
            'role' => 'candidate', 'name' => 'Akun uji', 'email' => $email,
            'password' => $password, 'password_confirmation' => $password,
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public static function invalidBcryptPasswords(): array
    {
        return [
            'null byte' => ["SandiUji\0Lanjutan"],
            'over 72 bytes' => [str_repeat('é', 37)],
        ];
    }

    public function test_login_rejects_passwords_with_null_bytes_before_authenticating(): void
    {
        $user = User::factory()->create(['role' => 'candidate', 'password' => 'SandiUjiLanjutan']);
        $this->postJson('/login', [
            'role' => 'candidate', 'email' => $user->email, 'password' => "SandiUji\0Lanjutan",
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
        $this->assertGuest();
    }

    public function test_registration_hashes_the_users_input_even_if_it_looks_like_a_hash(): void
    {
        $submitted = Hash::make('Synthetic base fixture only');
        $email = 'hash-shaped@example.test';

        $this->post('/register', [
            'role' => 'recruiter', 'name' => 'Akun uji', 'email' => $email,
            'phone' => '081234567890', 'address' => 'Jl. Contoh No. 1, Pontianak',
            'company_name' => 'PT Contoh',
            'password' => $submitted, 'password_confirmation' => $submitted,
        ])->assertRedirect('/login?role=recruiter');

        $user = User::where('email', $email)->firstOrFail();
        $this->assertNotSame($submitted, $user->password);
        $this->assertTrue(Hash::check($submitted, $user->password));
    }

    public function test_rate_limit_is_explained_in_indonesian_and_keeps_retry_after(): void
    {
        $form = '/login?role=candidate';
        $data = ['role' => 'candidate', 'email' => 'unmatched@example.test', 'password' => 'Sandi uji'];
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson($form, $data)->assertUnprocessable();
        }

        $message = 'Terlalu banyak percobaan. Silakan coba lagi sebentar.';
        foreach ([$form, '/register?role=candidate'] as $target) {
            $html = $this->post($target, $data)->assertTooManyRequests()->assertSee($message);
            $json = $this->postJson($target, $data)->assertTooManyRequests()->assertExactJson(['message' => $message]);

            $this->assertGreaterThan(0, (int) $html->headers->get('Retry-After'));
            $this->assertGreaterThan(0, (int) $json->headers->get('Retry-After'));
        }
    }

    public function test_only_the_current_session_cookie_name_authenticates_a_valid_session(): void
    {
        $this->assertSame('array', config('session.driver'));
        $legacyCookie = Str::slug((string) env('APP_NAME', 'laravel')).'-session';
        $currentCookie = config('session.cookie');
        $this->assertNotSame($legacyCookie, $currentCookie);
        if (($override = env('SESSION_COOKIE')) !== null) {
            $this->assertSame($override, $currentCookie);
        }

        $candidate = User::factory()->create(['role' => 'candidate']);
        $session = session();
        $session->setId(Str::random(40));
        $session->put(Auth::guard('web')->getName(), $candidate->getKey());
        $session->save();
        $sessionId = $session->getId();
        $session->flush();

        $this->withCookie($legacyCookie, $sessionId)
            ->get('/seeker/beranda')->assertRedirect('/login');
        $this->assertGuest();

        Auth::forgetGuards();
        $this->withCookie($currentCookie, $sessionId)
            ->get('/seeker/beranda')->assertOk()->assertCookie($currentCookie);
        $this->assertAuthenticatedAs($candidate);
    }
}
