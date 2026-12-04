<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DenunciationAppeal extends Model
{
    public const SUBMISSION_STATES = ['teguran_lisan', 'sp1', 'sp2', 'sp3'];

    public const PENDING = 'pending';
    public const COMPLETED = 'completed';

    protected $fillable = ['state_at_submission', 'keterangan'];

    public function logDenunciation(): BelongsTo
    {
        return $this->belongsTo(LogDenunciation::class);
    }

    public static function statusForReport(Denunciation $report): string
    {
        return $report->state === 'done' ? self::COMPLETED : self::PENDING;
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DenunciationAppealDocument::class)->orderBy('id');
    }
}