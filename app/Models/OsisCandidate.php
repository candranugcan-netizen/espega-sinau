<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OsisCandidate extends Model
{
    protected $fillable = [
        'osis_election_id',
        'nomor_urut',
        'nama_ketua',
        'kelas_ketua',
        'nama_wakil',
        'kelas_wakil',
        'foto',
        'slogan',
        'visi',
        'misi',
    ];

    public function election(): BelongsTo
    {
        return $this->belongsTo(OsisElection::class, 'osis_election_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(OsisVote::class, 'osis_candidate_id');
    }

    public function getDisplayNameAttribute(): string
    {
        if (! empty($this->nama_wakil)) {
            return $this->nama_ketua.' & '.$this->nama_wakil;
        }

        return $this->nama_ketua;
    }
}
