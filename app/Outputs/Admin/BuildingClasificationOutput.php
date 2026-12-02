<?php

namespace App\Outputs\Admin;

use App\Outputs\ApiOutput;

class BuildingClasificationOutput extends ApiOutput
{
    public function format($object, $options = [])
    {
        return [
            'id' => $object->id,
            'nama' => $object->nama,
            'state' => $object->state,
            'slug' => encrypt($object->id),
            'deleted_at' => $object->deleted_at,
        ];
    }
}
