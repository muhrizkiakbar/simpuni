<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDenunciationAppealRequest;

use App\Services\DenunciationAppealService;
use Illuminate\Http\JsonResponse;

class DenunciationAppealController extends Controller
{

    public function store(StoreDenunciationAppealRequest $request, DenunciationAppealService $appeals): JsonResponse
    {
        $input = $request->validated();
        $appeals->submit($input['kode'], $input['keterangan'], $input['dokumen']);

        return response()->json([
            'message' => 'Sanggah berhasil dikirim.',
        ], 201, ['Cache-Control' => 'no-store']);
    }
}