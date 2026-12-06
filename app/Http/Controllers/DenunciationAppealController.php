<?php

namespace App\Http\Controllers;

use App\Http\Requests\DenunciationAppealHistoryRequest;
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

    /**
     * Read-only lookup by QR code. Uses POST so the code never appears in a
     * URL/path that access logs or proxies would record.
     */
    public function history(DenunciationAppealHistoryRequest $request, DenunciationAppealService $appeals): JsonResponse
    {
        return response()->json([
            'data' => $appeals->history($request->validated('kode')),
        ], 200, ['Cache-Control' => 'no-store']);
    }
}
