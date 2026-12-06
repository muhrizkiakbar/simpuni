<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Requests\Admin\Duties\StartRequest;
use App\Http\Requests\Admin\Duties\SubmitRequest;
use App\Outputs\Admin\DutyOutput;
use App\Http\Controllers\Controller;
use App\Services\DutyService;
use Illuminate\Http\Request;
use App\Models\Duty;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Encryption\DecryptException;

class DutyController extends Controller
{

    //
    public function index(Request $request)
    {
        $request_input = $request->merge(
            [
                'user_petugas_id' => $this->authUser()->id
            ]
        );
        $duties = $this->dutyService()->duties($request_input, [
            'denunciation',
            'user_petugas',
            'user_admin',
        ])->cursorPaginate(10)->withQueryString();

        return $this->render_json_array(DutyOutput::class, "format", $duties);
    }

    public function show(string $id)
    {
        $duty = $this->dutyService()->showForOfficer($this->decryptDutyId($id));

        return $this->render_json(DutyOutput::class, "detail_format", $duty);
    }

    public function start(StartRequest $request, string $id)
    {
        $duty = Duty::findOrFail($this->decryptDutyId($id));
        $duty = $this->dutyService()->start($request, $duty);
        return $this->render_json(DutyOutput::class, "format", $duty);
    }

    public function submit(SubmitRequest $request, string $id)
    {
        $duty = Duty::findOrFail($this->decryptDutyId($id));
        $duty = $this->dutyService()->submit($duty, $request);
        return $this->render_json(DutyOutput::class, "detail_format", $duty);
    }

    /**
     * Resolve the service from the *current* request.
     *
     * Laravel caches the controller instance on the Route object, so building
     * the service in the constructor pins whichever user happened to be
     * authenticated first — ownership checks then run against the wrong id.
     */
    private function dutyService(): DutyService
    {
        return new DutyService($this->authUser());
    }

    private function authUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    private function decryptDutyId(string $slug): int|string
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
