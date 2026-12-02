<?php

namespace App\Services;

use App\Models\AddressClasification;
use App\Repositories\AddressClasifications;
use Illuminate\Http\Request;

class AddressClasificationService extends ApplicationService
{
    protected $addressClasificationRepository;

    public function __construct()
    {
        $this->addressClasificationRepository = new AddressClasifications;
    }

    public function address_clasifications(Request $request)
    {
        return $this->addressClasificationRepository->filter($request->all());
    }

    public function show(string $id)
    {
        return AddressClasification::findOrFail($id);
    }

    public function create($request)
    {
        $address_clasification = new AddressClasification;
        $address_clasification->kode_klasifikasi = $request['kode_klasifikasi'];
        $address_clasification->K1 = $request['K1'];
        $address_clasification->K2 = $request['K2'];
        $address_clasification->nama_jalan = $request['nama_jalan'];
        $address_clasification->warna = $request['warna'];
        $address_clasification->ruas_ref = $request['ruas_ref'];
        $address_clasification->save();

        return $address_clasification;
    }

    public function update(AddressClasification $address_clasification, $request)
    {
        $address_clasification->kode_klasifikasi = $request['kode_klasifikasi'];
        $address_clasification->K1 = $request['K1'];
        $address_clasification->K2 = $request['K2'];
        $address_clasification->nama_jalan = $request['nama_jalan'];
        $address_clasification->warna = $request['warna'];
        $address_clasification->ruas_ref = $request['ruas_ref'];
        $address_clasification->save();

        return $address_clasification;
    }

    public function delete(AddressClasification $address_clasification)
    {
        if ($address_clasification->state === 'active') {
            $address_clasification->state = 'archived';
            $address_clasification->deleted_at = now();
        } else {
            $address_clasification->state = 'active';
            $address_clasification->deleted_at = null;
        }
        $address_clasification->save();

        return $address_clasification;
    }
}
