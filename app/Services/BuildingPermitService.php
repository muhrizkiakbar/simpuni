<?php

namespace App\Services;

use App\Models\Building;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BuildingPermitService extends ApplicationService
{
    public function create(string $slug, string $relation, array $attributes): Model
    {
        return DB::transaction(function () use ($slug, $relation, $attributes) {
            $building = $this->resolveBuilding($slug);

            return $building->{$relation}()->create($attributes);
        }, 3);
    }

    public function update(string $slug, string $relation, string $permitSlug, array $attributes): Model
    {
        return DB::transaction(function () use ($slug, $relation, $permitSlug, $attributes) {
            $permit = $this->resolvePermit($slug, $relation, $permitSlug);
            $permit->fill($attributes);
            $permit->save();

            return $permit;
        }, 3);
    }

    public function delete(string $slug, string $relation, string $permitSlug): Model
    {
        return DB::transaction(function () use ($slug, $relation, $permitSlug) {
            $permit = $this->resolvePermit($slug, $relation, $permitSlug);
            $permit->delete();

            return $permit;
        }, 3);
    }

    private function resolvePermit(string $slug, string $relation, string $permitSlug): Model
    {
        $building = $this->resolveBuilding($slug);

        return $building->{$relation}()->lockForUpdate()->findOrFail($this->decryptId($permitSlug));
    }

    private function resolveBuilding(string $slug): Building
    {
        $query = Building::query();
        $user = Auth::user();

        if ($user?->type_user === 'konsultan') {
            $query->where('created_by_user_id', $user->id);
        }

        return $query->lockForUpdate()->findOrFail($this->decryptId($slug));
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
