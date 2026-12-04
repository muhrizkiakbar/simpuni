<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Requests\Admin\Duties\StartRequest;
use App\Http\Requests\Admin\Duties\SubmitRequest;
use App\Outputs\Admin\DutyOutput;
use App\Http\Controllers\Controller;
use App\Services\DutyService;
use Illuminate\Http\Request;
use App\Models\Duty;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Encryption\DecryptException;

class DutyController extends Controller
{
    protected $dutyService;

    public function __construct()
    {
        $this->dutyService = new DutyService(Auth::user());
    }

    //
    public function index(Request $request)
    {
        $request_input = $request->merge(
            [
                'user_petugas_id' => Auth::user()->id
            ]
        );
        $duties = $this->dutyService->duties($request_input, [
            'denunciation',
            'user_petugas',
            'user_admin',
        ])->cursorPaginate(10)->withQueryString();

        return $this->render_json_array(DutyOutput::class, "format", $duties);
    }

    public function show(string $id)
    {
        $duty = $this->dutyService->showForOfficer($this->decryptDutyId($id));

        return $this->render_json(DutyOutput::class, "detail_format", $duty);
    }

    public function start(StartRequest $request, string $id)
    {
        $duty = Duty::findOrFail($this->decryptDutyId($id));
        $duty = $this->dutyService->start($request, $duty);
        return $this->render_json(DutyOutput::class, "format", $duty);
    }

    public function submit(SubmitRequest $request, string $id)
    {
        $duty = Duty::findOrFail($this->decryptDutyId($id));
        $duty = $this->dutyService->submit($duty, $request);
        return $this->render_json(DutyOutput::class, "detail_format", $duty);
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
