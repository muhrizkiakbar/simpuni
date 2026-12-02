<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BuildingClasificationRequest;
use App\Models\BuildingClasification;
use App\Outputs\Admin\BuildingClasificationOutput;
use App\Services\BuildingClasificationService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;

class BuildingClasificationController extends Controller
{
    public function __construct(
        protected BuildingClasificationService $buildingClasificationService
    ) {}

    public function index(Request $request)
    {
        $building_clasifications = $this->buildingClasificationService->building_clasifications($request)
            ->orderBy('id')->cursorPaginate(10)->withQueryString();

        return $this->render_json_array(BuildingClasificationOutput::class, 'format', $building_clasifications);
    }

    public function store(BuildingClasificationRequest $request)
    {
        $building_clasification = $this->buildingClasificationService->create($request->validated());

        return $this->render_json(BuildingClasificationOutput::class, 'format', $building_clasification);
    }

    public function show(string $id)
    {
        $building_clasification = $this->resolveBuildingClasification($id);

        return $this->render_json(BuildingClasificationOutput::class, 'format', $building_clasification);
    }

    public function update(BuildingClasificationRequest $request, string $id)
    {
        $building_clasification = $this->buildingClasificationService->update(
            $this->resolveBuildingClasification($id),
            $request->validated(),
        );

        return $this->render_json(BuildingClasificationOutput::class, 'format', $building_clasification);
    }

    public function destroy(string $id)
    {
        $building_clasification = $this->buildingClasificationService->delete($this->resolveBuildingClasification($id));

        return $this->render_json(BuildingClasificationOutput::class, 'format', $building_clasification);
    }

    private function resolveBuildingClasification(string $slug): BuildingClasification
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException $exception) {
            abort(404);
        }

        return $this->buildingClasificationService->show($id);
    }
}
