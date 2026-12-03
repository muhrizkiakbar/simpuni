<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuildingImb extends Model
{
    protected $table = 'building_imb';

    protected $fillable = [
        'building_id',
        'nomor_rekomendasi_imb_terbaru',
        'nomor_rekomendasi_lama_lainnya',
        'tanggal',
        'nama',
        'lokasi_bangunan',
        'luas',
        'penggunaan_jumlah',
        'retribusi',
    ];

    protected $casts = [
        'building_id' => 'integer',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class, 'building_id');
    }
}
