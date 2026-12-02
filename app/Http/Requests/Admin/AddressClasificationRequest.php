<?php

namespace App\Http\Requests\Admin;

use App\Models\AddressClasification;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressClasificationRequest extends FormRequest
{
    public function rules(): array
    {
        $unique_code = Rule::unique('address_clasifications', 'kode_klasifikasi');
        $slug = $this->route('address_clasification');
        if ($slug !== null) {
            try {
                $id = decrypt($slug);
            } catch (DecryptException $exception) {
                abort(404);
            }
            $unique_code->ignore(AddressClasification::findOrFail($id));
        }

        return [
            'kode_klasifikasi' => ['required', 'string', 'max:255', $unique_code],
            'K1' => ['required', 'string', 'max:255'],
            'K2' => ['required', 'string', 'max:255'],
            'nama_jalan' => ['required', 'string', 'max:255'],
            'ruas_no' => ['required', 'integer', 'between:1,2147483647'],
            'ruas_id' => ['required', 'string', 'max:255'],
            'ruas_nama' => ['required', 'string', 'max:255'],
            'ruas_area' => ['required', 'string', 'max:255'],
            'ruas_geometri' => ['required', 'array:type,coordinates'],
            'ruas_geometri.type' => ['required', 'string', Rule::in(['LineString'])],
            'ruas_geometri.coordinates' => ['required', 'array', 'list', 'min:2'],
            'ruas_geometri.coordinates.*' => [
                'bail', 'required', 'array', 'list', 'size:2',
                function (string $attribute, array $point, Closure $fail): void {
                    [$longitude, $latitude] = $point;

                    if ((! is_int($longitude) && ! is_float($longitude)) || ! is_finite($longitude) || abs($longitude) > 180) {
                        $fail('Longitude harus berupa angka antara -180 dan 180.');
                    }

                    if ((! is_int($latitude) && ! is_float($latitude)) || ! is_finite($latitude) || abs($latitude) > 90) {
                        $fail('Latitude harus berupa angka antara -90 dan 90.');
                    }
                },
            ],
            'warna' => ['required', 'string', 'regex:/\A#[0-9A-Fa-f]{6}\z/'],
        ];
    }
}
