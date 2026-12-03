<?php

namespace App\Models;

use App\Models\User;
use App\Models\TypeDenunciation;
use App\Models\FunctionBuilding;
use App\Models\Duty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Denunciation extends Model
{
    protected $table = 'denunciations';
    protected $guarded = [];

    protected $attributes = [
        'state' => 'sent',
    ];

    protected $hidden = ['appeal_code', 'appeal_code_hash'];

    protected $casts = [
        'appeal_code' => 'encrypted',
        'building_id' => 'integer',
        'address_clasification_id' => 'integer',
        'building_clasification_id' => 'integer',
        'subfunction_building_id' => 'integer',
        'jumlah_massa_bangunan' => 'integer',
        'jumlah_lantai' => 'integer',
        'jumlah_lantai_basement' => 'integer',
        'jumlah_unit' => 'integer',
        'kapasitas_penghuni' => 'integer',
        'luas_bangunan' => 'decimal:2',
        'tinggi_bangunan' => 'decimal:2',
        'luas_basement' => 'decimal:2',
    ];

    public function user_pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_pelapor_id');
    }

    public function type_denunciation(): BelongsTo
    {
        return $this->belongsTo(TypeDenunciation::class, 'type_denunciation_id');
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function function_building(): BelongsTo
    {
        return $this->belongsTo(FunctionBuilding::class, 'function_building_id');
    }

    public function address_clasification(): BelongsTo
    {
        return $this->belongsTo(AddressClasification::class, 'address_clasification_id');
    }

    public function building_clasification(): BelongsTo
    {
        return $this->belongsTo(BuildingClasification::class, 'building_clasification_id');
    }

    public function subfunction_building(): BelongsTo
    {
        return $this->belongsTo(SubfunctionBuilding::class, 'subfunction_building_id');
    }

    public function duties(): HasMany
    {
        return $this->hasMany(Duty::class, 'denunciation_id', 'id');
    }

    public function appeal(): HasOne
    {
        return $this->hasOne(DenunciationAppeal::class);
    }

    public function issueAppealCode(): void
    {
        if ($this->appeal_code_hash === null) {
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
    }

    public function log_denunciations(): HasMany
    {
        return $this->hasMany(LogDenunciation::class, 'denunciation_id', 'id');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
