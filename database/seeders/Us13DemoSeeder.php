<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk menguji US-13. Aman dijalankan berulang (firstOrCreate).
 * Hanya menambah baris dengan email @jobskuy.test; data kelompok tidak disentuh.
 * Jalankan: php artisan db:seed --class=Us13DemoSeeder
 */
class Us13DemoSeeder extends Seeder
{
    public function run(): void
    {
        // `role` mungkin tidak ada di $fillable model User kelompok; abaikan guard hanya di seeder ini.
        User::unguard();

        $owner = User::firstOrCreate(
            ['email' => 'owner@jobskuy.test'],
            ['name' => 'Universitas Anak Kost', 'password' => 'password', 'role' => 'recruiter']
        );
        $budi = User::firstOrCreate(
            ['email' => 'budi@jobskuy.test'],
            ['name' => 'Budi Santoso', 'password' => 'password', 'role' => 'candidate']
        );
        $siti = User::firstOrCreate(
            ['email' => 'siti@jobskuy.test'],
            ['name' => 'Siti Aminah', 'password' => 'password', 'role' => 'candidate']
        );

        $job = JobListing::firstOrCreate(
            ['recruiter_id' => $owner->id, 'title' => 'Office Boy'],
            ['description' => 'Lowongan contoh untuk uji notifikasi US-13.', 'address' => 'Alamat contoh', 'quota' => 1, 'salary' => 'Rp 3.000.000', 'status' => true]
        );

        $appBudi = Application::firstOrCreate(
            ['job_listing_id' => $job->id, 'applicant_id' => $budi->id],
            ['status' => 'pending']
        );
        $appSiti = Application::firstOrCreate(
            ['job_listing_id' => $job->id, 'applicant_id' => $siti->id],
            ['status' => 'pending']
        );

        User::reguard();

        $this->command?->info("Pemilik  : user id {$owner->id}");
        $this->command?->info("Budi     : user id {$budi->id}, lamaran id {$appBudi->id}");
        $this->command?->info("Siti     : user id {$siti->id}, lamaran id {$appSiti->id}");
    }
}
