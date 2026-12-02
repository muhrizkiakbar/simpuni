<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddressClasification extends Model
{
    protected $table = 'address_clasifications';

    protected $fillable = [
        'kode_klasifikasi', 'K1', 'K2', 'nama_jalan', 'warna',
        'ruas_no', 'ruas_id', 'ruas_nama', 'ruas_area', 'ruas_geometri',
    ];

    protected $casts = [
        'ruas_no' => 'integer',
        'ruas_geometri' => 'array',
    ];

    protected $attributes = [
        'state' => 'active',
    ];
}
