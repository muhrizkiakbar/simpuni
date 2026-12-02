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
            'ruas_no' => $object->ruas_no,
            'ruas_id' => $object->ruas_id,
            'ruas_nama' => $object->ruas_nama,
            'ruas_area' => $object->ruas_area,
            'state' => $object->state,
            'slug' => encrypt($object->id),
            'deleted_at' => $object->deleted_at,
        ];
    }

    public function detail_format($object, $options = [])
    {
        return $this->format($object, $options) + ['ruas_geometri' => $object->ruas_geometri];
    }
}
