<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LayananGuru extends Model
{
    protected $table = 'layanan_guru';

    protected $fillable = [
        'nomor_layanan',
        'user_id',
        'jenis_layanan',
        'judul',
        'deskripsi',
        'file_lampiran',
        'nama_file_lampiran',
        'jumlah_cetak',
        'perihal_surat',
        'waktu_surat',
        'tempat_surat',
        'status',
        'tanggapan_tu',
        'file_balasan',
        'nama_file_balasan',
        'petugas_id',
        'tanggal_tanggapan',
    ];

    protected $casts = [
        'tanggal_tanggapan' => 'datetime',
        'jumlah_cetak' => 'integer',
    ];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis_layanan) {
            'cetak' => 'Cetak Dokumen',
            'surat' => 'Persuratan',
            'informasi' => 'Layanan Informasi Lain',
            default => ucfirst((string) $this->jenis_layanan),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            default => ucfirst((string) $this->status),
        };
    }
}
