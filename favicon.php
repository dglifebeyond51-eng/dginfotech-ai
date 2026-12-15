<?php
// favicon.php — Generates crisp PNG favicons (32x32, 180x180, 192x192) for Safari & Apple Touch Icons
$size = (int)($_GET['size'] ?? 32);
if (!in_array($size, [16, 32, 48, 64, 180, 192], true)) {
    $size = 32;
}

header('Content-Type: image/png');
header('Cache-Control: public, max-age=604800');

if (function_exists('imagecreatetruecolor')) {
    $img = imagecreatetruecolor($size, $size);
    imagesavealpha($img, true);
    $trans = imagecolorallocatealpha($img, 0, 0, 0, 127);
    imagefill($img, 0, 0, $trans);

    $radius = (int)round($size * 0.24);
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $dx = 0;
            $dy = 0;
            if ($x < $radius && $y < $radius) {
                $dx = $radius - $x;
                $dy = $radius - $y;
            } elseif ($x >= $size - $radius && $y < $radius) {
                $dx = $x - ($size - $radius - 1);
                $dy = $radius - $y;
            } elseif ($x < $radius && $y >= $size - $radius) {
                $dx = $radius - $x;
                $dy = $y - ($size - $radius - 1);
            } elseif ($x >= $size - $radius && $y >= $size - $radius) {
                $dx = $x - ($size - $radius - 1);
                $dy = $y - ($size - $radius - 1);
            }
            if (($dx * $dx + $dy * $dy) <= ($radius * $radius)) {
                $t = ($x + $y) / (2 * max(1, $size - 1));
                $r = (int)round(79 + (124 - 79) * $t);
                $g = (int)round(70 + (58 - 70) * $t);
                $b = (int)round(229 + (237 - 229) * $t);
                $col = imagecolorallocate($img, $r, $g, $b);
                imagesetpixel($img, $x, $y, $col);
            }
        }
    }

    $white = imagecolorallocate($img, 255, 255, 255);
    $emerald = imagecolorallocate($img, 52, 211, 153);

    $font = 5;
    $tw = imagefontwidth($font) * 2;
    $th = imagefontheight($font);
    $scale = max(1, (int)round(($size * 0.56) / $tw));

    $tmp = imagecreatetruecolor($tw, $th);
    imagesavealpha($tmp, true);
    $tmpTrans = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
    imagefill($tmp, 0, 0, $tmpTrans);
    imagestring($tmp, $font, 0, 0, 'DG', $white);

    $dstW = $tw * $scale;
    $dstH = $th * $scale;
    $dstX = (int)round(($size - $dstW) / 2);
    $dstY = (int)round(($size - $dstH) / 2) + 1;
    imagecopyresized($img, $tmp, $dstX, $dstY, 0, 0, $dstW, $dstH, $tw, $th);
    imagedestroy($tmp);

    $dotR = max(2, (int)round($size * 0.08));
    $dotX = (int)round($size * 0.78);
    $dotY = (int)round($size * 0.22);
    imagefilledellipse($img, $dotX, $dotY, $dotR * 2, $dotR * 2, $emerald);

    imagepng($img);
    imagedestroy($img);
    exit;
}

echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
