<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use App\Http\Controllers\Auth\AuthorizationController;
use App\Http\Controllers\DenunciationAppealController;
use App\Http\Controllers\CatalogLookupController;
use App\Http\Controllers\BuildingLookupController;
// Admin
use App\Http\Controllers\Admin\AddressClasificationController as AdminAddressClasificationController;
use App\Http\Controllers\Admin\BuildingClasificationController as AdminBuildingClasificationController;
use App\Http\Controllers\Admin\SubfunctionBuildingController as AdminSubfunctionBuildingController;
use App\Http\Controllers\Admin\FunctionBuildingController as AdminFunctionBuildingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\TypeDenunciationController as AdminTypeDenunciationController;
use App\Http\Controllers\Admin\BuildingController as AdminBuildingController;
use App\Http\Controllers\Admin\BuildingPermitController as AdminBuildingPermitController;
use App\Http\Controllers\Admin\DenunciationAppealController as AdminDenunciationAppealController;
use App\Http\Controllers\Admin\DenunciationController as AdminDenunciationController;
use App\Http\Controllers\Admin\ArchiveFileController as AdminArchiveFileController;
use App\Http\Controllers\Admin\DutyController as AdminDutyController;
// Pelapor
use App\Http\Controllers\Pelapor\DenunciationAppealController as PelaporDenunciationAppealController;
use App\Http\Controllers\Pelapor\DenunciationController as PelaporDenunciationController;
use App\Http\Controllers\Pelapor\FunctionBuildingController as PelaporFunctionBuildingController;
use App\Http\Controllers\Pelapor\TypeDenunciationController as PelaporTypeDenunciationController;
// Petugas
use App\Http\Controllers\Petugas\BuildingController as PetugasBuildingController;
use App\Http\Controllers\Petugas\FunctionBuildingController as PetugasFunctionBuildingController;
use App\Http\Controllers\Petugas\DutyController as PetugasDutyController;
use App\Http\Controllers\Petugas\DenunciationController as PetugasDenunciationController;
use App\Http\Controllers\Petugas\DenunciationAppealController as PetugasDenunciationAppealController;
use App\Http\Controllers\Petugas\TypeDenunciationController as PetugasTypeDenunciationController;
use App\Http\Controllers\Petugas\ArchiveFileController as ArchiveFileController;

Route::post('public/sanggah', [DenunciationAppealController::class, 'store'])
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->middleware('throttle:sanggah')
    ->name('public.sanggah.store');

Route::post('public/sanggah/riwayat', [DenunciationAppealController::class, 'history'])
    ->withoutMiddleware(EnsureFrontendRequestsAreStateful::class)
    ->middleware('throttle:sanggah-history')
    ->name('public.sanggah.history');

Route::middleware([
    EnsureFrontendRequestsAreStateful::class,
    'throttle:api',
])->group(function () {
    Route::post('login', [AuthorizationController::class, 'login'])->middleware('throttle:login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthorizationController::class, 'logout'])->middleware('auth:sanctum');
        Route::get('me', [AuthorizationController::class, 'me'])->middleware('auth:sanctum');
        Route::post('change_profile', [AuthorizationController::class, 'change_profile'])->middleware('auth:sanctum');
        Route::get('address_clasifications', [CatalogLookupController::class, 'addressClasifications']);
        Route::get('building_clasifications', [CatalogLookupController::class, 'buildingClasifications']);
        Route::get('subfunction_buildings', [CatalogLookupController::class, 'subfunctionBuildings']);
        Route::get('buildings/without_document', [BuildingLookupController::class, 'withoutDocumentNumber']);

        Route::get('/storage', function (Request $request) {
            $encodedPath = $request->query('path');
            $extension = $request->query('extension');
            abort_unless(is_string($encodedPath) && $encodedPath !== '' && ! str_contains($encodedPath, "\0"), 404);
            abort_unless(is_string($extension) && ctype_alnum($extension), 404);

            $root = realpath(Storage::disk('public')->path(''));
            abort_if($root === false, 404);
            $path = realpath($root.'/'.str_replace('-', '/', $encodedPath).'.'.$extension);
            abort_unless($path !== false && str_starts_with($path, $root.DIRECTORY_SEPARATOR) && is_file($path) && is_readable($path), 404);

            return response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
        });


        // Admin
        Route::middleware('admin')->group(function () {
            Route::prefix('/admin')->group(function () {
                Route::resource('function_buildings', AdminFunctionBuildingController::class)->only([
                    'index', 'store', 'update', 'destroy', 'show'
                ])->names([
                    'index' => 'admin.function_buildings.index', 'store' => 'admin.function_buildings.store',
                    'update' => 'admin.function_buildings.update', 'destroy' => 'admin.function_buildings.destroy',
                    'show' => 'admin.function_buildings.show',
                ]);

                Route::resource('address_clasifications', AdminAddressClasificationController::class)
                    ->parameters(['address_clasifications' => 'address_clasification'])
                    ->only(['index', 'store', 'update', 'destroy', 'show']);

                Route::resource('building_clasifications', AdminBuildingClasificationController::class)
                    ->parameters(['building_clasifications' => 'building_clasification'])
                    ->only(['index', 'store', 'update', 'destroy', 'show']);

                Route::resource('subfunction_buildings', AdminSubfunctionBuildingController::class)
                    ->parameters(['subfunction_buildings' => 'subfunction_building'])
                    ->only(['index', 'store', 'update', 'destroy', 'show']);

                Route::resource('type_denunciations', AdminTypeDenunciationController::class)->only([
                    'index', 'store', 'update', 'destroy', 'show'
                ])->names([
                    'index' => 'admin.type_denunciations.index', 'store' => 'admin.type_denunciations.store',
                    'update' => 'admin.type_denunciations.update', 'destroy' => 'admin.type_denunciations.destroy',
                    'show' => 'admin.type_denunciations.show',
                ]);

                Route::get('/cluster/buildings', [AdminBuildingController::class, 'cluster']);
                Route::resource('buildings', AdminBuildingController::class)->only([
                    'index', 'store', 'destroy', 'show'
                ]);
                Route::post('/buildings/{id}', [AdminBuildingController::class, 'update'])->middleware('auth:sanctum');
                Route::get('/buildings/count/building_permit', [AdminBuildingController::class, 'count_building_permit'])->middleware('auth:sanctum');
                Route::get('/buildings/export/excel', [AdminBuildingController::class, 'export_excel']);

                Route::post('/buildings/{slug}/building_imb', [AdminBuildingPermitController::class, 'storeImb']);
                Route::patch('/buildings/{slug}/building_imb/{slug_imb}', [AdminBuildingPermitController::class, 'updateImb']);
                Route::delete('/buildings/{slug}/building_imb/{slug_imb}', [AdminBuildingPermitController::class, 'destroyImb']);
                Route::post('/buildings/{slug}/building_pbg', [AdminBuildingPermitController::class, 'storePbg']);
                Route::patch('/buildings/{slug}/building_pbg/{slug_pbg}', [AdminBuildingPermitController::class, 'updatePbg']);
                Route::delete('/buildings/{slug}/building_pbg/{slug_pbg}', [AdminBuildingPermitController::class, 'destroyPbg']);

                Route::resource('archive_files', AdminArchiveFileController::class)->only([
                    'index', 'store', 'destroy', 'show'
                ])->names([
                    'index' => 'admin.archive_files.index', 'store' => 'admin.archive_files.store',
                    'destroy' => 'admin.archive_files.destroy', 'show' => 'admin.archive_files.show',
                ]);
                Route::post('/archive_files/{id}', [AdminArchiveFileController::class, 'update'])->middleware('auth:sanctum');

                Route::resource('users', AdminUserController::class)->only([
                    'index', 'store', 'update', 'destroy', 'show'
                ]);

                Route::resource('denunciations', AdminDenunciationController::class)->only([
                    'index', 'store', 'show', 'update', 'destroy'
                ])->names([
                    'index' => 'admin.denunciations.index', 'store' => 'admin.denunciations.store',
                    'show' => 'admin.denunciations.show', 'update' => 'admin.denunciations.update',
                    'destroy' => 'admin.denunciations.destroy',
                ]);
                Route::post('/denunciations/{id}', [AdminDenunciationController::class, 'warningLetter']);
                Route::prefix('denunciations/{denunciation}/sanggah')->name('admin.denunciations.sanggah.')->group(function () {
                    Route::get('/', [AdminDenunciationAppealController::class, 'show'])->name('show');
                    Route::get('documents/{document}', [AdminDenunciationAppealController::class, 'download'])->name('download');
                    Route::get('print', [AdminDenunciationAppealController::class, 'print'])->name('print');
                });
                Route::get('/cluster/denunciations', [AdminDenunciationController::class, 'cluster']);
                Route::get('/denunciations/count/by_new_and_in_progress', [AdminDenunciationController::class, 'count_by_new_and_in_progress']);
                Route::get('/denunciations/count/every_state_by_month_year', [AdminDenunciationController::class, 'count_every_state_by_month_year']);
                Route::get('/denunciations/count/done_by_year', [AdminDenunciationController::class, 'count_done_by_year']);
                Route::get('/denunciations/export/excel', [AdminDenunciationController::class, 'export_excel']);

                Route::resource('duties', AdminDutyController::class)->only([
                    'index', 'show'
                ])->names(['index' => 'admin.duties.index', 'show' => 'admin.duties.show']);
            });
        });

        // Pelapor
        Route::middleware('pelapor')->group(function () {
            Route::prefix('/pelapor')->group(function () {
                Route::resource('denunciations', PelaporDenunciationController::class)->only([
                    'index', 'store', 'show', 'update', 'destroy'
                ])->names([
                    'index' => 'pelapor.denunciations.index', 'store' => 'pelapor.denunciations.store',
                    'show' => 'pelapor.denunciations.show', 'update' => 'pelapor.denunciations.update',
                    'destroy' => 'pelapor.denunciations.destroy',
                ]);
                Route::post('/denunciations/{id}', [PelaporDenunciationController::class, 'update']);
                Route::prefix('denunciations/{denunciation}/sanggah')->name('pelapor.denunciations.sanggah.')->group(function () {
                    Route::get('/', [PelaporDenunciationAppealController::class, 'show'])->name('show');
                    Route::get('documents/{document}', [PelaporDenunciationAppealController::class, 'download'])->name('download');
                    Route::get('print', [PelaporDenunciationAppealController::class, 'print'])->name('print');
                });
                Route::get('/denunciations/count/in_progress', [PelaporDenunciationController::class, 'count_denunciation_in_progress']);
                Route::get('/cluster/denunciations', [PelaporDenunciationController::class, 'cluster']);
                Route::get('/denunciations/export/excel', [PelaporDenunciationController::class, 'export_excel']);

                Route::resource('type_denunciations', PelaporTypeDenunciationController::class)->only([
                    'index'
                ])->names(['index' => 'pelapor.type_denunciations.index']);

                Route::resource('function_buildings', PelaporFunctionBuildingController::class)->only([
                    'index'
                ])->names(['index' => 'pelapor.function_buildings.index']);
            });
        });


        // Petugas
        Route::middleware('petugas')->group(function () {
            Route::prefix('/petugas')->group(function () {
                Route::get('/denunciations/{denunciation}/sanggah/print', [PetugasDenunciationAppealController::class, 'print'])
                    ->name('petugas.denunciations.sanggah.print');

                Route::resource('duties', PetugasDutyController::class)->only([
                    'index', 'show'
                ])->names(['index' => 'petugas.duties.index', 'show' => 'petugas.duties.show']);
                Route::post('/duties/{id}/start', [PetugasDutyController::class, 'start']);
                Route::post('/duties/{id}/submit', [PetugasDutyController::class, 'submit']);

                Route::resource('denunciations', PetugasDenunciationController::class)->only([
                    'index', 'store', 'show'
                ])->names([
                    'index' => 'petugas.denunciations.index', 'store' => 'petugas.denunciations.store',
                    'show' => 'petugas.denunciations.show',
                ]);
                Route::post('/denunciations/{id}', [PetugasDenunciationController::class, 'update']);
                Route::get('/cluster/denunciations', [PetugasDenunciationController::class, 'cluster']);
                Route::get('/denunciations/count/in_progress', [PelaporDenunciationController::class, 'count_denunciation_in_progress']);
                Route::get('/denunciations/export/excel', [PetugasDenunciationController::class, 'export_excel']);

                Route::resource('type_denunciations', PetugasTypeDenunciationController::class)->only([
                    'index'
                ])->names(['index' => 'petugas.type_denunciations.index']);
            });
        });

        Route::middleware(['konsultan_petugas'])->group(function () {
            Route::prefix('/petugas')->group(function () {
                Route::get('/buildings', [PetugasBuildingController::class, 'index']);
                Route::get('/buildings/{id}', [PetugasBuildingController::class, 'show']);
                Route::get('/buildings/export/excel', [PetugasBuildingController::class, 'export_excel']);

                Route::resource('/function_buildings', PetugasFunctionBuildingController::class)->only([
                    'index'
                ])->names(['index' => 'petugas.function_buildings.index']);

            });
        });
        // Konsultan
        Route::middleware('konsultan')->group(function () {
            Route::prefix('/petugas')->group(function () {
                Route::post('/buildings', [PetugasBuildingController::class, 'store']);
                Route::post('/buildings/{id}', [PetugasBuildingController::class, 'update']);
                Route::delete('/buildings/{id}', [PetugasBuildingController::class, 'destroy']);

                Route::post('/buildings/{slug}/building_imb', [AdminBuildingPermitController::class, 'storeImb']);
                Route::patch('/buildings/{slug}/building_imb/{slug_imb}', [AdminBuildingPermitController::class, 'updateImb']);
                Route::delete('/buildings/{slug}/building_imb/{slug_imb}', [AdminBuildingPermitController::class, 'destroyImb']);
                Route::post('/buildings/{slug}/building_pbg', [AdminBuildingPermitController::class, 'storePbg']);
                Route::patch('/buildings/{slug}/building_pbg/{slug_pbg}', [AdminBuildingPermitController::class, 'updatePbg']);
                Route::delete('/buildings/{slug}/building_pbg/{slug_pbg}', [AdminBuildingPermitController::class, 'destroyPbg']);

                Route::resource('archive_files', ArchiveFileController::class)->only([
                    'index', 'show'
                ])->names(['index' => 'konsultan.archive_files.index', 'show' => 'konsultan.archive_files.show']);
            });
        });
    });
});
