<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingClasification extends Model
{
    protected $table = 'building_clasifications';

    protected $fillable = ['nama'];

    protected $attributes = [
        'state' => 'active',
    ];
}
