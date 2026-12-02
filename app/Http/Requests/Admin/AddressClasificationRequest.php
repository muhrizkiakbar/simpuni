<?php

namespace App\Http\Requests\Admin;

use App\Models\AddressClasification;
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
            'warna' => ['required', 'string', 'max:255'],
            'ruas_ref' => ['required', 'string', 'max:255'],
        ];
    }
}
