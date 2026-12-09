<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class Us02AccessTest extends TestCase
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

    public function test_role_homes_and_recruiter_aliases_require_a_session(): void
    {
        foreach (['/seeker/beranda', '/recruiter/dashboard', '/dashboard-penyedia', '/buat-lowongan', '/notifikasi'] as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }

    public function test_candidates_cannot_access_recruiter_pages_or_submit_recruiter_forms(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'candidate']));

        $this->get('/recruiter/dashboard')->assertForbidden();
        $this->get('/daftar-pelamar')->assertForbidden();
        $this->post('/recruiter/lowongan')->assertForbidden();
        $this->delete('/lowongan-saya/delete-kasir')->assertForbidden();
    }

    public function test_recruiters_cannot_access_candidate_home_or_notifications(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recruiter']));

        $this->get('/seeker/beranda')->assertForbidden();
        $this->get('/notifikasi')->assertForbidden();
        $this->post('/notifikasi/baca-semua')->assertForbidden();
    }

    public function test_a_session_with_an_unrecognized_role_cannot_access_either_home(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'legacy']));

        $this->get('/seeker/beranda')->assertForbidden();
        $this->get('/recruiter/dashboard')->assertForbidden();
        $this->get('/login')->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Keluar');
    }

    public function test_recruiter_home_and_applicant_list_only_show_owned_records(): void
    {
        $owner = User::factory()->create(['role' => 'recruiter']);
        $otherOwner = User::factory()->create(['role' => 'recruiter']);
        [$ownCandidate] = $this->applicationFor($owner, 'Pelamar Milik Sendiri');
        [$otherCandidate] = $this->applicationFor($otherOwner, 'Pelamar Usaha Lain');

        $this->actingAs($owner);

        foreach (['/recruiter/dashboard', '/recruiter/pelamar'] as $path) {
            $this->get($path)->assertOk()->assertSee($ownCandidate->name)->assertDontSee($otherCandidate->name);
        }
    }

    public function test_recruiters_cannot_view_or_change_applications_for_other_recruiters(): void
    {
        $owner = User::factory()->create(['role' => 'recruiter']);
        $otherOwner = User::factory()->create(['role' => 'recruiter']);
        [, $application] = $this->applicationFor($otherOwner, 'Pelamar Usaha Lain');

        $this->actingAs($owner);
        $this->get(route('recruiter.pelamar.show', $application))->assertNotFound();
        $this->patch(route('recruiter.lamaran.status.update', $application), ['status' => 'viewed'])->assertNotFound();

        $this->assertSame('pending', $application->fresh()->status);
    }

    public function test_status_notifications_still_reach_the_signed_in_candidate(): void
    {
        $owner = User::factory()->create(['role' => 'recruiter']);
        [$candidate, $application] = $this->applicationFor($owner, 'Pelamar Uji Notifikasi');

        $this->actingAs($owner)->patch(route('recruiter.lamaran.status.update', $application), [
            'status' => 'rejected',
            'rejection_note' => 'Contoh pesan dari penyedia.',
        ])->assertRedirect(route('recruiter.pelamar.show', $application));

        $notice = $candidate->notifications()->firstOrFail();
        $target = route('lamaran.show', $application).'?n='.$notice->id;
        $this->actingAs($candidate)->get('/notifikasi')->assertOk()->assertSee('Lowongan Uji');
        $this->get(route('notifikasi.open', $notice->id))->assertRedirect($target);
        $this->assertNotNull($notice->fresh()->read_at);
        $this->get($target)->assertOk()->assertSee('Contoh pesan dari penyedia.');
    }

    public function test_sign_in_does_not_accept_a_password_longer_than_the_bcrypt_limit(): void
    {
        $password = str_repeat('a', 72);
        $candidate = User::factory()->create(['role' => 'candidate', 'password' => $password]);

        $this->postJson('/login', [
            'role' => 'candidate', 'email' => $candidate->email, 'password' => $password.'a',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertGuest();
    }

    public function test_role_is_checked_before_looking_up_private_application_records(): void
    {
        $owner = User::factory()->create(['role' => 'recruiter']);
        [, $application] = $this->applicationFor($owner, 'Pelamar Uji');
        $path = route('lamaran.show', $application);
        $missing = route('lamaran.show', 9999999);
        $this->get($path)->assertRedirect('/login');
        $this->get($missing)->assertRedirect('/login');
        $this->getJson($missing)->assertUnauthorized();

        $this->actingAs($owner);
        config(['app.debug' => false]);

        $json = $this->getJson($path)->assertForbidden();
        $this->getJson($missing)->assertForbidden()->assertExactJson($json->json());

        $html = $this->get($path)->assertForbidden()
            ->assertSee('Kamu masuk sebagai Penyedia Kerja.')
            ->assertSee('href="'.route('recruiter.dashboard').'"', false)
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
        $missingHtml = $this->withCookie(config('session.cookie'), session()->getId())
            ->get($missing)->assertForbidden();
        $this->assertSame($html->getContent(), $missingHtml->getContent());
    }

    public function test_an_out_of_range_application_id_returns_not_found_instead_of_server_error(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recruiter']));
        $id = '999999999999999999999999999999';

        $this->get(route('recruiter.pelamar.show', $id))->assertNotFound();
        $this->patch(route('recruiter.lamaran.status.update', $id), ['status' => 'viewed'])->assertNotFound();
    }

    private function applicationFor(User $owner, string $candidateName): array
    {
        $candidate = User::factory()->create(['role' => 'candidate', 'name' => $candidateName]);
        $job = JobListing::create([
            'recruiter_id' => $owner->id,
            'title' => 'Lowongan Uji',
            'description' => 'Deskripsi lowongan untuk pengujian US-02.',
            'address' => 'Alamat fiktif',
            'quota' => 2,
            'salary' => 'Rp 3.000.000',
            'status' => true,
        ]);
        $application = Application::create([
            'job_listing_id' => $job->id,
            'applicant_id' => $candidate->id,
            'status' => 'pending',
        ]);

        return [$candidate, $application];
    }
}
