<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Export;
use App\Models\Process;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TraceController extends Controller
{
    /**
     * Render the full farm-to-container traceability for an export order.
     */
    public function show(Export $export)
    {
        $export->load([
            'customer',
            'lines.sourceable' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    Batch::class => ['vendor', 'product'],
                    Process::class => ['product', 'batch.vendor', 'batch.product'],
                ]);
            },
        ]);

        $traces = $export->lines->map(function ($line) {
            $source = $line->sourceable;
            $isProcess = $source instanceof Process;
            $rawBatch = $isProcess ? $source->batch : $source;

            return [
                'container' => $line->container_no,
                'seal' => $line->seal_no,
                'serial' => $line->serial,
                'quantity' => $line->quantity,
                'product' => $source->product?->name,
                'source_code' => $source->code,
                'source_kind' => $isProcess ? 'Processed lot' : 'Raw batch',
                'raw_code' => $rawBatch?->code,
                'truck' => $rawBatch?->truck_no,
                'vendor' => $rawBatch?->vendor?->name,
                'origin' => $rawBatch?->vendor?->origin,
                'harvest' => $rawBatch?->harvest_date,
            ];
        });

        return view('trace', compact('export', 'traces'));
    }
}
