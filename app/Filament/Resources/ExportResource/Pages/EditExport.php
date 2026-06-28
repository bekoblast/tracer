<?php

namespace App\Filament\Resources\ExportResource\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\ExportResource;
use App\Services\StockService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditExport extends EditRecord
{
    protected static string $resource = ExportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    /** Load existing container lines into the repeater. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['lines'] = $this->record->lines()->get()->map(fn ($l) => [
            'source_type' => $l->sourceable_type,
            'source_id' => $l->sourceable_id,
            'quantity' => $l->quantity,
            'serial' => $l->serial,
            'container_no' => $l->container_no,
            'seal_no' => $l->seal_no,
        ])->all();

        return $data;
    }

    /**
     * Replace-all strategy: release every existing line back to stock, then
     * re-allocate the submitted lines. Atomic — over-allocation rolls back.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $lines = $data['lines'] ?? [];
        unset($data['lines']);

        try {
            return DB::transaction(function () use ($record, $data, $lines) {
                $stock = app(StockService::class);

                foreach ($record->lines()->get() as $old) {
                    $stock->reverseReference($old);
                    $old->delete();
                }

                $record->update($data);

                foreach ($lines as $row) {
                    ExportResource::saveLine($record, $row);
                }

                return $record;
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
