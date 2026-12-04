<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryMember extends Model
{
    protected $fillable = [
        'user_id',
        'nomor_anggota',
        'tipe_anggota',
        'status',
        'tanggal_daftar',
    ];

    protected $casts = [
        'tanggal_daftar' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'library_member_id');
    }

    public function activeLoans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'library_member_id')->where('status', 'dipinjam');
    }
}
