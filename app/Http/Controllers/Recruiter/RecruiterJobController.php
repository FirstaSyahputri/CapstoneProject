<?php

namespace App\Http\Controllers\Recruiter;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecruiterJobController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR LOWONGAN
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $lowongansAktif = JobListing::with('syaratDokumen')
            ->withCount('applications')
            ->where('status', true)
            ->latest()
            ->paginate(5, ['*'], 'aktif_page')
            ->withQueryString();

        $lowongansNonaktif = JobListing::with('syaratDokumen')
            ->withCount('applications')
            ->where('status', false)
            ->latest()
            ->paginate(5, ['*'], 'nonaktif_page')
            ->withQueryString();

        return view(
            'Recruiter.lowongan-saya',
            compact('lowongansAktif', 'lowongansNonaktif')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL LOWONGAN
    |--------------------------------------------------------------------------
    */

    public function showDetail(int $jobListing): View
    {
        $job = JobListing::with('syaratDokumen')
            ->findOrFail($jobListing);

        return view(
            'Recruiter.detail-lowongan',
            compact('job')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE LOWONGAN
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $jobListing
    ): JsonResponse|RedirectResponse {

        $job = JobListing::findOrFail($jobListing);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI DATA
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'namaPekerjaan' => [
                'required',
                'string',
                'min:3',
                'max:150',
            ],

            'deskripsi' => [
                'required',
                'string',
                'min:10',
            ],

            'alamat' => [
                'required',
                'string',
                'max:2000',
            ],

            'kuota' => [
                'required',
                'integer',
                'min:1',
                'max:1000',
            ],

            'gaji' => [
                'required',
                'string',
                'max:100',
                'regex:/\d/',
            ],

            'deadline' => [
                'required',
                'date',
                'after_or_equal:today',
            ],

            'status' => [
                'sometimes',
                'boolean',
            ],

            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
            ],

            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
            ],

            'dokumen' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],

            'dokumen.*' => [
                'required',
                'string',
                'min:1',
                'max:30',
            ],

        ], [
            'namaPekerjaan.required' =>
                'Nama pekerjaan wajib diisi.',

            'namaPekerjaan.min' =>
                'Nama pekerjaan minimal 3 karakter.',

            'namaPekerjaan.max' =>
                'Nama pekerjaan maksimal 150 karakter.',

            'deskripsi.required' =>
                'Deskripsi pekerjaan wajib diisi.',

            'deskripsi.min' =>
                'Deskripsi pekerjaan minimal 10 karakter.',

            'alamat.required' =>
                'Alamat pekerjaan wajib diisi.',

            'kuota.required' =>
                'Batas maksimal pelamar wajib diisi.',

            'kuota.integer' =>
                'Batas pelamar harus berupa bilangan bulat.',

            'kuota.min' =>
                'Minimal batas pelamar adalah 1.',

            'kuota.max' =>
                'Maksimal batas pelamar adalah 1000.',

            'gaji.required' =>
                'Rentang gaji wajib diisi.',

            'gaji.regex' =>
                'Rentang gaji harus mengandung angka.',

            'deadline.required' =>
                'Batas akhir lamaran wajib diisi.',

            'deadline.date' =>
                'Format deadline tidak valid.',

            'deadline.after_or_equal' =>
                'Deadline tidak boleh sebelum hari ini.',

            'latitude.numeric' =>
                'Latitude harus berupa angka.',

            'latitude.between' =>
                'Nilai latitude tidak valid.',

            'longitude.numeric' =>
                'Longitude harus berupa angka.',

            'longitude.between' =>
                'Nilai longitude tidak valid.',

            'dokumen.required' =>
                'Tambahkan minimal satu syarat dokumen.',

            'dokumen.min' =>
                'Minimal satu syarat dokumen harus tersedia.',

            'dokumen.max' =>
                'Maksimal 10 syarat dokumen.',

            'dokumen.*.required' =>
                'Nama dokumen tidak boleh kosong.',

            'dokumen.*.max' =>
                'Nama dokumen maksimal 30 karakter.',
        ]);

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KOORDINAT
        |--------------------------------------------------------------------------
        */

        $latitude = array_key_exists('latitude', $validated)
            ? $validated['latitude']
            : $job->latitude;

        $longitude = array_key_exists('longitude', $validated)
            ? $validated['longitude']
            : $job->longitude;

        if (($latitude === null) !== ($longitude === null)) {
            throw ValidationException::withMessages([
                'latitude' =>
                    'Koordinat lokasi harus lengkap. Pilih titik lokasi pada peta.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SYARAT DOKUMEN
        |--------------------------------------------------------------------------
        */

        $dokumen = collect($validated['dokumen'])
            ->map(fn ($nama) => trim($nama))
            ->values();

        if ($dokumen->contains(fn ($nama) => $nama === '')) {
            throw ValidationException::withMessages([
                'dokumen' =>
                    'Nama dokumen tidak boleh kosong.',
            ]);
        }

        if ($dokumen->contains(
            fn ($nama) => mb_strlen($nama) > 30
        )) {
            throw ValidationException::withMessages([
                'dokumen' =>
                    'Nama dokumen maksimal 30 karakter.',
            ]);
        }

        $namaDokumenUnik = $dokumen
            ->map(fn ($nama) => mb_strtolower($nama))
            ->unique()
            ->count();

        if ($namaDokumenUnik !== $dokumen->count()) {
            throw ValidationException::withMessages([
                'dokumen' =>
                    'Nama dokumen tidak boleh duplikat.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PERUBAHAN DALAM TRANSAKSI
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $job,
            $validated,
            $dokumen,
            $request,
            $latitude,
            $longitude
        ) {

            // Update informasi utama lowongan.
            $job->update([
                'title' => trim($validated['namaPekerjaan']),
                'description' => trim($validated['deskripsi']),
                'address' => trim($validated['alamat']),
                'quota' => (int) $validated['kuota'],
                'salary' => trim($validated['gaji']),
                'status' => $request->boolean('status'),
                'deadline' => $validated['deadline'],
                'latitude' => $latitude,
                'longitude' => $longitude,
            ]);

            // Hapus seluruh syarat dokumen sebelumnya.
            $job->syaratDokumen()->delete();

            // Simpan seluruh syarat dokumen terbaru.
            $job->syaratDokumen()->createMany(
                $dokumen->map(function ($nama) {
                    return [
                        'nama_dokumen' => $nama,
                    ];
                })->all()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | AMBIL ULANG DATA TERBARU
        |--------------------------------------------------------------------------
        |
        | Jangan menggunakan relasi syaratDokumen dari model $job
        | yang sebelumnya mungkin sudah memuat data lama.
        |
        */

        $jobTerbaru = JobListing::with('syaratDokumen')
            ->findOrFail($job->id);

        /*
        |--------------------------------------------------------------------------
        | RESPONS AJAX / JSON
        |--------------------------------------------------------------------------
        */

        if ($request->expectsJson()) {

            return response()->json([
                'message' =>
                    'Perubahan lowongan berhasil disimpan!',

                'job' => [
                    'id' => $jobTerbaru->id,

                    'title' => $jobTerbaru->title,

                    'description' => $jobTerbaru->description,

                    'address' => $jobTerbaru->address,

                    'quota' => $jobTerbaru->quota,

                    'salary' => $jobTerbaru->salary,

                    'status' => $jobTerbaru->status,

                    'deadline' => $jobTerbaru->deadline
                        ? $jobTerbaru->deadline->format('Y-m-d')
                        : null,

                    'latitude' => $jobTerbaru->latitude,

                    'longitude' => $jobTerbaru->longitude,

                    // Selalu ambil dokumen dari relasi terbaru.
                    'syarat_dokumen' => $jobTerbaru->syaratDokumen
                        ->pluck('nama_dokumen')
                        ->values()
                        ->all(),
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | RESPONS REDIRECT
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('recruiter.lowongan.show', [
                'jobListing' => $jobTerbaru->id,
            ])
            ->with(
                'success',
                'Perubahan lowongan berhasil disimpan!'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS LOWONGAN
    |--------------------------------------------------------------------------
    */

    public function destroy(int $jobListing): RedirectResponse
    {
        $job = JobListing::findOrFail($jobListing);

        DB::transaction(function () use ($job) {

            $job->applications()->delete();

            $job->syaratDokumen()->delete();

            $job->delete();
        });

        return redirect()
            ->route('lowongan-saya')
            ->with(
                'success',
                'Lowongan berhasil dihapus!'
            );
    }
}
