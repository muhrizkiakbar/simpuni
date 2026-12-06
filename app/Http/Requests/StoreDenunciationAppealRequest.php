<?php

namespace App\Http\Requests;

use App\Models\DenunciationAppeal;
use App\Models\DenunciationAppealDocument;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreDenunciationAppealRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors()->toArray(),
        ], 422, ['Cache-Control' => 'no-store']));
    }

    public function validationData(): array
    {
        return array_replace($this->request->all(), $this->allFiles());
    }

    public function rules(): array
    {
        return [
            'kode' => ['bail', 'required', 'string', 'regex:'.DenunciationAppeal::CODE_PATTERN],
            'keterangan' => ['required', 'string', 'max:2000'],
            'dokumen' => ['required', 'array', 'list', 'min:1', 'max:5'],
            'dokumen.*' => [
                'bail', 'required', 'file', 'max:5120',
                'mimetypes:'.implode(',', array_keys(DenunciationAppealDocument::MIME_EXTENSIONS)),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Masukkan kode sanggah dari lembar teguran.',
            'kode.regex' => 'Kode sanggah harus terdiri dari 10 karakter huruf/angka, atau 32 karakter heksadesimal untuk kode lama.',
            'keterangan.required' => 'Isi keterangan sanggah.',
            'keterangan.max' => 'Keterangan maksimal 2.000 karakter.',
            'dokumen.required' => 'Lampirkan minimal satu dokumen PDF atau gambar.',
            'dokumen.max' => 'Lampirkan maksimal lima dokumen PDF atau gambar.',
            'dokumen.*.mimetypes' => 'Dokumen harus berupa PDF atau gambar JPG, JPEG, PNG, GIF, BMP, atau WebP. SVG tidak diizinkan.',
            'dokumen.*.max' => 'Ukuran tiap dokumen maksimal 5 MiB.',
            'dokumen.*.uploaded' => 'Dokumen gagal diunggah. Periksa batas ukuran file.',
        ];
    }
}