<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Kode QR sebagai SVG sebaris (untuk label inventaris). Hitam di atas putih agar mudah dipindai saat dicetak.
 */
final class QrCode
{
    public static function svg(string $text, int $size = 160): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd)))->writeString($text);

        // Buang deklarasi XML agar bisa disisipkan langsung di HTML.
        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }
}
