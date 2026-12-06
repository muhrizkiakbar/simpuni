<?php

namespace App\Http\Requests;

use App\Models\DenunciationAppeal;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DenunciationAppealHistoryRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors()->toArray(),
        ], 422, ['Cache-Control' => 'no-store']));
    }

    public function rules(): array
    {
        return [
            'kode' => ['bail', 'required', 'string', 'regex:'.DenunciationAppeal::CODE_PATTERN],
        ];
    }

    public function messages(): array
    {
        return [
            'kode.required' => 'Masukkan kode sanggah dari lembar teguran.',
            'kode.regex' => 'Kode sanggah harus terdiri dari 10 karakter huruf/angka, atau 32 karakter heksadesimal untuk kode lama.',
        ];
    }
}
