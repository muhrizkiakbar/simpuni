<?php

namespace App\Services;

use App\Models\Building;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

class BuildingPermitService extends ApplicationService
{
    public function create(string $slug, string $relation, array $attributes): Model
    {
        $building = $this->resolveBuilding($slug);

        return $building->{$relation}()->create($attributes);
    }

    public function update(string $slug, string $relation, string $permitSlug, array $attributes): Model
    {
        $permit = $this->resolvePermit($slug, $relation, $permitSlug);
        $permit->fill($attributes);
        $permit->save();

        return $permit;
    }

    public function delete(string $slug, string $relation, string $permitSlug): Model
    {
        $permit = $this->resolvePermit($slug, $relation, $permitSlug);
        $permit->delete();

        return $permit;
    }

    private function resolvePermit(string $slug, string $relation, string $permitSlug): Model
    {
        $building = $this->resolveBuilding($slug);

        return $building->{$relation}()->findOrFail($this->decryptId($permitSlug));
    }

    private function resolveBuilding(string $slug): Building
    {
        return Building::findOrFail($this->decryptId($slug));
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
