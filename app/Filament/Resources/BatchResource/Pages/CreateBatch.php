<?php

namespace App\Filament\Resources\BatchResource\Pages;

use App\Filament\Resources\BatchResource;
use App\Services\StockService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateBatch extends CreateRecord
{
    protected static string $resource = BatchResource::class;

    /**
     * Create the batch and record its initial quantity as a stock intake,
     * so current_quantity is driven by the ledger from the start.
     */
    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            /** @var \App\Models\Batch $batch */
            $batch = static::getModel()::create($data);

            app(StockService::class)->intake($batch, $batch->quantity);

            return $batch->refresh();
        });
    }
}
