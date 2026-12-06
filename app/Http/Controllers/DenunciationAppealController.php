<?php

namespace App\Http\Controllers;

use App\Http\Requests\DenunciationAppealHistoryRequest;
use App\Http\Requests\StoreDenunciationAppealRequest;

use App\Services\DenunciationAppealService;
use App\Services\DenunciationAppealUploadQuota;
use Illuminate\Http\JsonResponse;
use Throwable;

class DenunciationAppealController extends Controller
{

    public function store(
        StoreDenunciationAppealRequest $request,
        DenunciationAppealService $appeals,
        DenunciationAppealUploadQuota $quota,
    ): JsonResponse {
        $input = $request->validated();

        $reserved = $quota->reserve((string) $request->ip(), $quota->size($input['dokumen']));
        try {
            $appeals->submit($input['kode'], $input['keterangan'], $input['dokumen']);
        } catch (Throwable $exception) {
            // Pengiriman yang gagal (kode tidak dikenal, konflik, atau error
            // penyimpanan) tidak boleh menghabiskan kuota unggahan.
            $quota->release($reserved, $quota->size($input['dokumen']));
            throw $exception;
        }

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
