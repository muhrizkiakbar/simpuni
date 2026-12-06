<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Denunciation;
use App\Models\DenunciationAppeal;
use App\Models\DenunciationAppealDocument;
use App\Services\DenunciationAppealTicketImage;
use App\Services\DenunciationService;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DenunciationAppealController extends Controller
{
    public function show(Request $request, string $denunciation): JsonResponse
    {
        $report = $this->findReport($request, $denunciation);
        $appeals = $report->appeals()->with(['logDenunciation', 'documents'])
            ->orderByDesc('denunciation_appeals.id')->get();

        return response()->json(['data' => $appeals->map(
            fn (DenunciationAppeal $appeal) => $this->formatAppeal($appeal, $report, $denunciation)
        )], 200, ['Cache-Control' => 'no-store']);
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

        $file = DenunciationAppealDocument::whereHas('appeal.logDenunciation',
            fn ($log) => $log->where('denunciation_id', $report->id)
        )->findOrFail($id);
        $disk = Storage::disk('appeals');
        abort_unless($disk->fileExists($file->file_path), 404);
        $mimeType = $disk->mimeType($file->file_path);
        $extension = DenunciationAppealDocument::MIME_EXTENSIONS[$mimeType] ?? null;
        abort_if($extension === null, 404);

        $name = pathinfo($file->file_name, PATHINFO_FILENAME) ?: 'dokumen-sanggah';

        return $disk->download($file->file_path, $name.'.'.$extension, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function print(
        Request $request,
        string $denunciation,
        DenunciationAppealTicketImage $ticketImage,
    ): Response
    {
        $report = $this->findReport($request, $denunciation);
        $logs = $report->codedAppealLogs();
        $logSlug = $request->query('log');
        if ($logSlug !== null) {
            abort_unless(is_string($logSlug), 404);
            try {
                $logId = decrypt($logSlug);
            } catch (DecryptException $exception) {
                abort(404);
            }
            abort_unless(is_int($logId) && $logId > 0, 404);
            $logs->whereKey($logId);
        }
        $log = $logs->firstOrFail();
        $code = $log->appeal_code;
        abort_if($code === null, 404, 'Kode sanggah belum diterbitkan.');

        $submissionUrl = rtrim((string) config('app.frontend_url'), '/').'/sanggah#kode='.rawurlencode($code);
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
        $jpeg = $ticketImage->render($report, $code, $address, $submissionUrl, $log->new_state);

        return response()->make($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="karcis-sanggah-'.$report->id.'-'.$log->new_state.'-'.$log->id.'.jpg"',
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function findReport(Request $request, string $slug): Denunciation
    {
        return (new DenunciationService($request->user()))->findBySlug($slug, withDetails: false);
    }

    /** Nama route unduh dokumen; di-override per role di controller turunan. */
    protected function downloadRouteName(): string
    {
        return 'admin.denunciations.sanggah.download';
    }

    private function formatAppeal(DenunciationAppeal $appeal, Denunciation $report, string $reportSlug): array
    {
        $documents = $appeal->documents->map(function (DenunciationAppealDocument $document) use ($reportSlug) {
            $slug = encrypt($document->id);

            return [
                'slug' => $slug,
                'file_name' => $document->file_name,
                'size' => $document->size,
                'download_url' => route($this->downloadRouteName(), [$reportSlug, $slug], false),
            ];
        });

        return [
            'log_slug' => encrypt((int) $appeal->log_denunciation_id),
            'log_state' => $appeal->logDenunciation->new_state,
            'keterangan' => $appeal->keterangan,
            'state_at_submission' => $appeal->state_at_submission,
            'denunciation_state' => $report->state,
            'created_at' => $appeal->created_at,
            'dokumen' => $documents,
        ];
    }
}