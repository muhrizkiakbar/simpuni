<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Denunciation;
use App\Models\Duty;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use JsonException;

class DutyBuildingSubmissionService
{
    public const BUILDING_FIELDS = [
        'keterangan_pengguna', 'klasifikasi_tingkat_risiko', 'kelas_bgn',
        'status_imb', 'status_pbg', 'status_slf', 'status_dok',
    ];

    public const PERMIT_FIELDS = [
        'building_imb' => [
            'nomor_rekomendasi_imb_terbaru', 'nomor_rekomendasi_lama_lainnya',
            'tanggal', 'nama', 'lokasi_bangunan', 'luas', 'penggunaan_jumlah', 'retribusi',
        ],
        'building_pbg' => [
            'nomor_rekomendasi_pbg', 'tanggal', 'nama_pemilik', 'nama_bangunan', 'alamat', 'fungsi',
        ],
    ];

    private const CONFLICT_MESSAGE = 'Data bangunan atau dokumen sudah berubah. Muat ulang detail tugas dan tinjau perubahan sebelum mengirim kembali.';

    // Call only inside the report -> duty -> building transaction lock order.
    public function lockBuilding(Denunciation $report): ?Building
    {
        $building = $report->building_id === null
            ? null
            : Building::whereKey($report->building_id)->lockForUpdate()->first();

        if ($building !== null) {
            foreach (array_keys(self::PERMIT_FIELDS) as $relation) {
                $building->setRelation($relation, $building->{$relation}()->orderBy('id')->lockForUpdate()->get());
            }
        }

        $report->setRelation('building', $building);

        return $building;
    }

    public function snapshot(Duty $duty): string
    {
        return Crypt::encryptString(json_encode($this->snapshotState($duty), JSON_THROW_ON_ERROR));
    }

    public function apply(Duty $duty, array $data, int $officerId): void
    {
        $building = $duty->denunciation->building;
        abort_if($building === null, 409, 'Tugas ini belum terhubung dengan data bangunan.');
        $this->assertSnapshot($duty, $data['building_snapshot']);

        // Resolve every target before applying any write, including overlap checks.
        $targets = [];
        foreach (self::PERMIT_FIELDS as $relation => $fields) {
            $seen = [];
            foreach (['update', 'delete'] as $operation) {
                foreach ($data[$relation][$operation] ?? [] as $index => $row) {
                    $slugField = $relation === 'building_imb' ? 'slug_imb' : 'slug_pbg';
                    $slug = $operation === 'delete' ? $row : $row[$slugField];
                    $record = $building->{$relation}()->lockForUpdate()->findOrFail($this->decryptId($slug));
                    $key = (string) $record->getKey();

                    if (isset($seen[$key])) {
                        throw ValidationException::withMessages([
                            $relation.'.'.$operation => 'Dokumen yang sama tidak boleh diulang atau sekaligus diubah dan dihapus.',
                        ]);
                    }

                    $seen[$key] = true;
                    $targets[$relation][$operation][$index] = $record;
                }
            }
        }

        $building->fill(array_intersect_key($data['building'] ?? [], array_flip(self::BUILDING_FIELDS)));
        $changed = $building->isDirty();

        foreach (self::PERMIT_FIELDS as $relation => $fields) {
            $allowed = array_flip($fields);
            foreach ($data[$relation]['create'] ?? [] as $row) {
                $building->{$relation}()->create(array_intersect_key($row, $allowed));
                $changed = true;
            }
            foreach ($data[$relation]['update'] ?? [] as $index => $row) {
                $record = $targets[$relation]['update'][$index];
                $record->fill(array_intersect_key($row, $allowed));
                if ($record->isDirty()) {
                    $record->save();
                    $changed = true;
                }
            }
            foreach ($targets[$relation]['delete'] ?? [] as $record) {
                $record->delete();
                $changed = true;
            }
        }

        if ($changed) {
            $building->updated_by_user_id = $officerId;
            $building->touch();
        }
    }

    private function assertSnapshot(Duty $duty, string $snapshot): void
    {
        try {
            $state = json_decode(Crypt::decryptString($snapshot), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            abort(409, self::CONFLICT_MESSAGE);
        }

        abort_unless(is_array($state) && $state === $this->snapshotState($duty), 409, self::CONFLICT_MESSAGE);
    }

    private function snapshotState(Duty $duty): array
    {
        $report = $duty->denunciation;
        $building = $report?->building;
        $state = ['building' => $building === null ? null : $this->rawAttributes($building)];

        foreach (array_keys(self::PERMIT_FIELDS) as $relation) {
            $state[$relation] = $building === null
                ? []
                : $building->getRelation($relation)->map(fn (Model $record) => $this->rawAttributes($record))->values()->all();
        }

        return [
            'version' => 1,
            'duty_id' => (string) $duty->id,
            'officer_id' => (string) $duty->user_petugas_id,
            'report_id' => (string) $duty->denunciation_id,
            'building_id' => $building === null ? null : (string) $building->id,
            'fingerprint' => hash('sha256', json_encode($state, JSON_THROW_ON_ERROR)),
        ];
    }

    private function rawAttributes(Model $model): array
    {
        $attributes = $model->getRawOriginal();
        ksort($attributes);

        return $attributes;
    }

    private function decryptId(string $slug): int|string
    {
        try {
            $id = decrypt($slug);
        } catch (DecryptException) {
            abort(404);
        }

        abort_unless(is_int($id) || (is_string($id) && ctype_digit($id)), 404);

        return $id;
    }
}
