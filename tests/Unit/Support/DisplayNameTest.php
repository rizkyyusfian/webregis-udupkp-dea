<?php

namespace Tests\Unit\Support;

use App\Support\DisplayName;
use PHPUnit\Framework\TestCase;

final class DisplayNameTest extends TestCase
{
    public function test_name_and_title_are_combined_for_display(): void
    {
        self::assertSame('Rina Kambu, S.E.', DisplayName::combine('Rina Kambu', 'S.E.'));
        self::assertSame('Rina Kambu', DisplayName::combine('Rina Kambu', null));
        self::assertSame('Rina Kambu', DisplayName::combine(' Rina Kambu ', '  '));
    }
}
