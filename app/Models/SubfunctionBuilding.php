<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubfunctionBuilding extends Model
{
    protected $table = 'subfunction_buildings';

    protected $fillable = ['nama'];

    protected $attributes = [
        'state' => 'active',
    ];
}
