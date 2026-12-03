<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BuildingImbRequest extends FormRequest
{
    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'nomor_rekomendasi_imb_terbaru' => [...$presence, 'string', 'max:255'],
            'nomor_rekomendasi_lama_lainnya' => [...$presence, 'string', 'max:255'],
            'tanggal' => [...$presence, 'string', 'max:255'],
            'nama' => [...$presence, 'string', 'max:255'],
            'lokasi_bangunan' => [...$presence, 'string', 'max:255'],
            'luas' => [...$presence, 'string', 'max:255'],
            'penggunaan_jumlah' => [...$presence, 'string', 'max:255'],
            'retribusi' => [...$presence, 'string', 'max:255'],
            'id' => ['missing'],
            'building_id' => ['missing'],
            'slug_imb' => ['missing'],
            'created_at' => ['missing'],
            'updated_at' => ['missing'],
        ];
    }
}
