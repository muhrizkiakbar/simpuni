<?php

namespace App\Console\Commands;

use App\Models\DenunciationAppealDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Menghapus dokumen sanggah yang tidak lagi direferensikan database.
 *
 * File ditulis ke disk sebelum transaksi metadata commit. Jika proses PHP
 * berhenti di antara keduanya (timeout, OOM, deploy), file tetap ada tanpa
 * record dan tidak pernah dibersihkan. Command ini menutup kebocoran tersebut
 * agar spam/traffic gagal tidak menumpuk menjadi storage permanen.
 */
class PruneOrphanAppealDocuments extends Command
{
    protected $signature = 'sanggah:prune-orphan-documents
        {--hours=48 : Hanya hapus file yang lebih tua dari jumlah jam ini}
        {--dry-run : Tampilkan file yang akan dihapus tanpa menghapus}';

    protected $description = 'Hapus dokumen sanggah yatim yang tidak dirujuk database';

    public function handle(): int
    {
        $disk = Storage::disk('appeals');
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours)->getTimestamp();
        $dryRun = (bool) $this->option('dry-run');

        $deleted = 0;
        $failed = 0;

        foreach ($disk->allFiles() as $path) {
            try {
                if ($disk->lastModified($path) >= $cutoff) {
                    continue;
                }

                if (DenunciationAppealDocument::query()->where('file_path', $path)->exists()) {
                    continue;
                }

                if ($dryRun) {
                    $this->line("Akan dihapus: {$path}");
                    $deleted++;

                    continue;
                }

                $disk->delete($path) ? $deleted++ : $failed++;
            } catch (Throwable $exception) {
                $failed++;
                report($exception);
            }
        }

        $this->info(($dryRun ? 'Kandidat' : 'Terhapus').": {$deleted} file; gagal: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
