<?php

namespace App\Outputs\Admin;

use App\Outputs\ApiOutput;

class AddressClasificationOutput extends ApiOutput
{
    public function format($object, $options = [])
    {
        return [
            'id' => $object->id,
            'kode_klasifikasi' => $object->kode_klasifikasi,
            'K1' => $object->K1,
            'K2' => $object->K2,
            'nama_jalan' => $object->nama_jalan,
            'warna' => $object->warna,
            'ruas_ref' => $object->ruas_ref,
            'state' => $object->state,
            'slug' => encrypt($object->id),
            'deleted_at' => $object->deleted_at,
        ];
    }
}
