<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductGrade: string implements HasLabel
{
    case Raw = 'raw';
    case Clean = 'clean';
    case Dust = 'dust';
    case Kibbled = 'kibbled';
    case Lost = 'lost';

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }
}
