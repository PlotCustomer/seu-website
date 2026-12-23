<?php

namespace App\Support;

final class ContentTypes
{
    public const MARK_SHEET = 'mark_sheet';

    public const PRESS_RELEASE = 'press_release';

    public const PROFILE = 'profile';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [self::MARK_SHEET, self::PRESS_RELEASE, self::PROFILE];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::MARK_SHEET => 'Mark Sheet',
            self::PRESS_RELEASE => 'Press Release',
            self::PROFILE => 'Profile',
        ];
    }

    public static function label(string $type): string
    {
        return self::labels()[$type] ?? ucfirst(str_replace('_', ' ', $type));
    }
}
