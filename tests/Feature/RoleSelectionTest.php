<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleSelectionTest extends TestCase
{
    public function test_welcome_shows_both_login_choices(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Masuk sebagai')
            ->assertSee('Pelamar Kerja')
            ->assertSee('Penyedia Kerja')
            ->assertSee('/login?role=candidate')
            ->assertSee('/login?role=recruiter')
            ->assertSee('/register?role=candidate')
            ->assertSee('/register?role=recruiter');
    }

    public function test_role_selector_shows_both_choices(): void
    {
        $this->get('/pilih-peran')
            ->assertOk()
            ->assertSee('Masuk sebagai')
            ->assertSee('/login?role=candidate')
            ->assertSee('/login?role=recruiter')
            ->assertSee('/register?role=candidate')
            ->assertSee('/register?role=recruiter');
    }

    #[DataProvider('roles')]
    public function test_selected_role_is_carried_between_login_and_registration(string $role, string $label): void
    {
        $this->get('/login?role='.$role)
            ->assertOk()
            ->assertSee($label)
            ->assertSee('name="role" value="'.$role.'"', false)
            ->assertSee('/register?role='.$role);

        $this->get('/register?role='.$role)
            ->assertOk()
            ->assertSee($label)
            ->assertSee('name="role" value="'.$role.'"', false)
            ->assertSee('/login?role='.$role);
    }

    public function test_missing_or_invalid_role_returns_to_the_selector(): void
    {
        $this->get('/login')->assertRedirect('/pilih-peran');
        $this->get('/register?role=admin')->assertRedirect('/pilih-peran');
        $this->get('/login?role%5B%5D=candidate')->assertRedirect('/pilih-peran');
    }

    public static function roles(): array
    {
        return [
            'pelamar' => ['candidate', 'Pelamar Kerja'],
            'penyedia' => ['recruiter', 'Penyedia Kerja'],
        ];
    }
}
