<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    protected $fillable = [
        'kode_buku',
        'isbn',
        'judul',
        'pengarang',
        'penerbit',
        'tahun_terbit',
        'kategori',
        'rak',
        'stok',
        'cover',
        'file_pdf',
        'konten_online',
        'deskripsi',
        'dibaca',
    ];

    public function loans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'library_book_id');
    }

    public function activeLoans(): HasMany
    {
        return $this->hasMany(LibraryLoan::class, 'library_book_id')->where('status', 'dipinjam');
    }

    public function getStokTersediaAttribute(): int
    {
        $dipinjam = $this->active_loans_count ?? $this->activeLoans()->count();

        return max(0, (int) $this->stok - (int) $dipinjam);
    }

    public function getHasDigitalAttribute(): bool
    {
        return ! empty($this->file_pdf) || ! empty($this->konten_online);
    }
}
