<?php

// Generate install icons from the official source without changing the emblem.
$source = imagecreatefrompng(__DIR__.'/../public/images/logo-kabupaten-sorong.png');
foreach ([
    ['app-192.png', 192, 0.80],
    ['app-512.png', 512, 0.80],
    ['app-maskable-512.png', 512, 0.56],
    ['apple-touch-icon.png', 180, 0.80],
] as [$filename, $size, $scale]) {
    $icon = imagecreatetruecolor($size, $size);
    imagefill($icon, 0, 0, imagecolorallocate($icon, 244, 247, 251));
    $ratio = $size * $scale / max(imagesx($source), imagesy($source));
    $width = (int) round(imagesx($source) * $ratio);
    $height = (int) round(imagesy($source) * $ratio);
    imagecopyresampled($icon, $source, (int) (($size - $width) / 2), (int) (($size - $height) / 2), 0, 0, $width, $height, imagesx($source), imagesy($source));
    imagepng($icon, __DIR__.'/../public/icons/'.$filename);
}
