<?php

namespace App\Filament\Widgets;

use App\Models\Export;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestExports extends BaseWidget
{
    protected static ?string $heading = 'Recent export orders';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(Export::query()->with('customer')->latest('ordered_on')->limit(5))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('po_number')->label('PO #')->badge(),
                Tables\Columns\TextColumn::make('customer.name')->label('Customer'),
                Tables\Columns\TextColumn::make('customer.location')->label('Destination')->badge(),
                Tables\Columns\TextColumn::make('shipped_on')->date(),
                Tables\Columns\TextColumn::make('lines_count')->counts('lines')->label('Containers'),
                Tables\Columns\TextColumn::make('lines_sum_quantity')->sum('lines', 'quantity')->label('Total')->numeric(2)->suffix(' kg'),
            ])
            ->actions([
                Tables\Actions\Action::make('trace')
                    ->label('Trace')
                    ->icon('heroicon-o-magnifying-glass')
                    ->url(fn (Export $record) => route('exports.trace', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
