<?php

namespace App\Http\Controllers;

use App\Outputs\Admin\AddressClasificationOutput;
use App\Outputs\Admin\BuildingClasificationOutput;
use App\Outputs\Admin\SubfunctionBuildingOutput;
use App\Repositories\AddressClasifications;
use App\Repositories\BuildingClasifications;
use App\Repositories\SubfunctionBuildings;
use Illuminate\Http\Request;

class DenunciationCatalogController extends Controller
{
    public function __construct(
        private AddressClasifications $addressClasificationsRepository,
        private BuildingClasifications $buildingClasificationsRepository,
        private SubfunctionBuildings $subfunctionBuildingsRepository,
    ) {}

    public function addressClasifications(Request $request)
    {
        $filters = $this->filters($request);
        $namaJalan = $request->query('nama_jalan');
        if (is_string($namaJalan)) {
            $filters['nama_jalan'] = $namaJalan;
        }

        $addressClasifications = $this->addressClasificationsRepository
            ->filter($filters)
            ->orderBy('id')
            ->cursorPaginate(10)
            ->withQueryString();

        return $this->render_json_array(AddressClasificationOutput::class, 'detail_format', $addressClasifications);
    }

    public function buildingClasifications(Request $request)
    {
        $buildingClasifications = $this->buildingClasificationsRepository
            ->filter($this->filters($request))
            ->orderBy('id')
            ->cursorPaginate(10)
            ->withQueryString();

        return $this->render_json_array(BuildingClasificationOutput::class, 'format', $buildingClasifications);
    }

    public function subfunctionBuildings(Request $request)
    {
        $subfunctionBuildings = $this->subfunctionBuildingsRepository
            ->filter($this->filters($request))
            ->orderBy('id')
            ->cursorPaginate(10)
            ->withQueryString();

        return $this->render_json_array(SubfunctionBuildingOutput::class, 'format', $subfunctionBuildings);
    }

    private function filters(Request $request): array
    {
        $filters = ['state' => 'active'];
        $query = $request->query('q');

        if (is_string($query)) {
            $filters['q'] = $query;
        }

        return $filters;
    }
}
