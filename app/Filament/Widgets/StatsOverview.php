<?php

namespace App\Filament\Widgets;

use App\Enums\BatchStatus;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Export;
use App\Models\Process;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $stockOnHand = (float) Batch::sum('current_quantity') + (float) Process::sum('current_quantity');
        $readyToExport = (float) Batch::where('status', BatchStatus::Ready->value)->sum('current_quantity')
            + (float) Process::sum('current_quantity');

        return [
            Stat::make('Stock on hand', number_format($stockOnHand, 0).' kg')
                ->description('Raw + processed remaining')
                ->color('primary')
                ->icon('heroicon-o-cube'),
            Stat::make('Ready to export', number_format($readyToExport, 0).' kg')
                ->description('Cleaned lots + ready batches')
                ->color('success')
                ->icon('heroicon-o-check-badge'),
            Stat::make('Export orders', Export::count())
                ->description('All shipments')
                ->color('info')
                ->icon('heroicon-o-paper-airplane'),
            Stat::make('Raw batches', Batch::count())->icon('heroicon-o-inbox-arrow-down'),
            Stat::make('Processed lots', Process::count())->icon('heroicon-o-cog-6-tooth'),
            Stat::make('Customers', Customer::count())->icon('heroicon-o-globe-alt'),
        ];
    }
}
