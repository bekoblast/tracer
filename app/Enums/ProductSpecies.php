<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductSpecies: string implements HasLabel
{
    case Hashab = 'hashab';   // Acacia senegal
    case Talha = 'talha';     // Acacia seyal

    public function getLabel(): string
    {
        return match ($this) {
            self::Hashab => 'Hashab (Acacia senegal)',
            self::Talha => 'Talha (Acacia seyal)',
        };
    }
}
