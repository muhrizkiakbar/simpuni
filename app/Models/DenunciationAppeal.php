<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DenunciationAppeal extends Model
{
    public const SUBMISSION_STATES = ['teguran_lisan', 'sp1', 'sp2', 'sp3'];

    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const REJECTED = 'rejected';
    public const DECISIONS = [self::ACCEPTED, self::REJECTED];

    protected $fillable = ['state_at_submission', 'keterangan', 'status'];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function denunciation(): BelongsTo
    {
        return $this->belongsTo(Denunciation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DenunciationAppealDocument::class)->orderBy('id');
    }
}