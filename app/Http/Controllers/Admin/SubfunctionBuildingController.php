<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SubfunctionBuildingRequest;
use App\Models\SubfunctionBuilding;
use App\Outputs\Admin\SubfunctionBuildingOutput;
use App\Services\SubfunctionBuildingService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;

class SubfunctionBuildingController extends Controller
{
    public function __construct(
        protected SubfunctionBuildingService $subfunctionBuildingService
    ) {}

    public function index(Request $request)
    {
        $subfunction_buildings = $this->subfunctionBuildingService->subfunction_buildings($request)
            ->orderBy('id')->cursorPaginate(10)->withQueryString();

        return $this->render_json_array(SubfunctionBuildingOutput::class, 'format', $subfunction_buildings);
    }

    public function store(SubfunctionBuildingRequest $request)
    {
        $subfunction_building = $this->subfunctionBuildingService->create($request->validated());

        return $this->render_json(SubfunctionBuildingOutput::class, 'format', $subfunction_building);
    }

    public function show(string $id)
    {
        $subfunction_building = $this->resolveSubfunctionBuilding($id);

        return $this->render_json(SubfunctionBuildingOutput::class, 'format', $subfunction_building);
    }

    public function update(SubfunctionBuildingRequest $request, string $id)
    {
        $subfunction_building = $this->subfunctionBuildingService->update(
            $this->resolveSubfunctionBuilding($id),
            $request->validated(),
        );

        return $this->render_json(SubfunctionBuildingOutput::class, 'format', $subfunction_building);
    }

    public function destroy(string $id)
    {
        $subfunction_building = $this->subfunctionBuildingService->delete($this->resolveSubfunctionBuilding($id));

        return $this->render_json(SubfunctionBuildingOutput::class, 'format', $subfunction_building);
    }

    private function resolveSubfunctionBuilding(string $slug): SubfunctionBuilding
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }

        return $this->subfunctionBuildingService->show($id);
    }
}
