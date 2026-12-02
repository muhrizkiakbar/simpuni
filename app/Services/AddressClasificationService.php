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

    public function create(array $attributes): AddressClasification
    {
        return AddressClasification::create($attributes);
    }

    public function update(AddressClasification $address_clasification, array $attributes): AddressClasification
    {
        $address_clasification->update($attributes);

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
