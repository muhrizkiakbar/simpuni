<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddressClasification extends Model
{
    protected $table = 'address_clasifications';

    protected $fillable = ['kode_klasifikasi', 'K1', 'K2', 'nama_jalan', 'warna', 'ruas_ref'];

    protected $attributes = [
        'state' => 'active',
    ];
}
