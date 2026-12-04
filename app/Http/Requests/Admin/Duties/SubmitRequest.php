<?php

namespace App\Http\Requests\Admin\Duties;

use App\Services\DutyBuildingSubmissionService;
use Illuminate\Foundation\Http\FormRequest;

class SubmitRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'submit_longitude' => [ 'required', 'string', 'max:255'  ],
            'submit_latitude' => [ 'required', 'string', 'max:255'  ],
            'catatan' => [ 'nullable', 'string', 'max:255'  ],
            'nomor_izin_bangunan' => [ 'nullable', 'string', 'max:255'  ],
            'attachments' => 'nullable|array|max:4',
            'attachments.*' => 'nullable|file|mimetypes:image/jpeg,image/png,image/jpg|max:2048',
            'building_snapshot' => ['nullable', 'string'],
            'building' => ['nullable', 'array:keterangan_pengguna,klasifikasi_tingkat_risiko,kelas_bgn,status_imb,status_pbg,status_slf,status_dok'],
            'building.keterangan_pengguna' => ['sometimes', 'nullable', 'string'],
            'building.klasifikasi_tingkat_risiko' => ['sometimes', 'nullable', 'string', 'max:255'],
            'building.kelas_bgn' => ['sometimes', 'nullable', 'string', 'max:255'],
            'building.status_imb' => ['sometimes', 'nullable', 'boolean'],
            'building.status_pbg' => ['sometimes', 'nullable', 'boolean'],
            'building.status_slf' => ['sometimes', 'nullable', 'boolean'],
            'building.status_dok' => ['sometimes', 'nullable', 'boolean'],
        ];

        foreach (DutyBuildingSubmissionService::PERMIT_FIELDS as $relation => $fields) {
            $slugField = $relation === 'building_imb' ? 'slug_imb' : 'slug_pbg';
            $rules[$relation] = ['nullable', 'array:create,update,delete'];
            foreach (['create', 'update', 'delete'] as $operation) {
                $rules[$relation.'.'.$operation] = ['nullable', 'array', 'list'];
            }
            $rules[$relation.'.create.*'] = ['required', 'array:'.implode(',', $fields)];
            $rules[$relation.'.update.*'] = ['required', 'array:'.implode(',', [$slugField, ...$fields])];
            $rules[$relation.'.update.*.'.$slugField] = ['required', 'string'];
            $rules[$relation.'.delete.*'] = ['required', 'string'];

            foreach ($fields as $field) {
                $typeRules = $field === 'alamat' ? ['string'] : ['string', 'max:255'];
                $rules[$relation.'.create.*.'.$field] = ['required', ...$typeRules];
                $rules[$relation.'.update.*.'.$field] = ['sometimes', 'required', ...$typeRules];
            }
        }

        return $rules;
    }

    public static function hasBuildingChanges(array $data): bool
    {
        if (is_array($data['building'] ?? null) && $data['building'] !== []) {
            return true;
        }

        foreach (array_keys(DutyBuildingSubmissionService::PERMIT_FIELDS) as $relation) {
            foreach (['create', 'update', 'delete'] as $operation) {
                if (! empty($data[$relation][$operation])) {
                    return true;
                }
            }
        }

        return false;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $data = $validator->getData();
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (self::hasBuildingChanges($data) && empty($data['building_snapshot'])) {
                $validator->errors()->add('building_snapshot', 'Snapshot bangunan wajib dikirim untuk mengubah bangunan atau dokumen.');
            }

            foreach (DutyBuildingSubmissionService::PERMIT_FIELDS as $relation => $fields) {
                foreach ($data[$relation]['update'] ?? [] as $index => $row) {
                    if (array_intersect_key($row, array_flip($fields)) === []) {
                        $validator->errors()->add($relation.'.update.'.$index, 'Kirim minimal satu field dokumen yang akan diubah.');
                    }
                }
            }
        });
    }
}
