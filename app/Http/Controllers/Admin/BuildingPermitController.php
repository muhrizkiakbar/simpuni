<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BuildingImbRequest;
use App\Http\Requests\Admin\BuildingPbgRequest;
use App\Outputs\Admin\BuildingImbOutput;
use App\Outputs\Admin\BuildingPbgOutput;
use App\Services\BuildingPermitService;

class BuildingPermitController extends Controller
{
    public function __construct(
        protected BuildingPermitService $buildingPermitService
    ) {}

    public function storeImb(BuildingImbRequest $request, string $slug)
    {
        $permit = $this->buildingPermitService->create($slug, 'building_imb', $request->validated());

        return $this->render_json(BuildingImbOutput::class, 'format', $permit);
    }

    public function updateImb(BuildingImbRequest $request, string $slug, string $slug_imb)
    {
        $permit = $this->buildingPermitService->update($slug, 'building_imb', $slug_imb, $request->validated());

        return $this->render_json(BuildingImbOutput::class, 'format', $permit);
    }

    public function destroyImb(string $slug, string $slug_imb)
    {
        $permit = $this->buildingPermitService->delete($slug, 'building_imb', $slug_imb);

        return $this->render_json(BuildingImbOutput::class, 'format', $permit);
    }

    public function storePbg(BuildingPbgRequest $request, string $slug)
    {
        $permit = $this->buildingPermitService->create($slug, 'building_pbg', $request->validated());

        return $this->render_json(BuildingPbgOutput::class, 'format', $permit);
    }

    public function updatePbg(BuildingPbgRequest $request, string $slug, string $slug_pbg)
    {
        $permit = $this->buildingPermitService->update($slug, 'building_pbg', $slug_pbg, $request->validated());

        return $this->render_json(BuildingPbgOutput::class, 'format', $permit);
    }

    public function destroyPbg(string $slug, string $slug_pbg)
    {
        $permit = $this->buildingPermitService->delete($slug, 'building_pbg', $slug_pbg);

        return $this->render_json(BuildingPbgOutput::class, 'format', $permit);
    }
}
