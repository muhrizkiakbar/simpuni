<?php

namespace App\Services;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Membatasi total byte dokumen sanggah yang boleh masuk ke disk privat.
 *
 * Throttle per menit hanya membatasi jumlah request. Dengan lima file 5 MiB
 * per request, satu IP masih dapat menulis puluhan MiB per menit dan
 * menghabiskan volume penyimpanan. Penjaga ini memeriksa dua batas sebelum
 * file ditulis:
 *
 * 1. Kuota byte harian per IP dan untuk seluruh layanan.
 * 2. Sisa ruang disk minimum pada disk `appeals`.
 *
 * Batas body request (`post_max_size`) ditangani `ValidatePostSize` Laravel.
 */
class DenunciationAppealUploadQuota
{
    private const CACHE_PREFIX = 'sanggah-upload';

    private const MESSAGES = [
        'ip' => 'Kuota unggahan sanggah dari jaringan ini sudah habis untuk hari ini. Silakan coba lagi besok.',
        'global' => 'Kuota unggahan sanggah harian layanan sudah habis. Silakan coba lagi besok.',
        'disk' => 'Penyimpanan dokumen sanggah sedang penuh. Silakan coba lagi nanti.',
    ];

    /**
     * Periksa ruang disk dan kuota harian, lalu catat byte yang dipakai. Token
     * yang dikembalikan wajib dikembalikan lewat `release()` bila pengiriman
     * gagal, agar percobaan yang ditolak tidak menghabiskan kuota.
     *
     * @return array<int, string>
     */
    public function reserve(string $ip, int $bytes): array
    {
        if ($bytes <= 0) {
            return [];
        }

        $this->assertFreeSpace($bytes);

        $reserved = [];
        try {
            foreach ($this->limits($ip) as $limit) {
                $total = $this->hit($limit['key'], $bytes);
                $reserved[] = $limit['key'];

                if ($total > $limit['max']) {
                    $this->reject(429, self::MESSAGES[$limit['scope']], [
                        'Retry-After' => (string) $this->secondsUntilEndOfDay(),
                    ]);
                }
            }
        } catch (Throwable $exception) {
            $this->release($reserved, $bytes);

            if ($exception instanceof HttpResponseException) {
                throw $exception;
            }

            // Cache tidak tersedia atau korup: tolak secara fail-closed
            // ketimbang membuka unggahan tanpa batas.
            Log::error('Pemeriksaan kuota unggahan sanggah gagal.', [
                'exception_type' => $exception::class,
            ]);
            $this->reject(500, 'Pengiriman sanggah belum dapat dipastikan. Silakan coba lagi nanti.');
        }

        return $reserved;
    }

    /**
     * @param  array<int, string>  $reserved
     */
    public function release(array $reserved, int $bytes): void
    {
        if ($bytes <= 0) {
            return;
        }

        foreach ($reserved as $key) {
            try {
                $remaining = Cache::decrement($key, $bytes);
                // Entry bisa kedaluwarsa di antara reservasi dan pengembalian
                // (mis. melewati tengah malam); jangan sampai counter negatif
                // justru menambah kuota yang tersedia.
                if (is_numeric($remaining) && $remaining < 0) {
                    Cache::put($key, 0, max(1, $this->secondsUntilEndOfDay() + 60));
                }
            } catch (Throwable) {
                // Kuota tetap terkunci sampai akhir hari; respons pengiriman
                // tidak boleh berubah hanya karena pengembalian kuota gagal.
                Log::warning('Pengembalian kuota unggahan sanggah gagal.');
            }
        }
    }

    /**
     * @param  array<int, \Illuminate\Http\UploadedFile>  $files
     */
    public function size(array $files): int
    {
        $bytes = 0;
        foreach ($files as $file) {
            $bytes += (int) $file->getSize();
        }

        return $bytes;
    }

    /**
     * @return array<int, array{scope: string, key: string, max: int}>
     */
    private function limits(string $ip): array
    {
        $day = now()->format('Y-m-d');
        $limits = [];

        $perIp = (int) config('sanggah.upload.per_ip_daily_bytes');
        if ($perIp > 0) {
            $limits[] = [
                'scope' => 'ip',
                'key' => self::CACHE_PREFIX.':ip:'.$this->ipFingerprint($ip).':'.$day,
                'max' => $perIp,
            ];
        }

        $global = (int) config('sanggah.upload.global_daily_bytes');
        if ($global > 0) {
            $limits[] = [
                'scope' => 'global',
                'key' => self::CACHE_PREFIX.':all:'.$day,
                'max' => $global,
            ];
        }

        return $limits;
    }

    /**
     * IP pengirim adalah data pribadi; cache key disimpan sebagai HMAC, bukan
     * alamat mentah, agar tidak meninggalkan jejak IP di tabel/berkas cache.
     */
    private function ipFingerprint(string $ip): string
    {
        $secret = (string) config('app.key');

        return hash_hmac('sha256', $ip, $secret !== '' ? $secret : 'sanggah-upload');
    }

    private function hit(string $key, int $bytes): int
    {
        $ttl = max(1, $this->secondsUntilEndOfDay() + 60);
        Cache::add($key, 0, $ttl);
        $total = Cache::increment($key, $bytes);

        if (! is_numeric($total)) {
            // Store tidak atomik atau entry kedaluwarsa di tengah jalan;
            // hitung ulang secara fail-closed agar kuota tidak terbuka.
            Cache::put($key, $bytes, $ttl);

            return $bytes;
        }

        return (int) $total;
    }

    private function assertFreeSpace(int $bytes): void
    {
        $minimum = (int) config('sanggah.upload.minimum_free_bytes');
        if ($minimum <= 0) {
            return;
        }

        $root = '';
        try {
            $root = Storage::disk('appeals')->path('');
        } catch (Throwable) {
            // Adapter tanpa path lokal (mis. object storage atau objek tiruan):
            // batas kuota tetap berlaku, pemeriksaan disk dilewati.
        }

        if (! is_string($root) || $root === '') {
            return;
        }

        $free = @disk_free_space($root);

        // Nilai tidak terbaca pada filesystem tertentu; batas kuota tetap
        // berlaku sehingga penulisan tidak menjadi tak terbatas.
        if ($free === false) {
            return;
        }

        if ($free - $bytes < $minimum) {
            $this->reject(507, self::MESSAGES['disk']);
        }
    }

    private function secondsUntilEndOfDay(): int
    {
        $end = now()->copy()->addDay()->startOfDay()->getTimestamp();

        return max(1, $end - now()->getTimestamp());
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function reject(int $status, string $message, array $headers = []): never
    {
        throw new HttpResponseException(response()->json(
            ['message' => $message],
            $status,
            $headers + ['Cache-Control' => 'no-store'],
        ));
    }
}
