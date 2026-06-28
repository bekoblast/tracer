<?php

namespace App\Filament\Resources;

use App\Enums\BatchStatus;
use App\Filament\Resources\BatchResource\Pages;
use App\Models\Batch;
use App\Services\StockService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class BatchResource extends Resource
{
    use \App\Filament\Concerns\RestrictsDeletesToAdmins;

    protected static ?string $model = Batch::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?string $modelLabel = 'raw batch';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->required()
                ->maxLength(255)
                ->helperText('Stage code, e.g. HR001/19.'),
            Forms\Components\Select::make('product_id')
                ->relationship('product', 'name')
                ->required()
                ->searchable()
                ->preload(),
            Forms\Components\Select::make('vendor_id')
                ->relationship('vendor', 'name')
                ->required()
                ->searchable()
                ->preload(),
            Forms\Components\DatePicker::make('harvest_date')
                ->native(false),
            Forms\Components\DatePicker::make('received_date')
                ->required()
                ->default(now())
                ->native(false),
            Forms\Components\TextInput::make('truck_no')
                ->maxLength(255),
            Forms\Components\TextInput::make('quantity')
                ->numeric()
                ->required()
                ->minValue(0)
                ->suffix('kg')
                // Stock is ledger-driven: set once at intake, then immutable here.
                ->disabled(fn (string $operation) => $operation === 'edit')
                ->dehydrated(fn (string $operation) => $operation === 'create')
                ->helperText(fn (string $operation) => $operation === 'edit'
                    ? 'Locked. Use the "Adjust stock" action to correct quantities.'
                    : 'Initial quantity received. Recorded as a stock intake.'),
            Forms\Components\Placeholder::make('current_quantity')
                ->label('Current quantity (remaining)')
                ->content(fn (?Batch $record) => $record ? $record->current_quantity.' kg' : '—')
                ->visible(fn (string $operation) => $operation === 'edit'),
            Forms\Components\Select::make('status')
                ->options(BatchStatus::class)
                ->default(BatchStatus::Raw)
                ->required()
                ->native(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable()->badge(),
                Tables\Columns\TextColumn::make('product.name')->label('Product')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('vendor.name')->label('Vendor')->searchable()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('vendor.origin')->label('Origin')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('harvest_date')->date()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('quantity')->numeric(2)->sortable()->suffix(' kg')->alignEnd(),
                Tables\Columns\TextColumn::make('current_quantity')
                    ->label('Remaining')
                    ->numeric(2)
                    ->suffix(' kg')
                    ->alignEnd()
                    ->sortable()
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),
                Tables\Columns\IconColumn::make('reconciled')
                    ->label('Adj.')
                    ->tooltip('Negative legacy balance was manually reconciled to zero')
                    ->boolean()
                    ->trueIcon('heroicon-o-wrench-screwdriver')
                    ->falseIcon('')
                    ->sortable(),
                Tables\Columns\TextColumn::make('received_date')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product')->relationship('product', 'name'),
                Tables\Filters\SelectFilter::make('vendor')->relationship('vendor', 'name'),
                Tables\Filters\SelectFilter::make('status')->options(BatchStatus::class),
                Tables\Filters\TernaryFilter::make('reconciled')->label('Reconciled (legacy fix)'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('forwardTrace')
                    ->label('Where did it go?')
                    ->icon('heroicon-o-arrow-trending-up')
                    ->color('gray')
                    ->url(fn (Batch $record) => route('batches.forward-trace', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('adjust')
                    ->label('Adjust stock')
                    ->icon('heroicon-o-scale')
                    ->color('warning')
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->numeric()
                            ->required()
                            ->helperText('Positive to add, negative to remove.'),
                        Forms\Components\TextInput::make('note')->maxLength(255),
                    ])
                    ->action(function (Batch $record, array $data) {
                        try {
                            app(StockService::class)->adjust($record, (string) $data['amount'], $data['note'] ?? null);
                            Notification::make()->success()->title('Stock adjusted')->send();
                        } catch (\App\Exceptions\InsufficientStockException $e) {
                            Notification::make()->danger()->title('Adjustment rejected')->body($e->getMessage())->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('received_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBatches::route('/'),
            'create' => Pages\CreateBatch::route('/create'),
            'edit' => Pages\EditBatch::route('/{record}/edit'),
        ];
    }
}
