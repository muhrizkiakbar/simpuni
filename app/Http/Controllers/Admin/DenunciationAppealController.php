<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\DenunciationAppealDocument;
use App\Services\DenunciationAppealService;
use App\Services\DenunciationService;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DenunciationAppealController extends Controller
{
    public function show(Request $request, string $denunciation): JsonResponse
    {
        $report = $this->findReport($request, $denunciation);
        $appeal = $report->appeal()->firstOrFail()->setRelation('denunciation', $report);

        return $this->detailResponse($appeal, $denunciation);
    }

    public function review(Request $request, string $denunciation, DenunciationAppealService $appeals): JsonResponse
    {
        $input = $request->validate([
            'status' => ['required', 'string', Rule::in(DenunciationAppeal::DECISIONS)],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ]);
        $report = $this->findReport($request, $denunciation);
        $appeal = $appeals->review($report, $request->user(), $input['status'], $input['catatan_admin'] ?? null);

        return $this->detailResponse($appeal, $denunciation);
    }

    public function download(Request $request, string $denunciation, string $document): StreamedResponse
    {
        $report = $this->findReport($request, $denunciation);
        try {
            $id = decrypt($document);
        } catch (DecryptException) {
            abort(404);
        }
        abort_unless(is_int($id) && $id > 0, 404);

        $file = $report->appeal()->firstOrFail()->documents()->findOrFail($id);
        $disk = Storage::disk('appeals');
        abort_unless($disk->fileExists($file->file_path), 404);

        $name = pathinfo($file->file_name, PATHINFO_FILENAME) ?: 'dokumen-sanggah';

        return $disk->download($file->file_path, $name.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function print(Request $request, string $denunciation): JsonResponse
    {
        $report = $this->findReport($request, $denunciation);
        $code = $report->appeal_code;
        abort_if($code === null, 404, 'Kode sanggah belum diterbitkan.');

        return response()->json(['data' => [
            'code' => $code,
            'submission_endpoint' => route('public.sanggah.store', [], false),
        ]], 200, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function findReport(Request $request, string $slug): Denunciation
    {
        return (new DenunciationService($request->user()))->findBySlug($slug, withDetails: false);
    }

    private function detailResponse(DenunciationAppeal $appeal, string $reportSlug): JsonResponse
    {
        $documents = $appeal->documents()->get()->map(function (DenunciationAppealDocument $document) use ($reportSlug) {
            $slug = encrypt($document->id);

            return [
                'slug' => $slug,
                'file_name' => $document->file_name,
                'size' => $document->size,
                'download_url' => route('admin.denunciations.sanggah.download', [$reportSlug, $slug], false),
            ];
        });

        return response()->json(['data' => [
            'status' => $appeal->status,
            'keterangan' => $appeal->keterangan,
            'state_at_submission' => $appeal->state_at_submission,
            'denunciation_state' => $appeal->denunciation->state,
            'catatan_admin' => $appeal->catatan_admin,
            'reviewed_by_user_id' => $appeal->reviewed_by_user_id,
            'reviewed_at' => $appeal->reviewed_at,
            'created_at' => $appeal->created_at,
            'dokumen' => $documents,
        ]], 200, ['Cache-Control' => 'no-store']);
    }
}