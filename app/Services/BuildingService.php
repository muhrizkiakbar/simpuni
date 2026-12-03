<?php

namespace App\Services;

use App\Jobs\SendNotificationAdminNewBuilding;
use App\Models\Building;
use App\Models\User;
use App\Repositories\Buildings;
use Illuminate\Http\Request;
use App\Services\ApplicationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use RuntimeException;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;

class BuildingService extends ApplicationService
{
    private const BUILDING_RELATIONS = [
        'function_building',
        'address_clasification',
        'subfunction_building',
        'updated_by_user',
        'created_by_user',
    ];

    private const PERSISTED_FIELDS = [
        'nomor_dokumen_bangunan',
        'status_imb',
        'status_pbg',
        'status_slf',
        'status_dok',
        'nomor_bangunan',
        'rw',
        'rt',
        'function_building_id',
        'address_clasification_id',
        'subfunction_building_id',
        'name',
        'alamat',
        'sisi_bangunan',
        'ruas_jalan',
        'kecamatan_id',
        'kecamatan',
        'kelurahan_id',
        'kelurahan',
        'luas_bangunan',
        'banyak_lantai',
        'ketinggian',
        'longitude',
        'latitude',
        'state',
        'klasifikasi_bangunan',
        'klasifikasi_tingkat_risiko',
        'kelas_bgn',
        'tipe_bangunan',
        'kategori_pemilik',
        'pemilik_bangunan',
        'jumlah_massa_bangunan',
        'luas_basement',
        'jumlah_lantai_basement',
        'jumlah_unit',
        'kapasitas_penghuni',
        'tingkat_permanensi',
        'material_utama',
        'warna_bangunan',
        'jenis_permohonan',
        'nomor_registrasi',
        'status_nomor_slf',
        'tipe_konsultasi',
        'keterangan_pengguna',
        'catatan_tambahan',
    ];

    protected $buildingRepository;
    protected $currentUser;

    public function __construct(User $user)
    {
        $this->currentUser = $user;
        $this->buildingRepository = new Buildings();
    }

    public function buildings(Request $request)
    {
        $buildings = $this->buildingRepository->filter(
            $request->all(),
            self::BUILDING_RELATIONS
        );
        return $buildings;
    }

    public function buildingsWithoutDocumentNumber()
    {
        return $this->buildingRepository->withoutDocumentNumber(self::BUILDING_RELATIONS);
    }

    public function show(string $id)
    {
        return Building::with(array_merge(self::BUILDING_RELATIONS, ['building_imb', 'building_pbg']))->find($id);
    }

    public function create($request)
    {
        $stored = [];

        try {
            $building = DB::transaction(function () use ($request, &$stored) {
                $building = new Building();
                $building->fill($this->validatedAttributes($request));
                $building->created_by_user_id = $this->currentUser->id;

                if ($this->currentUser->type_user == 'konsultan') {
                    $building->state = 'waiting';
                }

                foreach (['foto', 'dokumen'] as $field) {
                    if ($request->hasFile($field)) {
                        $path = $request->file($field)->store('buildings/'.$field, 'public');

                        if ($path === false) {
                            throw new RuntimeException('Gagal menyimpan lampiran bangunan.');
                        }

                        $stored[] = $path;
                        $building->setAttribute($field, $path);
                    }
                }

                $building->save();

                $validated = method_exists($request, 'validated') ? $request->validated() : [];

                foreach (['building_imb', 'building_pbg'] as $relation) {
                    $building->setRelation($relation, $building->{$relation}()->createMany($validated[$relation] ?? []));
                }

                return $building;
            });
        } catch (Throwable $exception) {
            if ($stored !== []) {
                Storage::disk('public')->delete($stored);
            }

            throw $exception;
        }

        if ($this->currentUser->type_user == 'konsultan') {
            SendNotificationAdminNewBuilding::dispatch($building->id)->afterCommit();
        }

        return $building;
    }

    public function update(Building $building, $request)
    {
        $building->fill($this->validatedAttributes($request));

        $building->updated_by_user_id = $this->currentUser->id;

        if ($this->currentUser->type_user == 'konsultan') {
            $building->state = 'waiting';
        }

        $building->save();


        if (!empty($request->foto) && $request->hasFile('foto')) {
            if (!is_null($building->foto)) {
                Storage::delete($building->foto);
            }

            $file = $request->file('foto');
            $filePath = $file->store('buildings/foto', 'public');

            $building->foto = $filePath;
            $building->save();
        }

        if (!empty($request->dokumen) && $request->hasFile('dokumen')) {
            if (!is_null($building->dokumen)) {
                Storage::delete($building->dokumen);
            }

            $file = $request->file('dokumen');
            $filePath = $file->store('buildings/dokumen', 'public');

            $building->dokumen = $filePath;
            $building->save();
        }


        if ($building->state == "active" && $building->created_by_user->type_user == 'konsultan') {
            $title = "Bangunan Telah Dikonfirmasi";
            $description = "Bangunan yang Anda tambahkan dengan fungsi bangunan ".$building->function_building->name." telah berhasil dikonfirmasi.";
            $this->send_notification($building, $building->created_by_user, $title, $description, "building_confirmation");
        }
        return $building;
    }

    private function validatedAttributes($request): array
    {
        $attributes = method_exists($request, 'validated')
            ? $request->validated()
            : $request->all();

        return array_intersect_key($attributes, array_flip(self::PERSISTED_FIELDS));
    }

    public function delete(Building $building)
    {
        if ($building->state == "active") {
            $building->state = "archived";
            $building->deleted_at = now();
        } else {
            $building->state = "active";
            $building->deleted_at = null;
        }
        $building->save();

        return $building;
    }

    public function count_building_permit(Request $request)
    {
        $results = Building::select(
            DB::raw('COUNT(*) AS total_rows'),
            DB::raw('COUNT(nomor_dokumen_bangunan) AS berizin'),
            DB::raw('COUNT(*) - COUNT(nomor_dokumen_bangunan) AS tidak_berizin')
        )
        ->first();

        return $results;
    }

    public function send_notification($data, $user, $title, $description, $topic)
    {
        $project_id = 'simpuni-banjarbaru';
        $fcm = $user->fcm_token;
        if ($fcm == null) {
            return;
        }

        $firebase = (new Factory())->withServiceAccount(storage_path('app/json/account_google.json'));

        $messaging = $firebase->createMessaging();

        $message = CloudMessage::new()
        ->toToken($fcm);

        $message = CloudMessage::fromArray([
            'token' => $fcm,
            'notification' => [
                "body" => $description,
                "title" => $title
            ], // optional
            'data' => [
                'user_id' => $user->id,
                'slug' => encrypt($data->id),
                'notification_type' => $topic
            ], // optional
        ]);

        try {
            $result = $messaging->send($message);
        } catch (\Throwable $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }
}
