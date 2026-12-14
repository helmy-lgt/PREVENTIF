<?php

namespace App\Support;

class QrSvgGenerator
{
    /**
     * Generate a clean, deterministic SVG QR-like matrix representation for a token or URL.
     */
    public static function render(string $payload, int $size = 132): string
    {
        $grid = 21;
        $hash = hash('sha256', $payload) . hash('sha256', 'simait:' . $payload);
        $bits = '';
        for ($i = 0; $i < strlen($hash); $i++) {
            $bits .= str_pad(base_convert($hash[$i], 16, 2), 4, '0', STR_PAD_LEFT);
        }

        $finder = function (int $r, int $c, int $topR, int $topC): ?bool {
            $dr = $r - $topR;
            $dc = $c - $topC;
            if ($dr < -1 || $dr > 7 || $dc < -1 || $dc > 7) {
                return null;
            }
            if ($dr === -1 || $dr === 7 || $dc === -1 || $dc === 7) {
                return false;
            }
            if ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6) {
                return true;
            }
            if ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4) {
                return true;
            }
            return false;
        };

        $cells = '';
        $bitIdx = 0;
        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                $val = $finder($r, $c, 0, 0)
                    ?? $finder($r, $c, 0, $grid - 7)
                    ?? $finder($r, $c, $grid - 7, 0);

                if ($val === null) {
                    if ($r === 6 || $c === 6) {
                        $val = (($r + $c) % 2 === 0);
                    } else {
                        $val = ($bits[$bitIdx % strlen($bits)] === '1');
                        $bitIdx++;
                    }
                }

                if ($val) {
                    $x = $c + 2;
                    $y = $r + 2;
                    $cells .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"#000000\"/>";
                }
            }
        }

        $viewBox = $grid + 4;
        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$viewBox} {$viewBox}" width="{$size}" height="{$size}" shape-rendering="crispEdges" style="background:#fff;border:1px solid #dce5f0;border-radius:10px;padding:4px">
    <rect width="{$viewBox}" height="{$viewBox}" fill="#ffffff"/>
    {$cells}
</svg>
SVG;
    }
}

