<?php

namespace App\Http\Controllers\Admin;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use App\Http\Controllers\Controller;
use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\DenunciationAppealDocument;
use App\Services\DenunciationAppealService;
use App\Services\DenunciationService;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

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

    public function print(Request $request, string $denunciation): Response
    {
        $report = $this->findReport($request, $denunciation);
        $code = $report->appeal_code;
        abort_if($code === null, 404, 'Kode sanggah belum diterbitkan.');

        $options = new QROptions();
        $options->outputBase64 = false;
        $submissionUrl = rtrim((string) config('app.url'), '/').'/sanggah#kode='.rawurlencode($code);
        $qrSvg = (new QRCode($options))->render($submissionUrl);

        $addressParts = array_filter([
            $report->nama_bangunan,
            $report->ruas_jalan,
            $report->nomor_bangunan ? 'No. '.$report->nomor_bangunan : null,
            $report->alamat,
            $report->kelurahan,
            $report->kecamatan,
        ], static fn ($value) => is_string($value) && trim($value) !== '');
        $address = $addressParts === []
            ? 'Alamat tidak dicantumkan'
            : Str::limit(implode(', ', $addressParts), 48, '…');

        return response()->make(view('admin.denunciations.appeal-ticket', [
            'report' => $report,
            'address' => $address,
            'codeParts' => str_split($code, 16),
            'qrDataUri' => 'data:image/svg+xml;base64,'.base64_encode($qrSvg),
        ])->render(), 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="karcis-sanggah-'.$report->id.'.svg"',
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'",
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