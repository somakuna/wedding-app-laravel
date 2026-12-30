<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TableShape: string implements HasLabel
{
    case Round = 'round';
    case Rectangular = 'rectangular';

    public function getLabel(): string
    {
        return match ($this) {
            self::Round => 'Okrugli',
            self::Rectangular => 'Pravokutni',
        };
    }
}
