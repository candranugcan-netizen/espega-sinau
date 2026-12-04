<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OsisElection extends Model
{
    protected $fillable = [
        'academic_year_id',
        'judul',
        'deskripsi',
        'status',
        'is_active',
        'tampilkan_hasil',
        'waktu_mulai',
        'waktu_selesai',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'tampilkan_hasil' => 'boolean',
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(OsisCandidate::class, 'osis_election_id')->orderBy('nomor_urut');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(OsisVote::class, 'osis_election_id');
    }

    public function isOpenForVoting(): bool
    {
        if ($this->status !== 'berlangsung') {
            return false;
        }

        $now = now();
        if ($this->waktu_mulai && $now->lt($this->waktu_mulai)) {
            return false;
        }
        if ($this->waktu_selesai && $now->gt($this->waktu_selesai)) {
            return false;
        }

        return true;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'berlangsung' => 'Sedang Berlangsung',
            'selesai' => 'Pemilihan Selesai',
            default => 'Persiapan / Draft',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'berlangsung' => 'bg-brand-50 text-brand-700 border-brand-200',
            'selesai' => 'bg-slate-900 text-white border-slate-900',
            default => 'bg-slate-100 text-slate-700 border-slate-300',
        };
    }
}
