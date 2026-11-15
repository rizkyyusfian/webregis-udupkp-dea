<?php

namespace App\Domain\Documents\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

final class PhotoRuleValidator
{
    /** @return list<string> */
    public function validate(UploadedFile $file): array
    {
        $errors = [];
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = strtolower((string) $file->getMimeType());

        if (! in_array($extension, ['jpg', 'jpeg', 'png'], true)
            || ! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            $errors[] = 'Pas foto harus berformat JPG, JPEG, atau PNG.';
        }

        if (($file->getSize() ?: 0) > 2048 * 1024) {
            $errors[] = 'Ukuran pas foto tidak boleh melebihi 2 MB.';
        }

        $dimensions = @getimagesize($file->getRealPath());

        if ($dimensions === false) {
            $errors[] = 'Pas foto tidak dapat dibaca sebagai gambar.';

            return array_values(array_unique($errors));
        }

        [$width, $height] = $dimensions;

        $orientation = $this->orientation($file);
        if (in_array($orientation, [5, 6, 7, 8], true)) {
            [$width, $height] = [$height, $width];
        }

        if ($width < 354 || $height < 472) {
            $errors[] = 'Resolusi pas foto minimal 354 x 472 piksel.';
        }

        // Bound decoded memory before GD reads compressed images.
        $memoryLimit = ini_parse_quantity(ini_get('memory_limit'));
        $estimatedMemory = $width * $height * ($orientation === 1 ? 6 : 10) + 8 * 1024 * 1024;
        if ($memoryLimit > 0 && $estimatedMemory > $memoryLimit - memory_get_usage(true)) {
            $errors[] = 'Resolusi pas foto terlalu besar untuk diproses. Kurangi resolusi gambar, lalu unggah kembali.';
        }

        return array_values(array_unique($errors));
    }

    public function normalize(UploadedFile $file): string
    {
        $source = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['document' => 'Pas foto tidak dapat dibaca sebagai gambar.']);
        }

        $target = null;
        try {
            $orientation = $this->orientation($file);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($source, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
            }
            $angle = match ($orientation) {
                3 => 180, 5, 8 => 90, 6, 7 => -90, default => 0,
            };
            if ($angle !== 0) {
                $rotated = imagerotate($source, $angle, 0);
                imagedestroy($source);
                $source = $rotated;
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $cropWidth = min($width, (int) floor($height * 3 / 4));
            $cropHeight = min($height, (int) floor($width * 4 / 3));
            $target = imagecreatetruecolor(354, 472);
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, (int) floor(($width - $cropWidth) / 2), (int) floor(($height - $cropHeight) / 2), 354, 472, $cropWidth, $cropHeight);
            ob_start();
            try {
                $encoded = $file->getMimeType() === 'image/png' ? imagepng($target, null, 6) : imagejpeg($target, null, 90);
                $contents = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            if (! $encoded || ! is_string($contents) || $contents === '') {
                throw ValidationException::withMessages(['document' => 'Pas foto belum dapat diproses. Silakan pilih gambar lain.']);
            }

            return $contents;
        } finally {
            imagedestroy($source);
            if ($target !== null) {
                imagedestroy($target);
            }
        }
    }

    private function orientation(UploadedFile $file): int
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return 1;
        }

        return (int) ((@exif_read_data($file->getRealPath(), 'IFD0')['Orientation'] ?? 1));
    }
}
