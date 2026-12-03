<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Outputs\Admin\BuildingOutput;
use App\Services\BuildingService;
use Illuminate\Http\Request;

class BuildingLookupController extends Controller
{
    public function withoutDocumentNumber(Request $request)
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $buildings = (new BuildingService($user))
            ->buildingsWithoutDocumentNumber()
            ->orderBy('id')
            ->cursorPaginate(10)
            ->withQueryString();

        return $this->render_json_array(BuildingOutput::class, 'format', $buildings);
    }
}
