<?php

namespace App\Outputs\Admin;

use App\Outputs\ApiOutput;

class BuildingImbOutput extends ApiOutput
{
    public function format($object, $options = [])
    {
        return [
            'id' => $object->id,
            'slug_imb' => encrypt($object->id),
            'building_id' => $object->building_id,
            'nomor_rekomendasi_imb_terbaru' => $object->nomor_rekomendasi_imb_terbaru,
            'nomor_rekomendasi_lama_lainnya' => $object->nomor_rekomendasi_lama_lainnya,
            'tanggal' => $object->tanggal,
            'nama' => $object->nama,
            'lokasi_bangunan' => $object->lokasi_bangunan,
            'luas' => $object->luas,
            'penggunaan_jumlah' => $object->penggunaan_jumlah,
            'retribusi' => $object->retribusi,
            'created_at' => $object->created_at,
            'updated_at' => $object->updated_at,
        ];
    }
}
