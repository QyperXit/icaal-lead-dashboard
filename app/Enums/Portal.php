<?php

namespace App\Enums;

enum Portal: string
{
    case Management = 'management';
    case Installer = 'installer';

    public function label(): string
    {
        return match ($this) {
            self::Management => 'Management',
            self::Installer => 'Installer',
        };
    }
}
