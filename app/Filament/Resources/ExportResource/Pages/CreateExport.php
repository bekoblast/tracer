<?php

namespace App\Filament\Resources\ExportResource\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\ExportResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateExport extends CreateRecord
{
    protected static string $resource = ExportResource::class;

    /**
     * Create the export header and all container lines atomically, allocating
     * stock per line. If any line over-allocates, nothing is saved.
     */
    protected function handleRecordCreation(array $data): Model
    {
        $lines = $data['lines'] ?? [];
        unset($data['lines']);

        try {
            return DB::transaction(function () use ($data, $lines) {
                /** @var \App\Models\Export $export */
                $export = static::getModel()::create($data);

                foreach ($lines as $row) {
                    ExportResource::saveLine($export, $row);
                }

                return $export;
            });
        } catch (InsufficientStockException $e) {
            Notification::make()
                ->danger()
                ->title('Not enough stock')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            $this->halt();
        }
    }
}
