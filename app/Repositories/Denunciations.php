<?php

namespace App\Repositories;

use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use Carbon\Carbon;

class Denunciations extends Repository
{
    protected $sortableColumns = ['alamat', 'kecamatan', 'kelurahan', 'state'];

    public function __construct()
    {
        $this->model = Denunciation::query();
    }

    public function filter(array $params, array $withRelationships = [], array $loadRelationships = [])
    {
        // Keep sorting inputs intact so malformed arrays reach the shared validator.
        $filters = array_merge(
            array_filter($params, 'is_scalar'),
            array_intersect_key($params, ['sort_by' => true, 'sort_direction' => true]),
        );

        return parent::filter($filters, $withRelationships, $loadRelationships);
    }

    protected function filterByAlamat($query, $value)
    {
        $query->where('alamat', 'like', '%'.$value.'%');
    }

    protected function filterByQ($query, $value)
    {
        $pattern = '%'.$value.'%';

        $query->where(function ($query) use ($pattern) {
            $query->whereAny([
                'alamat', 'kecamatan', 'kelurahan', 'ruas_jalan', 'nomor_bangunan',
                'nama_bangunan', 'pemilik_bangunan', 'nomor_registrasi',
                'nomor_dokumen_izin', 'jenis_permohonan', 'status_nomor_slf',
            ], 'like', $pattern)
                ->orWhereHas('type_denunciation', fn ($query) => $query->where('name', 'like', $pattern))
                ->orWhereHas('function_building', fn ($query) => $query->where('name', 'like', $pattern))
                ->orWhereHas('address_clasification', fn ($query) => $query->whereAny(['kode_klasifikasi', 'nama_jalan'], 'like', $pattern))
                ->orWhereHas('building_clasification', fn ($query) => $query->where('nama', 'like', $pattern))
                ->orWhereHas('subfunction_building', fn ($query) => $query->where('nama', 'like', $pattern));
        });
    }

    protected function filterByType_Denunciation_Id($query, $value)
    {
        $query->where('type_denunciation_id', $value);
    }

    protected function filterByFunction_Building_Id($query, $value)
    {
        $query->where('function_building_id', $value);
    }

    protected function filterByAddress_Clasification_Id($query, $value)
    {
        $query->where('address_clasification_id', $value);
    }

    protected function filterByBuilding_Id($query, $value)
    {
        $query->where('building_id', $value);
    }

    protected function filterByBuilding_Clasification_Id($query, $value)
    {
        $query->where('building_clasification_id', $value);
    }

    protected function filterBySubfunction_Building_Id($query, $value)
    {
        $query->where('subfunction_building_id', $value);
    }

    protected function filterByRuas_Jalan($query, $value)
    {
        $query->where('ruas_jalan', 'like', '%'.$value.'%');
    }

    protected function filterByNomor_Bangunan($query, $value)
    {
        $query->where('nomor_bangunan', 'like', '%'.$value.'%');
    }

    protected function filterByNama_Bangunan($query, $value)
    {
        $query->where('nama_bangunan', 'like', '%'.$value.'%');
    }

    protected function filterByPemilik_Bangunan($query, $value)
    {
        $query->where('pemilik_bangunan', 'like', '%'.$value.'%');
    }

    protected function filterByNomor_Registrasi($query, $value)
    {
        $query->where('nomor_registrasi', 'like', '%'.$value.'%');
    }

    protected function filterByNomor_Dokumen_Izin($query, $value)
    {
        $query->where('nomor_dokumen_izin', 'like', '%'.$value.'%');
    }

    protected function filterByJenis_Permohonan($query, $value)
    {
        $query->where('jenis_permohonan', 'like', '%'.$value.'%');
    }

    protected function filterByStatus_Nomor_Slf($query, $value)
    {
        $query->where('status_nomor_slf', 'like', '%'.$value.'%');
    }

    protected function filterByUser_Pelapor_Id($query, $value)
    {
        $query->where('user_pelapor_id', $value);
    }

    protected function filterByKecamatan_Id($query, $value)
    {
        $query->where('kecamatan_id', $value);
    }

    protected function filterByKelurahan_Id($query, $value)
    {
        $query->where('kelurahan_id', $value);
    }

    protected function filterByTanggal_Pengaduan($query, $value)
    {
        $query->whereDate('tanggal_pengaduan', $value);
    }

    protected function filterByState($query, $value)
    {
        $query->where('state', $value);
    }

    protected function filterBySanggah_Status($query, $value)
    {
        if (in_array($value, [DenunciationAppeal::PENDING, DenunciationAppeal::COMPLETED], true)) {
            $query->has('appeals')->where('state', $value === DenunciationAppeal::COMPLETED ? '=' : '!=', 'done');
        }
    }

    protected function filterByBulan_Tahun($query, $value)
    {
        $start = Carbon::createFromFormat('d-m-Y', $value)->startOfMonth();

        $query->where('created_at', '>=', $start)
            ->where('created_at', '<', $start->copy()->addMonth());
    }

    protected function filterByRequire_Action($query, $value)
    {
        if ($value) {
            $query->where('updated_at', '<', Carbon::now()->subDays(14))->whereNotIn('state', ['done', 'reject', 'teguran_lisan']);
            //$query->where('updated_at', '<', Carbon::now())->whereNotIn('state', ['done', 'reject']);
        }
    }
}
