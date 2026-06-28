<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExportResource\Pages;
use App\Models\Batch;
use App\Models\Export;
use App\Models\ExportLine;
use App\Models\Process;
use App\Services\StockService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ExportResource extends Resource
{
    use \App\Filament\Concerns\RestrictsDeletesToAdmins;

    protected static ?string $model = Export::class;

    protected static ?string $navigationIcon = 'heroicon-o-paper-airplane';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'po_number';

    protected static ?string $modelLabel = 'export order';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Order details')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('customer_id')
                        ->relationship('customer', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\DatePicker::make('ordered_on')
                        ->required()
                        ->default(now())
                        ->native(false),
                    Forms\Components\DatePicker::make('shipped_on')
                        ->native(false),
                    Forms\Components\TextInput::make('po_number')->label('Purchase Order #')->maxLength(255),
                    Forms\Components\TextInput::make('coa_number')->label('Certificate of Analysis #')->maxLength(255),
                    Forms\Components\TextInput::make('bol_number')->label('Bill of Lading #')->maxLength(255),
                ]),
            Forms\Components\Section::make('Containers')
                ->description('Each line is one container drawing from a raw batch or processed lot. Stock is checked when you save.')
                ->schema([
                    Forms\Components\Repeater::make('lines')
                        ->label('Container lines')
                        ->columns(3)
                        ->required()
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Add container line')
                        ->schema([
                            Forms\Components\Select::make('source_type')
                                ->label('Source')
                                ->options(['batch' => 'Raw batch', 'process' => 'Processed lot'])
                                ->required()
                                ->live()
                                ->afterStateUpdated(fn (Set $set) => $set('source_id', null)),
                            Forms\Components\Select::make('source_id')
                                ->label('Code')
                                ->required()
                                ->searchable()
                                ->options(fn (Get $get) => static::sourceOptions($get('source_type'), $get('source_id')))
                                ->helperText('Available quantity shown in brackets.'),
                            Forms\Components\TextInput::make('quantity')
                                ->numeric()
                                ->required()
                                ->minValue(0.01)
                                ->suffix('kg'),
                            Forms\Components\TextInput::make('serial')->maxLength(255),
                            Forms\Components\TextInput::make('container_no')->label('Container #')->maxLength(255),
                            Forms\Components\TextInput::make('seal_no')->label('Seal #')->maxLength(255),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('po_number')->label('PO #')->searchable()->sortable()->badge(),
                Tables\Columns\TextColumn::make('customer.name')->label('Customer')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('customer.location')->label('Destination')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('shipped_on')->date()->sortable(),
                Tables\Columns\TextColumn::make('lines_count')->counts('lines')->label('Containers')->sortable(),
                Tables\Columns\TextColumn::make('lines_sum_quantity')->sum('lines', 'quantity')->label('Total')->numeric(2)->suffix(' kg')->alignEnd(),
                Tables\Columns\TextColumn::make('coa_number')->label('COA')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('bol_number')->label('BOL')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('ordered_on')->date()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('customer')->relationship('customer', 'name'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('trace')
                    ->label('Trace')
                    ->icon('heroicon-o-magnifying-glass')
                    ->color('gray')
                    ->url(fn (Export $record) => route('exports.trace', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('ordered_on', 'desc');
    }

    /**
     * Options for the per-line source select. Always includes the currently
     * selected record (even at zero stock) so existing lines display on edit.
     */
    public static function sourceOptions(?string $type, $includeId = null): array
    {
        $model = match ($type) {
            'batch' => Batch::class,
            'process' => Process::class,
            default => null,
        };

        if (! $model) {
            return [];
        }

        return $model::query()
            ->where(function ($q) use ($includeId) {
                $q->where('current_quantity', '>', 0);
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('code')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->id => "{$r->code} ({$r->current_quantity} kg)"])
            ->all();
    }

    /**
     * Persist one container line and allocate its stock through the ledger.
     * Throws InsufficientStockException if the source can't cover it.
     */
    public static function saveLine(Export $export, array $row): ExportLine
    {
        $line = new ExportLine([
            'export_id' => $export->id,
            'sourceable_type' => $row['source_type'],
            'sourceable_id' => $row['source_id'],
            'serial' => $row['serial'] ?? null,
            'quantity' => $row['quantity'],
            'container_no' => $row['container_no'] ?? null,
            'seal_no' => $row['seal_no'] ?? null,
        ]);
        $line->save();

        app(StockService::class)->applyExportLine($line);

        return $line;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExports::route('/'),
            'create' => Pages\CreateExport::route('/create'),
            'edit' => Pages\EditExport::route('/{record}/edit'),
        ];
    }
}
