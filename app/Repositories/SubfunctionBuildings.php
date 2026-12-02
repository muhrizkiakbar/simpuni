<?php

namespace App\Repositories;

use App\Models\SubfunctionBuilding;

class SubfunctionBuildings extends Repository
{
    public function __construct()
    {
        $this->model = SubfunctionBuilding::query();
    }

    protected function filterByQ($query, $value)
    {
        $query->where('nama', 'like', '%'.$value.'%');
    }

    protected function filterByState($query, $value)
    {
        $query->where('state', $value);
    }
}
