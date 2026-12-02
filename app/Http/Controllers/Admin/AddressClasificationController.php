<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddressClasificationRequest;
use App\Models\AddressClasification;
use App\Outputs\Admin\AddressClasificationOutput;
use App\Services\AddressClasificationService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;

class AddressClasificationController extends Controller
{
    public function __construct(
        protected AddressClasificationService $addressClasificationService
    ) {}

    public function index(Request $request)
    {
        $address_clasifications = $this->addressClasificationService->address_clasifications($request)
            ->orderBy('id')->cursorPaginate(10)->withQueryString();

        return $this->render_json_array(AddressClasificationOutput::class, 'format', $address_clasifications);
    }

    public function store(AddressClasificationRequest $request)
    {
        $address_clasification = $this->addressClasificationService->create($request->validated());

        return $this->render_json(AddressClasificationOutput::class, 'format', $address_clasification);
    }

    public function show(string $id)
    {
        $address_clasification = $this->resolveAddressClasification($id);

        return $this->render_json(AddressClasificationOutput::class, 'detail_format', $address_clasification);
    }

    public function update(AddressClasificationRequest $request, string $id)
    {
        $address_clasification = $this->addressClasificationService->update(
            $this->resolveAddressClasification($id),
            $request->validated(),
        );

        return $this->render_json(AddressClasificationOutput::class, 'format', $address_clasification);
    }

    public function destroy(string $id)
    {
        $address_clasification = $this->addressClasificationService->delete($this->resolveAddressClasification($id));

        return $this->render_json(AddressClasificationOutput::class, 'format', $address_clasification);
    }

    private function resolveAddressClasification(string $slug): AddressClasification
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }

        return $this->addressClasificationService->show($id);
    }
}
