<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Http\Request;

/**
 * Menyimpan lowongan dari form /buat-lowongan ke tabel job_listings.
 * Jika temanmu sudah membuat controller penyimpanan lowongan, pakai milik mereka
 * dan abaikan file ini beserta route 'lowongan.store'.
 */
class JobListingController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'nama'      => ['required', 'string', 'min:3', 'max:255'],
            'deskripsi' => ['required', 'string', 'min:10'],
            'alamat'    => ['required', 'string'],
            'kuota'     => ['required', 'integer', 'min:1', 'max:1000'],
            'gaji'      => ['required', 'string', 'max:100'],
            'aktif'     => ['required', 'boolean'],
        ]);

        $job = JobListing::create([
            'recruiter_id' => $request->user()->id,
            'title'        => $data['nama'],
            'description'  => $data['deskripsi'],
            'address'      => $data['alamat'],
            'quota'        => $data['kuota'],
            'salary'       => $data['gaji'],
            'status'       => $data['aktif'] ? 1 : 0,
        ]);

        return response()->json(['ok' => true, 'id' => $job->id], 201);
    }
}
