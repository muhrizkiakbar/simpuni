<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\AddressClasification;
use App\Models\FunctionBuilding;
use App\Models\SubfunctionBuilding;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    protected $table = 'buildings';

    protected $attributes = [
        'state' => 'active',
    ];

    protected $guarded = [];

    protected $casts = [
        'address_clasification_id' => 'integer',
        'subfunction_building_id' => 'integer',
        'status_imb' => 'boolean',
        'status_pbg' => 'boolean',
        'status_slf' => 'boolean',
        'status_dok' => 'boolean',
        'jumlah_massa_bangunan' => 'integer',
        'jumlah_lantai_basement' => 'integer',
        'jumlah_unit' => 'integer',
        'kapasitas_penghuni' => 'integer',
        'tingkat_permanensi' => 'integer',
        'luas_basement' => 'decimal:2',
    ];

    public function denunciations(): HasMany
    {
        return $this->hasMany(Denunciation::class);
    }

    public function building_imb(): HasMany
    {
        return $this->hasMany(BuildingImb::class, 'building_id');
    }

    public function building_pbg(): HasMany
    {
        return $this->hasMany(BuildingPbg::class, 'building_id');
    }

    public function updated_by_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function created_by_user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function function_building(): BelongsTo
    {
        return $this->belongsTo(FunctionBuilding::class, 'function_building_id');
    }

    public function address_clasification(): BelongsTo
    {
        return $this->belongsTo(AddressClasification::class, 'address_clasification_id');
    }

    public function subfunction_building(): BelongsTo
    {
        return $this->belongsTo(SubfunctionBuilding::class, 'subfunction_building_id');
    }
}
