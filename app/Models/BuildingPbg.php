<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuildingPbg extends Model
{
    protected $table = 'building_pbg';

    protected $fillable = [
        'building_id',
        'nomor_rekomendasi_pbg',
        'tanggal',
        'nama_pemilik',
        'nama_bangunan',
        'alamat',
        'fungsi',
    ];

    protected $casts = [
        'building_id' => 'integer',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id');
    }
}
