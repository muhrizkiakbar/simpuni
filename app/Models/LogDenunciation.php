<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Denunciation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LogDenunciation extends Model
{
    protected $table = 'log_denunciations';
    protected $guarded = [];

    protected $hidden = ['appeal_code', 'appeal_code_hash'];

    protected $casts = ['appeal_code' => 'encrypted'];

    public function appeal(): HasOne
    {
        return $this->hasOne(DenunciationAppeal::class);
    }

    public function issueAppealCode(): void
    {
        if ($this->appeal_code_hash !== null) {
            return;
        }

        $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
        do {
            $code = '';
            for ($index = 0; $index < 10; $index++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $hash = hash('sha256', $code);
        } while (static::query()->where('appeal_code_hash', $hash)->exists());

        $this->appeal_code = $code;
        $this->appeal_code_hash = $hash;
    }

    public function user_admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_admin_id');
    }

    public function denunciation(): BelongsTo
    {
        return $this->belongsTo(Denunciation::class, 'denunciation_id');
    }
}
