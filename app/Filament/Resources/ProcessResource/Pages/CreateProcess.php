<?php

namespace App\Filament\Resources\ProcessResource\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\ProcessResource;
use App\Services\StockService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateProcess extends CreateRecord
{
    protected static string $resource = ProcessResource::class;

    /**
     * Create the processed lot and atomically consume stock from its source
     * batch. If the batch can't cover it, nothing is saved and the user is told.
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return DB::transaction(function () use ($data) {
                /** @var \App\Models\Process $process */
                $process = static::getModel()::create($data);

                app(StockService::class)->applyProcess($process);

                return $process->refresh();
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
