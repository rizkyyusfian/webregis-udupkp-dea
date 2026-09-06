<?php

namespace Tests\Unit\Domain;

use App\Domain\Documents\Services\PhotoRuleValidator;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

final class PhotoRuleValidatorTest extends TestCase
{
    public function test_photo_requires_allowed_type_size_resolution_and_three_by_four_ratio(): void
    {
        $validator = app(PhotoRuleValidator::class);
        $valid = UploadedFile::fake()->image('foto.jpg', 354, 472)->size(1900);
        $wrongRatio = UploadedFile::fake()->image('foto.jpg', 800, 600)->size(1900);

        self::assertSame([], $validator->validate($valid));
        self::assertContains('Rasio pas foto harus 3:4.', $validator->validate($wrongRatio));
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
}
