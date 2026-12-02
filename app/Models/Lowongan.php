<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lowongan extends Model
{
    protected $table = 'lowongans';

    protected $fillable = [
        'recruiter_id',
        'nama_pekerjaan',
        'deskripsi_pekerjaan',
        'status',
        'alamat',
        'persyaratan',
        'rentang_gaji',
        'batas_pelamar',
        'foto',
    ];

    protected function casts(): array
    {
        return [
            'batas_pelamar' => 'integer',
            'recruiter_id' => 'integer',
        ];
    }

    public function syaratDokumen(): HasMany
    {
        return $this->hasMany(SyaratDokumen::class, 'lowongan_id');
    }
}