<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Every change to a batch/process balance is recorded as a movement.
 * The sign convention: positive quantity adds stock, negative removes it.
 */
enum StockMovementType: string implements HasLabel
{
    case Intake = 'intake';            // +  raw batch received
    case ProcessIn = 'process_in';     // +  processed lot created
    case ProcessOut = 'process_out';   // -  raw consumed by a process
    case ExportOut = 'export_out';     // -  allocated to an export line
    case Reversal = 'reversal';        // +  released when an export/process is removed
    case Adjustment = 'adjustment';    // +/- manual correction

    public function getLabel(): string
    {
        return match ($this) {
            self::Intake => 'Intake',
            self::ProcessIn => 'Process (created)',
            self::ProcessOut => 'Process (consumed)',
            self::ExportOut => 'Export',
            self::Reversal => 'Reversal',
            self::Adjustment => 'Adjustment',
        };
    }
}
