<?php

namespace App\Services;

use App\Models\SubfunctionBuilding;
use App\Repositories\SubfunctionBuildings;
use Illuminate\Http\Request;

class SubfunctionBuildingService extends ApplicationService
{
    protected $subfunctionBuildingRepository;

    public function __construct()
    {
        $this->subfunctionBuildingRepository = new SubfunctionBuildings;
    }

    public function subfunction_buildings(Request $request)
    {
        return $this->subfunctionBuildingRepository->filter($request->all());
    }

    public function show(string $id)
    {
        return SubfunctionBuilding::findOrFail($id);
    }

    public function create($request)
    {
        $subfunction_building = new SubfunctionBuilding;
        $subfunction_building->nama = $request['nama'];
        $subfunction_building->save();

        return $subfunction_building;
    }

    public function update(SubfunctionBuilding $subfunction_building, $request)
    {
        $subfunction_building->nama = $request['nama'];
        $subfunction_building->save();

        return $subfunction_building;
    }

    public function delete(SubfunctionBuilding $subfunction_building)
    {
        if ($subfunction_building->state === 'active') {
            $subfunction_building->state = 'archived';
            $subfunction_building->deleted_at = now();
        } else {
            $subfunction_building->state = 'active';
            $subfunction_building->deleted_at = null;
        }
        $subfunction_building->save();

        return $subfunction_building;
    }
}
