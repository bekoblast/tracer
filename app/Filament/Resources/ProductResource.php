<?php

namespace App\Filament\Resources;

use App\Enums\ProductGrade;
use App\Enums\ProductSpecies;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    use \App\Filament\Concerns\RestrictsDeletesToAdmins;

    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('code')
                ->required()
                ->maxLength(255)
                ->unique(ignoreRecord: true)
                ->helperText('Stage code prefix, e.g. HR, HC, TR.'),
            Forms\Components\Select::make('species')
                ->options(ProductSpecies::class)
                ->native(false),
            Forms\Components\Select::make('grade')
                ->options(ProductGrade::class)
                ->native(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->sortable()->badge(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('species')->badge()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('grade')->badge()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('batches_count')->counts('batches')->label('Batches')->sortable(),
                Tables\Columns\TextColumn::make('processes_count')->counts('processes')->label('Processes')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('species')->options(ProductSpecies::class),
                Tables\Filters\SelectFilter::make('grade')->options(ProductGrade::class),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('code');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
