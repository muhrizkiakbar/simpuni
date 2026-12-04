<?php

namespace App\Http\Requests\Admin\Denunciations;

use App\Models\Denunciation;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InputRequest extends FormRequest
{
    private ?Denunciation $existingReport = null;

    public function isCancellation(): bool
    {
        return $this->isMethod('post') && $this->route('id') !== null
            && $this->input('state') === 'cancel'
            && in_array($this->user()->type_user, ['pelapor', 'petugas'], true);
    }

    public function rules(): array
    {
        $report = $this->report();
        if ($this->isCancellation()) {
            return ['state' => ['required', Rule::in(['cancel'])]];
        }

        $rules = [
            'type_denunciation_id' => ['required', 'integer', $this->reference('type_denunciations', 'type_denunciation_id')],
            'function_building_id' => ['required', 'integer', $this->reference('function_buildings', 'function_building_id')],
            'address_clasification_id' => ['nullable', 'integer', $this->reference('address_clasifications', 'address_clasification_id')],
            'building_id' => ['required', 'integer', $this->reference('buildings', 'building_id')],
            'nama_bangunan' => ['required', 'string', 'max:255'],
            'building_clasification_id' => ['nullable', 'integer', $this->reference('building_clasifications', 'building_clasification_id')],
            'subfunction_building_id' => ['nullable', 'integer', $this->reference('subfunction_buildings', 'subfunction_building_id')],
            'description' => ['nullable', 'string'],
            'alamat' => ['required', 'string'],
            'kecamatan_id' => ['required', 'string', 'max:15'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'kelurahan_id' => ['required', 'string', 'max:15'],
            'kelurahan' => ['required', 'string', 'max:255'],
            'rt' => ['nullable', 'string', 'max:255'],
            'rw' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'jumlah_lantai' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'luas_bangunan' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'tinggi_bangunan' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'luas_basement' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'attachments' => ['nullable', 'array', 'max:4'],
            'attachments.*' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/jpg', 'max:2048'],
            'delete_attachment_ids' => $report ? ['nullable', 'array', 'max:4'] : ['prohibited'],
        ];
        foreach ([
            'ruas_jalan', 'sisi_bangunan', 'nomor_bangunan', 'tipe_bangunan',
            'kategori_pemilik', 'pemilik_bangunan', 'tingkat_permanensi', 'material_utama',
            'warna_bangunan', 'jenis_permohonan', 'nomor_registrasi', 'nomor_dokumen_izin',
            'status_nomor_slf', 'tipe_konsultasi',
        ] as $field) {
            $rules[$field] = ['nullable', 'string', 'max:255'];
        }
        foreach (['jumlah_massa_bangunan', 'jumlah_lantai_basement', 'jumlah_unit', 'kapasitas_penghuni'] as $field) {
            $rules[$field] = ['nullable', 'integer', 'min:0', 'max:4294967295'];
        }
        if ($report) {
            $rules['delete_attachment_ids.*'] = [
                'required', 'integer', 'distinct', Rule::exists('attachments', 'id')
                    ->where('attachable_type', Denunciation::class)->where('attachable_id', $report->id),
            ];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty() || $this->isCancellation()) {
                return;
            }
            $report = $this->report();
            $remaining = $report ? $report->attachments()->count() : 0;
            if ($report) {
                $remaining -= $report->attachments()->whereIn('id', $this->input('delete_attachment_ids') ?? [])->count();
            }
            if ($remaining + count($this->file('attachments') ?? []) > 4) {
                $validator->errors()->add('attachments', 'Maksimal 4 foto tersimpan per laporan.');
            }
        });
    }

    private function reference(string $table, string $field)
    {
        $existing = $this->report()?->getAttribute($field);

        return Rule::exists($table, 'id')->where(function ($query) use ($existing) {
            $query->where('state', 'active');
            if ($existing !== null) {
                $query->orWhere('id', $existing);
            }
        });
    }

    public function report(): ?Denunciation
    {
        if ($this->existingReport !== null) {
            return $this->existingReport;
        }
        $slug = $this->route('id') ?? $this->route('denunciation');
        if ($slug === null) {
            return null;
        }
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }
        if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
            abort(404);
        }
        $query = Denunciation::query();
        if ($this->user()->type_user === 'pelapor') {
            $query->where('user_pelapor_id', $this->user()->id);
        }

        return $this->existingReport = $query->findOrFail($id);
    }
}
