<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProcessResource\Pages;
use App\Models\Process;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProcessResource extends Resource
{
    use \App\Filament\Concerns\RestrictsDeletesToAdmins;

    protected static ?string $model = Process::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'processed lot';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->required()
                ->maxLength(255)
                ->helperText('Processed-lot code, e.g. HCOB007/19.'),
            Forms\Components\Select::make('batch_id')
                ->label('Source raw batch')
                ->relationship('batch', 'code', fn ($query) => $query->where('current_quantity', '>', 0))
                ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} ({$record->current_quantity} kg available)")
                ->required()
                ->searchable()
                ->preload()
                ->disabled(fn (string $operation) => $operation === 'edit'),
            Forms\Components\Select::make('product_id')
                ->label('Output product / grade')
                ->relationship('product', 'name')
                ->required()
                ->searchable()
                ->preload(),
            Forms\Components\DatePicker::make('started_on')
                ->required()
                ->default(now())
                ->native(false),
            Forms\Components\DatePicker::make('ended_on')
                ->native(false),
            Forms\Components\TextInput::make('quantity')
                ->numeric()
                ->required()
                ->minValue(0)
                ->suffix('kg')
                ->disabled(fn (string $operation) => $operation === 'edit')
                ->dehydrated(fn (string $operation) => $operation === 'create')
                ->helperText(fn (string $operation) => $operation === 'edit'
                    ? 'Locked after creation.'
                    : 'Consumed from the source batch; cannot exceed available stock.'),
            Forms\Components\Placeholder::make('current_quantity')
                ->label('Current quantity (remaining)')
                ->content(fn (?Process $record) => $record ? $record->current_quantity.' kg' : '—')
                ->visible(fn (string $operation) => $operation === 'edit'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable()->badge(),
                Tables\Columns\TextColumn::make('batch.code')->label('Source batch')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('product.name')->label('Grade')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('started_on')->date()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('ended_on')->date()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('quantity')->numeric(2)->suffix(' kg')->alignEnd()->sortable(),
                Tables\Columns\TextColumn::make('current_quantity')
                    ->label('Remaining')
                    ->numeric(2)
                    ->suffix(' kg')
                    ->alignEnd()
                    ->sortable()
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : 'success'),
                Tables\Columns\IconColumn::make('reconciled')
                    ->label('Adj.')
                    ->tooltip('Negative legacy balance was manually reconciled to zero')
                    ->boolean()
                    ->trueIcon('heroicon-o-wrench-screwdriver')
                    ->falseIcon('')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product')->relationship('product', 'name'),
                Tables\Filters\TernaryFilter::make('reconciled')->label('Reconciled (legacy fix)'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('forwardTrace')
                    ->label('Where did it go?')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->color('gray')
                    ->url(fn (Process $record) => route('processes.forward-trace', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (Process $record, Tables\Actions\DeleteAction $action) {
                        if ($record->exportLines()->exists()) {
                            Notification::make()
                                ->danger()
                                ->title('Cannot delete')
                                ->body('This processed lot has been exported. Remove it from the export order first.')
                                ->send();
                            $action->cancel();
                        }
                        // Stock reversal is handled by ProcessObserver::deleting.
                    }),
            ])
            ->defaultSort('started_on', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProcesses::route('/'),
            'create' => Pages\CreateProcess::route('/create'),
            'edit' => Pages\EditProcess::route('/{record}/edit'),
        ];
    }
}
