<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BuildingPbgRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'nomor_rekomendasi_pbg' => [...$presence, 'string', 'max:255'],
            'tanggal' => [...$presence, 'string', 'max:255'],
            'nama_pemilik' => [...$presence, 'string', 'max:255'],
            'nama_bangunan' => [...$presence, 'string', 'max:255'],
            'alamat' => [...$presence, 'string'],
            'fungsi' => [...$presence, 'string', 'max:255'],
            'id' => ['missing'],
            'building_id' => ['missing'],
            'slug_pbg' => ['missing'],
            'created_at' => ['missing'],
            'updated_at' => ['missing'],
        ];
    }
}
