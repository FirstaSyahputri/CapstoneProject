<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Us01RegistrationTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const PASSWORD = 'Sandi-Uji-US01!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        Notification::fake();
    }

    public function test_candidate_registration_form_has_required_fields_without_company_field(): void
    {
        $this->get('/register?role=candidate')->assertOk()
            ->assertSee('Nama lengkap')
            ->assertSee('Nomor telepon')
            ->assertSee('Alamat')
            ->assertSee('Kata sandi')
            ->assertSee('Ulangi kata sandi')
            ->assertDontSee('Nama perusahaan');
    }

    public function test_recruiter_registration_form_shows_the_company_field(): void
    {
        $this->get('/register?role=recruiter')->assertOk()
            ->assertSee('Nama lengkap')
            ->assertSee('Nomor telepon')
            ->assertSee('Alamat')
            ->assertSee('Nama perusahaan')
            ->assertSee('Ulangi kata sandi');
    }

    #[DataProvider('roles')]
    public function test_registration_stores_profile_fields_and_redirects_to_login(string $role, string $company): void
    {
        $email = 'us01-'.$role.'@example.test';
        $form = '/register?role='.$role;

        $this->post($form, [
            'role' => $role,
            'name' => 'Akun Uji US-01',
            'email' => $email,
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Contoh No. 1, Pontianak',
            'company_name' => $company,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/login?role='.$role)
            ->assertSessionHas('status', 'Akun berhasil dibuat. Silakan masuk.');

        $this->assertGuest();

        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame($role, $user->role);
        $this->assertSame('Akun Uji US-01', $user->name);
        $this->assertSame('0812-3456-7890', $user->phone);
        $this->assertSame('Jl. Contoh No. 1, Pontianak', $user->address);
        $this->assertSame($company === '' ? null : $company, $user->company_name);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/login?role='.$role)->assertOk()
            ->assertSee('Akun berhasil dibuat. Silakan masuk.');

        // US-01: login dulu, lalu verifikasi email sebelum masuk beranda.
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

        $this->post('/email/verify', ['code' => $code])
            ->assertRedirect($role === 'candidate' ? '/seeker/beranda' : '/recruiter/dashboard');
    }

    public function test_company_name_is_required_for_recruiters(): void
    {
        $this->from('/register?role=recruiter')->post('/register?role=recruiter', [
            'role' => 'recruiter',
            'name' => 'Pemilik Usaha',
            'email' => 'us01-company-required@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 2, Pontianak',
            'company_name' => '',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/register?role=recruiter')
            ->assertSessionHasErrors(['company_name' => 'Nama perusahaan wajib diisi untuk Penyedia Kerja.']);

        $this->assertDatabaseMissing('users', ['email' => 'us01-company-required@example.test']);
    }

    public function test_candidates_cannot_smuggle_a_company_name_into_their_account(): void
    {
        $this->post('/register?role=candidate', [
            'role' => 'candidate',
            'name' => 'Pelamar Uji',
            'email' => 'us01-candidate-company@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 3, Pontianak',
            'company_name' => 'PT Tidak Seharusnya',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/login?role=candidate');

        $this->assertNull(User::where('email', 'us01-candidate-company@example.test')->sole()->company_name);
    }

    public function test_blank_required_profile_fields_are_rejected_with_clear_messages(): void
    {
        $this->from('/register?role=candidate')->post('/register?role=candidate', [
            'role' => 'candidate',
            'name' => '',
            'email' => '',
            'phone' => '',
            'address' => '',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect('/register?role=candidate')
            ->assertSessionHasErrors([
                'name' => 'Nama lengkap wajib diisi.',
                'email' => 'Email wajib diisi.',
                'phone' => 'Nomor telepon wajib diisi.',
                'address' => 'Alamat wajib diisi.',
                'password' => 'Kata sandi wajib diisi.',
            ]);

        $this->withCookie(config('session.cookie'), session()->getId())
            ->get('/register?role=candidate')->assertOk()
            ->assertSee('Nomor telepon wajib diisi.')
            ->assertSee('Alamat wajib diisi.');
    }

    public function test_invalid_phone_and_short_address_are_rejected(): void
    {
        $this->postJson('/register?role=recruiter', [
            'role' => 'recruiter',
            'name' => 'Pemilik Usaha',
            'email' => 'us01-invalid-phone@example.test',
            'phone' => 'bukan-nomor',
            'address' => 'Jl.',
            'company_name' => 'PT Contoh',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertUnprocessable()->assertJsonValidationErrors(['phone', 'address']);
    }

    public function test_duplicate_email_does_not_create_a_second_account(): void
    {
        User::factory()->create(['role' => 'candidate', 'email' => 'us01-duplicate@example.test']);

        $this->post('/register?role=candidate', [
            'role' => 'candidate',
            'name' => 'Pelamar Kedua',
            'email' => 'us01-duplicate@example.test',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 4, Pontianak',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Silakan masuk dengan akun tersebut.']);

        $this->assertSame(1, User::where('email', 'us01-duplicate@example.test')->count());
    }

    public static function roles(): array
    {
        return [
            'pelamar' => ['candidate', ''],
            'penyedia' => ['recruiter', 'PT Contoh Sejahtera'],
        ];
    }
}
