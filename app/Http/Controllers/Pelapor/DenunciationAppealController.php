<?php

namespace App\Http\Controllers\Pelapor;

use App\Http\Controllers\Admin\DenunciationAppealController as AdminDenunciationAppealController;

/**
 * Akses pelapor ke sanggah laporan miliknya. Perilaku list, unduh dokumen,
 * dan cetak karcis sama dengan admin; yang berbeda hanya nama route unduhan
 * agar URL menunjuk prefix /api/pelapor. Scope kepemilikan laporan tetap
 * ditegakkan oleh DenunciationService::findBySlug() (repo reportQuery()
 * memfilter user_pelapor_id untuk role pelapor), sehingga laporan milik
 * pelapor lain menghasilkan 404.
 */
class DenunciationAppealController extends AdminDenunciationAppealController
{
    protected function downloadRouteName(): string
    {
        return 'pelapor.denunciations.sanggah.download';
    }
}
