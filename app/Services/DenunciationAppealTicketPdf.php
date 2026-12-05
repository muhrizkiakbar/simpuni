<?php

namespace App\Services;

use RuntimeException;

class DenunciationAppealTicketPdf
{
    private const PAGE_WIDTH = 420.0;

    public function fromJpeg(string $jpeg): string
    {
        $image = @getimagesizefromstring($jpeg);
        if ($image === false || ($image['mime'] ?? null) !== 'image/jpeg') {
            throw new RuntimeException('Appeal ticket renderer did not return a valid JPEG.');
        }

        $width = (int) ($image[0] ?? 0);
        $height = (int) ($image[1] ?? 0);
        if ($width < 1 || $height < 1) {
            throw new RuntimeException('Appeal ticket JPEG has invalid dimensions.');
        }

        $pageHeight = self::PAGE_WIDTH * $height / $width;
        $content = "q\n"
            .self::formatNumber(self::PAGE_WIDTH).' 0 0 '.self::formatNumber($pageHeight)." 0 0 cm\n"
            ."/Im0 Do\nQ\n";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ".self::formatNumber(self::PAGE_WIDTH).' '.self::formatNumber($pageHeight)."] /Resources << /XObject << /Im0 5 0 R >> >> /Contents 4 0 R >>",
            4 => "<< /Length ".strlen($content)." >>\nstream\n{$content}endstream",
            5 => "<< /Type /XObject /Subtype /Image /Width {$width} /Height {$height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($jpeg)." >>\nstream\n{$jpeg}\nendstream",
        ];

        $pdf = "%PDF-1.4\n%\xFF\xFF\xFF\xFF\n";
        $offsets = [0 => 0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($number = 1; $number <= count($objects); $number++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$number])."\n";
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n"
            ."startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private static function formatNumber(float $value): string
    {
        return number_format($value, 3, '.', '');
    }
}
