<?php

namespace App\Outputs\Admin;

use App\Outputs\ApiOutput;

class BuildingPbgOutput extends ApiOutput
{
    public function format($object, $options = [])
    {
        return [
            'id' => $object->id,
            'slug_pbg' => encrypt($object->id),
            'building_id' => $object->building_id,
            'nomor_rekomendasi_pbg' => $object->nomor_rekomendasi_pbg,
            'tanggal' => $object->tanggal,
            'nama_pemilik' => $object->nama_pemilik,
            'nama_bangunan' => $object->nama_bangunan,
            'alamat' => $object->alamat,
            'fungsi' => $object->fungsi,
            'created_at' => $object->created_at,
            'updated_at' => $object->updated_at,
        ];
    }
}
