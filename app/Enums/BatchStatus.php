<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum BatchStatus: string implements HasLabel, HasColor
{
    case Raw = 'raw';       // received, not yet processed/ready to export
    case Ready = 'ready';   // ready to export as-is (legacy "output")

    public function getLabel(): string
    {
        return match ($this) {
            self::Raw => 'Raw',
            self::Ready => 'Ready to export',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Raw => 'gray',
            self::Ready => 'success',
        };
    }
}
