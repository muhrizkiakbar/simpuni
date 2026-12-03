<?php

namespace App\Outputs\Admin;

use App\Outputs\ApiOutput;
use App\Outputs\Admin\AddressClasificationOutput;
use App\Outputs\Admin\FunctionBuildingOutput;
use App\Outputs\Admin\UserOutput;
use App\Outputs\Admin\SubfunctionBuildingOutput;
use App\Outputs\Admin\AttachmentOutput;
use Illuminate\Support\Facades\Storage;

class BuildingOutput extends ApiOutput
{
    /**
     * Format the data for a single object or collection.
     *
     * @param mixed $object
     * @param array $fields
     * @return array
     */
    public function format($object, $options = [])
    {
        $address_clasification_output = new AddressClasificationOutput();
        $function_building_output = new FunctionBuildingOutput();
        $subfunction_building_output = new SubfunctionBuildingOutput();
        $user_output = new UserOutput();

        $data = [
            'id' => $object->id,
            'nomor_bangunan' => $object->nomor_bangunan,
            'nomor_dokumen_bangunan' => $object->nomor_dokumen_bangunan,
            'status_imb' => $object->status_imb,
            'status_pbg' => $object->status_pbg,
            'status_slf' => $object->status_slf,
            'status_dok' => $object->status_dok,
            'rw' => $object->rw,
            'rt' => $object->rt,
            'name' => $object->name,
            'alamat' => $object->alamat,
            'sisi_bangunan' => $object->sisi_bangunan,
            'ruas_jalan' => $object->ruas_jalan,
            'kecamatan_id' => $object->kecamatan_id,
            'kecamatan' => $object->kecamatan,
            'kelurahan_id' => $object->kelurahan_id,
            'kelurahan' => $object->kelurahan,
            'luas_bangunan' => $object->luas_bangunan,
            'banyak_lantai' => $object->banyak_lantai,
            'ketinggian' => $object->ketinggian,
            'longitude' => $object->longitude,
            'latitude' => $object->latitude,
            'address_clasification_id' => $object->address_clasification_id,
            'address_clasification' => $object->address_clasification
                ? $address_clasification_output->renderJson($object->address_clasification, "format", ["mode" => "raw_data"])
                : null,
            'klasifikasi_bangunan' => $object->klasifikasi_bangunan,
            'klasifikasi_tingkat_risiko' => $object->klasifikasi_tingkat_risiko,
            'kelas_bgn' => $object->kelas_bgn,
            'subfunction_building_id' => $object->subfunction_building_id,
            'subfunction_building' => $object->subfunction_building
                ? $subfunction_building_output->renderJson($object->subfunction_building, "format", ["mode" => "raw_data"])
                : null,
            'tipe_bangunan' => $object->tipe_bangunan,
            'kategori_pemilik' => $object->kategori_pemilik,
            'pemilik_bangunan' => $object->pemilik_bangunan,
            'jumlah_massa_bangunan' => $object->jumlah_massa_bangunan,
            'luas_basement' => $object->luas_basement,
            'jumlah_lantai_basement' => $object->jumlah_lantai_basement,
            'jumlah_unit' => $object->jumlah_unit,
            'kapasitas_penghuni' => $object->kapasitas_penghuni,
            'tingkat_permanensi' => $object->tingkat_permanensi,
            'material_utama' => $object->material_utama,
            'warna_bangunan' => $object->warna_bangunan,
            'jenis_permohonan' => $object->jenis_permohonan,
            'nomor_registrasi' => $object->nomor_registrasi,
            'status_nomor_slf' => $object->status_nomor_slf,
            'tipe_konsultasi' => $object->tipe_konsultasi,
            'keterangan_pengguna' => $object->keterangan_pengguna,
            'catatan_tambahan' => $object->catatan_tambahan,
            'function_building' => $function_building_output->renderJson($object->function_building, "format", [ "mode" => "raw_data"]) ?? [],
            'updated_by_user' => $user_output->renderJson($object->updated_by_user ?? [], "format", [ "mode" => "raw_data"]) ?? [],
            'created_by_user' => $user_output->renderJson($object->created_by_user ?? [], "format", [ "mode" => "raw_data"]) ?? [],
            'state' => $object->state,
            'slug' => encrypt($object->id),
            'deleted_at' => $object->deleted_at,
            'foto' => $object->foto ? $this->convertUrlFormatStorage(Storage::disk('public')->url($object->foto)) : null,
            'dokumen' => $object->dokumen ? $this->convertUrlFormatStorage(Storage::disk('public')->url($object->dokumen)) : null,
            'created_at' => $object->created_at,
            'updated_at' => $object->updated_at,
        ];

        return $data;
    }

    public function detail_format($object, $options = [])
    {
        return $this->format($object, $options) + [
            'building_imb' => (new BuildingImbOutput())->renderJson($object->building_imb, 'format', ['mode' => 'raw_many_data']),
            'building_pbg' => (new BuildingPbgOutput())->renderJson($object->building_pbg, 'format', ['mode' => 'raw_many_data']),
        ];
    }
}
