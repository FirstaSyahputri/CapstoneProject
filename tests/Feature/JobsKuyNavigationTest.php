<?php

namespace Tests\Feature;

use App\Models\JobListing;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class JobsKuyNavigationTest extends TestCase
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

    public function test_candidate_home_shows_a_real_empty_state_without_dead_example_cards(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'candidate']));

        $this->get('/seeker/beranda')->assertOk()
            ->assertSee('Belum Ada Lowongan Tersedia')
            ->assertDontSee('Contoh Lowongan')
            ->assertDontSee('class="job-title', false);
    }

    public function test_candidate_can_open_a_real_job_from_the_recruiter_form(): void
    {
        $recruiter = User::factory()->create(['role' => 'recruiter']);

        $this->actingAs($recruiter)->post(route('recruiter.lowongan.store'), [
            'namaPekerjaan' => 'Lowongan uji JobsKuy',
            'deskripsi' => 'Deskripsi fiktif untuk menguji publikasi lowongan.',
            'alamat' => 'Alamat uji Pontianak',
            'kuota' => 2,
            'gaji' => 'Rp 3.000.000',
            'status' => '1',
            'dokumen' => ['Ijazah'],
            'latitude' => 0.025,
            'longitude' => 109.339,
        ])->assertRedirect(route('recruiter.lowongan.index'));

        $job = JobListing::sole();
        $this->assertSame($recruiter->id, $job->recruiter_id);
        $this->actingAs(User::factory()->create(['role' => 'candidate']));
        $detail = route('seeker.detail', $job);

        $this->get('/seeker/beranda')->assertOk()->assertSee($job->title)->assertSee($detail);
        $this->get($detail)->assertOk()->assertSee($job->title)->assertSee('Ijazah');
        $this->get('/seeker/peta-lowongan')->assertOk()->assertSee($job->title);
    }

    public function test_welcome_explains_the_signed_in_role_and_links_to_its_home(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recruiter']));

        $this->get('/')->assertOk()
            ->assertSee('Saat ini kamu masuk sebagai Penyedia Kerja.')
            ->assertSee('/recruiter/dashboard')
            ->assertDontSee('/login?role=candidate');
    }

    public function test_recruiter_message_preview_does_not_open_a_missing_template(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'recruiter']));

        $this->get(route('recruiter.pesan.index'))->assertOk()
            ->assertSee('Pesan Saya')
            ->assertSee('Fitur pesan akan dikembangkan pada tahap berikutnya.');
    }
}
