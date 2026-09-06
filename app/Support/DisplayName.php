<?php

namespace App\Support;

final class DisplayName
{
    public static function combine(string $name, ?string $title): string
    {
        $name = trim($name);
        $title = trim((string) $title);

        return $title === '' ? $name : $name.', '.$title;
    }
}
