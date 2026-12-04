<?php

namespace App\Repositories;

use App\Models\AddressClasification;

class AddressClasifications extends Repository
{
    protected $sortableColumns = ['kode_klasifikasi', 'K1', 'K2', 'nama_jalan', 'state'];

    public function __construct()
    {
        $this->model = AddressClasification::query();
    }

    protected function filterByQ($query, $value)
    {
        $query->where(function ($query) use ($value) {
            $query->where('kode_klasifikasi', 'like', '%'.$value.'%')
                ->orWhere('K1', 'like', '%'.$value.'%')
                ->orWhere('K2', 'like', '%'.$value.'%')
                ->orWhere('nama_jalan', 'like', '%'.$value.'%')
                ->orWhere('ruas_id', 'like', '%'.$value.'%')
                ->orWhere('ruas_nama', 'like', '%'.$value.'%')
                ->orWhere('ruas_area', 'like', '%'.$value.'%');
        });
    }

    protected function filterByNama_Jalan($query, $value)
    {
        if (is_string($value)) {
            $query->where('nama_jalan', 'like', '%'.$value.'%');
        }
    }

    protected function filterByState($query, $value)
    {
        $query->where('state', $value);
    }
}
