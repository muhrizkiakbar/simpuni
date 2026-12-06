<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind a reverse proxy, rate limiting and logs must see the real client IP.
        // Without this, every request shares the proxy's IP (one global throttle bucket)
        // and X-Forwarded-For is ignored. Empty config keeps the secure default: no trust.
        $middleware->trustProxies(at: config('app.trusted_proxies'));

        $middleware->alias([
           'admin' => \App\Http\Middleware\AdminMiddleware::class,
           'superadmin' => \App\Http\Middleware\SuperadminMiddleware::class,
           'pelapor' => \App\Http\Middleware\PelaporMiddleware::class,
           'petugas' => \App\Http\Middleware\PetugasMiddleware::class,
           'konsultan' => \App\Http\Middleware\KonsultanMiddleware::class,
           'konsultan_petugas' => \App\Http\Middleware\KonsultanPetugasMiddleware::class,
        ]);

        $middleware->statefulApi();
        $middleware->validateCsrfTokens(
            except: ['api/*']
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Body multipart di atas `post_max_size` ditolak Laravel sebelum route
        // berjalan. Kembalikan bentuk JSON kontrak publik, bukan halaman HTML.
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            if (! $request->is('api/public/sanggah')) {
                return null;
            }

            return response()->json([
                'message' => 'Total ukuran body request melebihi batas. Kirim maksimal lima dokumen dengan total 25 MiB.',
            ], 413, ['Cache-Control' => 'no-store']);
        });
    })->create();
