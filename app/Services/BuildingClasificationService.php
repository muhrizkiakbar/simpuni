<?php

namespace App\Services;

use App\Models\BuildingClasification;
use App\Repositories\BuildingClasifications;
use Illuminate\Http\Request;

class BuildingClasificationService extends ApplicationService
{
    protected $buildingClasificationRepository;

    public function __construct()
    {
        $this->buildingClasificationRepository = new BuildingClasifications;
    }

    public function building_clasifications(Request $request)
    {
        return $this->buildingClasificationRepository->filter($request->all());
    }

    public function show(string $id)
    {
        return BuildingClasification::findOrFail($id);
    }

    public function create($request)
    {
        $building_clasification = new BuildingClasification;
        $building_clasification->nama = $request['nama'];
        $building_clasification->save();

        return $building_clasification;
    }

    public function update(BuildingClasification $building_clasification, $request)
    {
        $building_clasification->nama = $request['nama'];
        $building_clasification->save();

        return $building_clasification;
    }

    public function delete(BuildingClasification $building_clasification)
    {
        if ($building_clasification->state === 'active') {
            $building_clasification->state = 'archived';
            $building_clasification->deleted_at = now();
        } else {
            $building_clasification->state = 'active';
            $building_clasification->deleted_at = null;
        }
        $building_clasification->save();

        return $building_clasification;
    }
}
