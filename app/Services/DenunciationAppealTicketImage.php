<?php

namespace App\Services;

use App\Models\Denunciation;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use RuntimeException;

class DenunciationAppealTicketImage
{
    private const WIDTH = 560;
    private const HEIGHT = 397;
    private const SCALE = 3;
    private const FONT_SCALE = 3;

    public function render(Denunciation $report, string $code, string $address, string $submissionUrl, string $stage): string
    {
        $options = new QROptions();
        $options->outputType = \chillerlan\QRCode\Output\QROutputInterface::CUSTOM;
        $options->outputInterface = QRGdImagePNG::class;
        $options->returnResource = true;
        $options->scale = 8;

        $qrImage = (new QRCode($options))->render($submissionUrl);
        if (! $qrImage instanceof \GdImage) {
            throw new RuntimeException('QR generator did not return a GD image.');
        }

        $canvas = imagecreatetruecolor(self::WIDTH * self::SCALE, self::HEIGHT * self::SCALE);
        if ($canvas === false) {
            imagedestroy($qrImage);
            throw new RuntimeException('Could not allocate the appeal ticket image.');
        }

        try {
            imageantialias($canvas, true);
            imageresolution($canvas, 288, 288);

            $white = $this->color($canvas, '#ffffff');
            $ink = $this->color($canvas, '#17384a');
            $muted = $this->color($canvas, '#5f7480');
            $line = $this->color($canvas, '#cfe4ed');
            $border = $this->color($canvas, '#b9dce9');
            $primary = $this->color($canvas, '#4f9fc4');
            $primarySoft = $this->color($canvas, '#e7f3f8');
            $notice = $this->color($canvas, '#f3f8fa');
            $blueText = $this->color($canvas, '#347c9c');
            $reportSurface = $this->color($canvas, '#f5fafc');

            imagefill($canvas, 0, 0, $primary);
            imagefilledrectangle($canvas, $this->p(2), $this->p(2), $this->p(558), $this->p(395), $white);
            imagefilledrectangle($canvas, $this->p(2), $this->p(2), $this->p(558), $this->p(19), $primary);

            $this->pasteImage($canvas, resource_path('images/logo-primary.jpg'), 22, 31, 30);
            $this->text($canvas, 'SIMPUNI', 61, 43, 12, $ink, true);
            $this->text($canvas, 'LAYANAN PELAPORAN', 61, 56, 7, $muted);
            $this->text($canvas, 'KARCIS AKSES SANGGAH', 337, 43, 7, $muted, true, 'right', 220);

            $this->text($canvas, 'LAYANAN SANGGAH PELAPORAN BANGUNAN', 22, 88, 7, $primary, true, 'left', 315);
            $this->text($canvas, 'Karcis Sanggah', 22, 115, 23, $ink, true);
            $this->text($canvas, 'Simpan karcis ini. Pindai QR untuk membuka formulir pengajuan sanggah.', 22, 132, 9, $muted, false, 'left', 315);

            imagefilledrectangle($canvas, $this->p(22), $this->p(146), $this->p(337), $this->p(252), $reportSurface);
            imagesetthickness($canvas, $this->p(1));
            imagerectangle($canvas, $this->p(22), $this->p(146), $this->p(337), $this->p(252), $line);
            $this->dashedLine($canvas, 22, 146, 337, 146, $border);
            $this->dashedLine($canvas, 22, 252, 337, 252, $border);
            $this->text($canvas, 'JENIS LAPORAN', 34, 161, 6.5, $muted, true);
            $this->wrappedText($canvas, $report->type_denunciation?->name ?? 'Tidak dicantumkan', 34, 174, 8.5, $ink, 291, 1, true);
            $this->text($canvas, 'OBJEK / ALAMAT', 34, 190, 6.5, $muted, true);
            $this->text($canvas, $address, 34, 203, 8.5, $ink, true, 'left', 291);
            $this->text($canvas, 'DESKRIPSI LAPORAN', 34, 219, 6.5, $muted, true);
            $this->wrappedText($canvas, $report->description ?? 'Tidak dicantumkan', 34, 232, 8.5, $ink, 291, 2);

            $this->text($canvas, 'PETUNJUK SINGKAT', 22, 274, 8, $ink, true);
            $this->step($canvas, 29, 292, 1, 'Pindai QR', 'Buka formulir sanggah.', $primarySoft, $border, $blueText, $ink, $muted);
            $this->step($canvas, 139, 292, 2, 'Isi keterangan', 'Lampirkan dokumen bukti.', $primarySoft, $border, $blueText, $ink, $muted);
            $this->step($canvas, 251, 292, 3, 'Kirim pengajuan', 'Simpan konfirmasi kirim.', $primarySoft, $border, $blueText, $ink, $muted);

            imagefilledrectangle($canvas, $this->p(22), $this->p(316), $this->p(337), $this->p(348), $notice);
            imagefilledrectangle($canvas, $this->p(22), $this->p(316), $this->p(25), $this->p(348), $primary);
            $this->text($canvas, 'JAGA KODE AKSES', 33, 329, 7, $ink, true);
            $this->text($canvas, 'Jangan bagikan karcis kepada pihak yang tidak berkepentingan.', 33, 340, 6.5, $muted, false, 'left', 294);

            $this->dashedLine($canvas, 22, 361, 337, 361, $line);
            $this->text($canvas, 'Untuk bantuan, hubungi petugas yang menangani laporan.', 22, 377, 6.5, $muted, false, 'left', 225);
            $this->text($canvas, 'SIMPUNI · KARCIS LAYANAN', 337, 377, 6.5, $primary, true, 'right', 145);

            // Secondary logos centered in right panel, above "SIMPAN KARCIS INI"
            $secondaryY = 282;
            $this->pasteImageCentered($canvas, resource_path('images/logo-secondary-1.jpg'), 435, $secondaryY, 30);
            $this->pasteImageCentered($canvas, resource_path('images/logo-secondary-2.jpg'), 485, $secondaryY, 30);

            $this->dashedLine($canvas, 363, 35, 363, 360, $border);
            imagefilledellipse($canvas, $this->p(363), $this->p(34), $this->p(16), $this->p(16), $white);
            imageellipse($canvas, $this->p(363), $this->p(34), $this->p(16), $this->p(16), $border);
            imagefilledellipse($canvas, $this->p(363), $this->p(361), $this->p(16), $this->p(16), $white);
            imageellipse($canvas, $this->p(363), $this->p(361), $this->p(16), $this->p(16), $border);

            $this->text($canvas, 'SCAN UNTUK SANGGAH', 460, 61, 8, $ink, true, 'center', 145);
            imagefilledrectangle($canvas, $this->p(400), $this->p(76), $this->p(520), $this->p(196), $white);
            imagerectangle($canvas, $this->p(400), $this->p(76), $this->p(520), $this->p(196), $border);
            $qrSize = $this->p(106);
            imagecopyresampled(
                $canvas,
                $qrImage,
                $this->p(407),
                $this->p(83),
                0,
                0,
                $qrSize,
                $qrSize,
                imagesx($qrImage),
                imagesy($qrImage),
            );
            $this->text($canvas, 'PINDAI DENGAN KAMERA PONSEL', 460, 211, 6.5, $muted, false, 'center', 145);
            $this->text($canvas, 'KODE AKSES MANUAL', 460, 242, 6.5, $muted, true, 'center', 145);
            foreach (str_split($code, 16) as $index => $part) {
                $this->text($canvas, $part, 460, 261 + ($index * 14), 11, $blueText, true, 'center', 145);
            }
            $this->dashedLine($canvas, 390, 311, 530, 311, $line);
            $this->text($canvas, 'SIMPAN KARCIS INI', 460, 328, 6.5, $muted, false, 'center', 145);
            $stageLabel = match ($stage) {
                'teguran_lisan' => 'Teguran Lisan',
                'sp1' => 'Surat Peringatan 1',
                'sp2' => 'Surat Peringatan 2',
                'sp3' => 'Surat Peringatan 3',
                default => strtoupper(str_replace('_', ' ', $stage)),
            };
            $this->text($canvas, 'Tahap: '.$stageLabel, 460, 342, 7.5, $ink, true, 'center', 145);

            ob_start();
            $encoded = imagejpeg($canvas, null, 92);
            $jpeg = ob_get_contents();
            ob_end_clean();

            if (! $encoded || ! is_string($jpeg) || $jpeg === '') {
                throw new RuntimeException('Could not encode the appeal ticket as JPEG.');
            }

            return $jpeg;
        } finally {
            imagedestroy($qrImage);
            imagedestroy($canvas);
        }
    }

    private function pasteImage(\GdImage $canvas, string $path, int $x, int $y, int $height): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Logo image not found: {$path}");
        }

        $source = imagecreatefromjpeg($path);
        if ($source === false) {
            throw new RuntimeException("Could not read logo image: {$path}");
        }

        $width = (int) round(imagesx($source) * $height / imagesy($source));

        imagecopyresampled(
            $canvas,
            $source,
            $this->p($x),
            $this->p($y),
            0,
            0,
            $this->p($width),
            $this->p($height),
            imagesx($source),
            imagesy($source),
        );
        imagedestroy($source);
    }

    private function pasteImageCentered(\GdImage $canvas, string $path, int $centerX, int $y, int $height): void
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Logo image not found: {$path}");
        }

        $source = imagecreatefromjpeg($path);
        if ($source === false) {
            throw new RuntimeException("Could not read logo image: {$path}");
        }

        $width = (int) round(imagesx($source) * $height / imagesy($source));
        $x = $centerX - (int) round($width / 2);

        imagecopyresampled(
            $canvas,
            $source,
            $this->p($x),
            $this->p($y),
            0,
            0,
            $this->p($width),
            $this->p($height),
            imagesx($source),
            imagesy($source),
        );
        imagedestroy($source);
    }

    private function step(
        \GdImage $canvas,
        int $x,
        int $y,
        int $number,
        string $title,
        string $description,
        int $soft,
        int $border,
        int $blueText,
        int $ink,
        int $muted,
    ): void {
        imagefilledellipse($canvas, $this->p($x), $this->p($y), $this->p(14), $this->p(14), $soft);
        imageellipse($canvas, $this->p($x), $this->p($y), $this->p(14), $this->p(14), $border);
        $this->text($canvas, (string) $number, $x, $y + 2.5, 7, $blueText, true, 'center');
        $this->text($canvas, $title, $x + 12, $y - 1, 7.5, $ink, true, 'left', 92);
        $this->text($canvas, $description, $x + 12, $y + 10, 6.5, $muted, false, 'left', 92);
    }

    private function wrappedText(
        \GdImage $canvas,
        string $value,
        float $x,
        float $y,
        float $cssPixels,
        int $color,
        float $maxWidth,
        int $maxLines,
        bool $bold = false,
    ): void {
        $remaining = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        if ($remaining === '') {
            $remaining = 'Tidak dicantumkan';
        }
        $font = resource_path('fonts/noto-sans/'.($bold ? 'NotoSans-Bold.ttf' : 'NotoSans-Regular.ttf'));
        if (! is_file($font) || ! is_readable($font)) {
            throw new RuntimeException('Bundled appeal ticket font is missing or unreadable.');
        }
        $pointSize = $cssPixels * self::FONT_SCALE * 0.75;
        $width = static function (string $text) use ($pointSize, $font): int {
            $box = imagettfbbox($pointSize, 0, $font, $text);

            return abs($box[2] - $box[0]);
        };

        for ($line = 0; $line < $maxLines && $remaining !== ''; $line++) {
            $part = '';
            $length = mb_strlen($remaining);
            for ($offset = 0; $offset < $length; $offset++) {
                $candidate = $part.mb_substr($remaining, $offset, 1);
                if ($width($candidate) > $this->p($maxWidth)) {
                    break;
                }
                $part = $candidate;
            }
            if (mb_strlen($part) < $length) {
                if ($line === $maxLines - 1) {
                    while ($width(rtrim($part).'…') > $this->p($maxWidth)) {
                        $part = mb_substr($part, 0, -1);
                    }
                    $part = rtrim($part).'…';
                } elseif (($space = mb_strrpos($part, ' ')) !== false) {
                    $part = mb_substr($part, 0, $space);
                }
            }

            $this->text($canvas, $part, $x, $y + ($line * 12), $cssPixels, $color, $bold);
            $remaining = ltrim(mb_substr($remaining, mb_strlen($part)));
        }
    }

    private function text(
        \GdImage $canvas,
        string $value,
        float $x,
        float $y,
        float $cssPixels,
        int $color,
        bool $bold = false,
        string $align = 'left',
        ?float $maxWidth = null,
    ): void {
        $font = resource_path('fonts/noto-sans/'.($bold ? 'NotoSans-Bold.ttf' : 'NotoSans-Regular.ttf'));
        if (! is_file($font) || ! is_readable($font)) {
            throw new RuntimeException('Bundled appeal ticket font is missing or unreadable.');
        }

        $pointSize = $cssPixels * self::FONT_SCALE * 0.75;
        $box = imagettfbbox($pointSize, 0, $font, $value);
        $textWidth = abs($box[2] - $box[0]);

        if ($maxWidth !== null && $textWidth > $this->p($maxWidth)) {
            $pointSize *= $this->p($maxWidth) / $textWidth;
            $box = imagettfbbox($pointSize, 0, $font, $value);
            $textWidth = abs($box[2] - $box[0]);
        }

        $xPosition = $this->p($x);
        if ($align === 'center') {
            $xPosition -= (int) round($textWidth / 2);
        } elseif ($align === 'right') {
            $xPosition -= $textWidth;
        }

        imagettftext($canvas, $pointSize, 0, $xPosition, $this->p($y), $color, $font, $value);
    }

    private function dashedLine(\GdImage $canvas, int $x1, int $y1, int $x2, int $y2, int $color): void
    {
        $dash = 4;
        $gap = 4;
        if ($x1 === $x2) {
            for ($y = $y1; $y < $y2; $y += $dash + $gap) {
                imageline($canvas, $this->p($x1), $this->p($y), $this->p($x2), $this->p(min($y + $dash, $y2)), $color);
            }

            return;
        }

        for ($x = $x1; $x < $x2; $x += $dash + $gap) {
            imageline($canvas, $this->p($x), $this->p($y1), $this->p(min($x + $dash, $x2)), $this->p($y2), $color);
        }
    }

    private function color(\GdImage $canvas, string $hex): int
    {
        return imagecolorallocate(
            $canvas,
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        );
    }

    private function p(float $value): int
    {
        return (int) round($value * self::SCALE);
    }
}
