<?php

namespace App\Http\Requests\Admin;

class CreateBuildingRequest extends BuildingRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'building_imb' => ['nullable', 'array', 'list'],
            'building_imb.*' => ['required', 'array:nomor_rekomendasi_imb_terbaru,nomor_rekomendasi_lama_lainnya,tanggal,nama,lokasi_bangunan,luas,penggunaan_jumlah,retribusi'],
            'building_imb.*.nomor_rekomendasi_imb_terbaru' => ['required', 'string', 'max:255'],
            'building_imb.*.nomor_rekomendasi_lama_lainnya' => ['required', 'string', 'max:255'],
            'building_imb.*.tanggal' => ['required', 'string', 'max:255'],
            'building_imb.*.nama' => ['required', 'string', 'max:255'],
            'building_imb.*.lokasi_bangunan' => ['required', 'string', 'max:255'],
            'building_imb.*.luas' => ['required', 'string', 'max:255'],
            'building_imb.*.penggunaan_jumlah' => ['required', 'string', 'max:255'],
            'building_imb.*.retribusi' => ['required', 'string', 'max:255'],
            'building_pbg' => ['nullable', 'array', 'list'],
            'building_pbg.*' => ['required', 'array:nomor_rekomendasi_pbg,tanggal,nama_pemilik,nama_bangunan,alamat,fungsi'],
            'building_pbg.*.nomor_rekomendasi_pbg' => ['required', 'string', 'max:255'],
            'building_pbg.*.tanggal' => ['required', 'string', 'max:255'],
            'building_pbg.*.nama_pemilik' => ['required', 'string', 'max:255'],
            'building_pbg.*.nama_bangunan' => ['required', 'string', 'max:255'],
            'building_pbg.*.alamat' => ['required', 'string'],
            'building_pbg.*.fungsi' => ['required', 'string', 'max:255'],
        ]);
    }
}
