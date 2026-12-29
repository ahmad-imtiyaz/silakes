<?php

namespace App\Support;

use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

/**
 * Kode batang Code 128 sebagai SVG sebaris (label barang, bets, dan aset U-05C; Tahap 3, rancangan 18).
 * Hitam di atas putih dengan lebar modul tetap agar mudah dipindai saat dicetak.
 */
final class Barcode
{
    public static function svg(string $code, int $height = 48, float $moduleWidth = 1.6): string
    {
        $barcode = (new TypeCode128)->getBarcode($code);
        $renderer = (new SvgRenderer)->setSvgType(SvgRenderer::TYPE_SVG_INLINE)->setBackgroundColor([255, 255, 255]);

        $svg = $renderer->render($barcode, $barcode->getWidth() * $moduleWidth, $height);

        // Ganti ukuran tetap dengan viewBox saja supaya label bisa diatur lewat CSS, dan beri teks alternatif.
        return (string) preg_replace(
            '/^<svg width="[^"]*" height="[^"]*"/',
            '<svg role="img" aria-label="Kode batang '.e($code).'" preserveAspectRatio="none"',
            trim($svg),
        );
    }
}
