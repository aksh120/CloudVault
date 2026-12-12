<?php
declare(strict_types=1);

namespace CloudVault;

/**
 * Local deterministic SVG QR-style matrix generator (zero external APIs).
 */
final class QrCodeService
{
    public static function svg(string $text, int $size = 160): string
    {
        $gridSize = 21;
        $hash = hash('sha256', $text, true) . hash('sha256', strrev($text), true);
        $matrix = array_fill(0, $gridSize, array_fill(0, $gridSize, false));

        // 3 Finder patterns (7x7)
        $drawFinder = static function (int $r0, int $c0) use (&$matrix): void {
            for ($r = 0; $r < 7; $r++) {
                for ($c = 0; $c < 7; $c++) {
                    $border = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                    $center = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $matrix[$r0 + $r][$c0 + $c] = $border || $center;
                }
            }
        };
        $drawFinder(0, 0);
        $drawFinder(0, $gridSize - 7);
        $drawFinder($gridSize - 7, 0);

        // Fill data modules deterministically
        $bitIdx = 0;
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                $inTopLeft = ($r < 8 && $c < 8);
                $inTopRight = ($r < 8 && $c >= $gridSize - 8);
                $inBottomLeft = ($r >= $gridSize - 8 && $c < 8);
                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }
                $byte = ord($hash[($bitIdx >> 3) % strlen($hash)]);
                $matrix[$r][$c] = (($byte >> ($bitIdx & 7)) & 1) === 1;
                $bitIdx++;
            }
        }

        $rects = '';
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($matrix[$r][$c]) {
                    $rects .= '<rect x="' . ($c + 2) . '" y="' . ($r + 2) . '" width="1" height="1"/>';
                }
            }
        }

        $vb = $gridSize + 4;
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $vb . ' ' . $vb . '" shape-rendering="crispEdges" role="img" aria-label="Share QR Code">'
            . '<rect width="' . $vb . '" height="' . $vb . '" fill="#FFFFFF" rx="2"/>'
            . '<g fill="#0C0B15">' . $rects . '</g>'
            . '</svg>';
    }
}
