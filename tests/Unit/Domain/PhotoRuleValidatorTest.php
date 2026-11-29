<?php

namespace Tests\Unit\Domain;

use App\Domain\Documents\Services\PhotoRuleValidator;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class PhotoRuleValidatorTest extends TestCase
{
    public function test_photo_accepts_portrait_square_and_landscape_ratios(): void
    {
        $validator = app(PhotoRuleValidator::class);
        $valid = UploadedFile::fake()->image('foto.jpg', 354, 472)->size(1900);
        $landscape = UploadedFile::fake()->image('foto.jpg', 800, 600)->size(1900);

        self::assertSame([], $validator->validate($valid));
        self::assertSame([], $validator->validate($landscape));
        self::assertSame([], $validator->validate(UploadedFile::fake()->image('foto.png', 600, 600)));
    }

    public function test_photo_rejects_oversized_small_and_unsupported_files(): void
    {
        $validator = app(PhotoRuleValidator::class);

        self::assertContains(
            'Ukuran pas foto tidak boleh melebihi 2 MB.',
            $validator->validate(UploadedFile::fake()->image('foto.jpg', 354, 472)->size(2049)),
        );
        self::assertContains(
            'Resolusi pas foto minimal 354 x 472 piksel.',
            $validator->validate(UploadedFile::fake()->image('foto.jpg', 177, 236)->size(100)),
        );
        self::assertContains(
            'Pas foto harus berformat JPG, JPEG, atau PNG.',
            $validator->validate(UploadedFile::fake()->create('foto.pdf', 100, 'application/pdf')),
        );
    }

    public function test_landscape_photo_is_cropped_at_the_center(): void
    {
        $image = imagecreatetruecolor(800, 600);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 175, 0, 624, 599, imagecolorallocate($image, 0, 255, 0));
        ob_start();
        imagepng($image);
        $file = UploadedFile::fake()->createWithContent('landscape.png', ob_get_clean());
        imagedestroy($image);
        $processed = imagecreatefromstring(app(PhotoRuleValidator::class)->normalize($file));
        try {
            foreach ([[0, 0], [353, 471], [177, 236]] as [$x, $y]) {
                $color = imagecolorsforindex($processed, imagecolorat($processed, $x, $y));
                self::assertSame(255, $color['green']);
                self::assertSame(0, $color['red']);
            }
        } finally {
            imagedestroy($processed);
        }
    }

    public function test_phone_exif_orientation_is_applied_before_crop_without_stretching(): void
    {
        $image = imagecreatetruecolor(800, 600);
        imagefilledrectangle($image, 0, 0, 399, 599, imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 400, 0, 799, 599, imagecolorallocate($image, 0, 0, 255));
        ob_start();
        imagejpeg($image, null, 95);
        $jpeg = ob_get_clean();
        imagedestroy($image);
        // Minimal little-endian EXIF IFD with orientation 6 (90 degrees clockwise).
        $exif = "Exif\0\0II".pack('vV', 42, 8).pack('v', 1).pack('vvV', 0x0112, 3, 1).pack('v', 6)."\0\0".pack('V', 0);
        $file = UploadedFile::fake()->createWithContent('phone.jpg', substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));
        $validator = app(PhotoRuleValidator::class);
        self::assertSame([], $validator->validate($file));
        $processed = imagecreatefromstring($validator->normalize($file));
        try {
            self::assertSame([354, 472], [imagesx($processed), imagesy($processed)]);
            $top = imagecolorsforindex($processed, imagecolorat($processed, 177, 100));
            $bottom = imagecolorsforindex($processed, imagecolorat($processed, 177, 372));
            self::assertGreaterThan(240, $top['red']);
            self::assertLessThan(15, $top['blue']);
            self::assertGreaterThan(240, $bottom['blue']);
            self::assertLessThan(15, $bottom['red']);
        } finally {
            imagedestroy($processed);
        }
    }
}
