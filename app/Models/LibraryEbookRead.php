<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryEbookRead extends Model
{
    protected $fillable = [
        'library_book_id',
        'user_id',
        'nama_pembaca',
        'tipe_pembaca',
        'identitas',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
