<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DenunciationAppeal extends Model
{
    public const SUBMISSION_STATES = ['teguran_lisan', 'sp1', 'sp2', 'sp3'];

    /** New 10-character codes and 32-hex historical codes, case-insensitive. */
    public const CODE_PATTERN = '/\A(?:[a-z0-9]{10}|[0-9a-f]{32})\z/i';

    protected $fillable = ['state_at_submission', 'keterangan'];

    public function logDenunciation(): BelongsTo
    {
        return $this->belongsTo(LogDenunciation::class);
    }


    public function documents(): HasMany
    {
        return $this->hasMany(DenunciationAppealDocument::class)->orderBy('id');
    }
}