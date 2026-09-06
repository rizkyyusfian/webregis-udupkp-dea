<?php

namespace App\Domain\Documents\Services;

use Illuminate\Http\UploadedFile;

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

        if ($width < 354 || $height < 472) {
            $errors[] = 'Resolusi pas foto minimal 354 x 472 piksel.';
        }

        if ($height === 0 || abs(($width / $height) - 0.75) > 0.02) {
            $errors[] = 'Rasio pas foto harus 3:4.';
        }

        return array_values(array_unique($errors));
    }
}
