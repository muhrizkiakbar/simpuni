<?php

namespace App\Http\Requests\Admin;

use App\Models\Building;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class BuildingRequest extends FormRequest
{
    private ?Building $existingBuilding = null;

    private bool $existingBuildingResolved = false;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'nomor_dokumen_bangunan' => ['nullable','string'],
            'status_imb' => ['nullable', 'boolean'],
            'status_pbg' => ['nullable', 'boolean'],
            'status_slf' => ['nullable', 'boolean'],
            'status_dok' => ['nullable', 'boolean'],
            'alamat' => [ 'nullable','string' ],
            'sisi_bangunan' => ['nullable', 'string', 'max:255'],
            'ruas_jalan' => ['nullable', 'string', 'max:255'],
            'kecamatan_id' => [ 'nullable','string', 'max:15'  ],
            'kecamatan' => [ 'nullable','string', 'max:255'  ],
            'kelurahan_id' => [ 'nullable', 'string', 'max:15'  ],
            'kelurahan' => [ 'nullable', 'string', 'max:255'  ],
            'luas_bangunan' => [ 'nullable', 'integer' ],
            'banyak_lantai' => [ 'nullable', 'integer'  ],
            'ketinggian' => [ 'nullable', 'integer'  ],
            'longitude' => [ 'nullable', 'string', 'max:255'  ],
            'latitude' => [ 'nullable', 'string', 'max:255'  ],
            'nomor_bangunan' => [ 'nullable', 'string', 'max:255'  ],
            'rt' => [ 'nullable', 'string', 'max:255'  ],
            'rw' => [ 'nullable', 'string', 'max:255'  ],
            'function_building_id' => ['required', 'integer'],
            'address_clasification_id' => [
                'nullable',
                'integer',
                $this->activeReference('address_clasifications', 'address_clasification_id'),
            ],
            'subfunction_building_id' => [
                'nullable',
                'integer',
                $this->activeReference('subfunction_buildings', 'subfunction_building_id'),
            ],
            'klasifikasi_bangunan' => ['nullable', 'string', 'max:255'],
            'klasifikasi_tingkat_risiko' => ['nullable', 'string', 'max:255'],
            'kelas_bgn' => ['nullable', 'string', 'max:255'],
            'tipe_bangunan' => ['nullable', 'string', 'max:255'],
            'kategori_pemilik' => ['nullable', 'string', 'max:255'],
            'pemilik_bangunan' => ['nullable', 'string', 'max:255'],
            'jumlah_massa_bangunan' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'luas_basement' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'jumlah_lantai_basement' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'jumlah_unit' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'kapasitas_penghuni' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'tingkat_permanensi' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'material_utama' => ['nullable', 'string', 'max:255'],
            'warna_bangunan' => ['nullable', 'string', 'max:255'],
            'jenis_permohonan' => ['nullable', 'string', 'max:255'],
            'nomor_registrasi' => ['nullable', 'string', 'max:255'],
            'status_nomor_slf' => ['nullable', 'string', 'max:255'],
            'tipe_konsultasi' => ['nullable', 'string', 'max:255'],
            'keterangan_pengguna' => ['nullable', 'string'],
            'catatan_tambahan' => ['nullable', 'string'],
            'foto' => 'nullable|file|mimetypes:image/jpeg,image/png,image/jpg|max:2048',
            'dokumen' => 'nullable|file|mimetypes:application/pdf|max:2048',
            'state' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function activeReference(string $table, string $field)
    {
        $existingValue = $this->existingBuilding()?->getAttribute($field);

        return Rule::exists($table, 'id')->where(function ($query) use ($existingValue) {
            $query->where('state', 'active');

            if ($existingValue !== null) {
                $query->orWhere('id', $existingValue);
            }
        });
    }

    private function existingBuilding(): ?Building
    {
        if ($this->existingBuildingResolved) {
            return $this->existingBuilding;
        }

        $this->existingBuildingResolved = true;
        $slug = $this->route('id') ?? $this->route('building');

        if ($slug === null) {
            return null;
        }

        try {
            $id = decrypt($slug);
        } catch (DecryptException) {
            return null;
        }

        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            return null;
        }

        return $this->existingBuilding = Building::find((int) $id);
    }
}
