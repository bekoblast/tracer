<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\ExportLine;
use App\Models\Process;

class ForwardTraceController extends Controller
{
    /**
     * Forward trace for a raw batch: it can reach customers two ways —
     * shipped directly, or via a processed lot derived from it.
     */
    public function batch(Batch $batch)
    {
        $batch->load([
            'product', 'vendor',
            'exportLines.export.customer',
            'processes.exportLines.export.customer',
        ]);

        $destinations = collect();

        foreach ($batch->exportLines as $line) {
            $destinations->push($this->row('Shipped directly', $line));
        }
        foreach ($batch->processes as $process) {
            foreach ($process->exportLines as $line) {
                $destinations->push($this->row('Via processed lot '.$process->code, $line));
            }
        }

        $subject = [
            'kind' => 'Raw batch',
            'code' => $batch->code,
            'product' => $batch->product?->name,
            'vendor' => $batch->vendor?->name,
            'origin' => $batch->vendor?->origin,
            'truck' => $batch->truck_no,
            'harvest' => $batch->harvest_date,
            'quantity' => $batch->quantity,
            'remaining' => $batch->current_quantity,
            'source_batch' => null,
        ];

        return view('forward-trace', [
            'subject' => $subject,
            'destinations' => $destinations->filter()->sortBy('shipped')->values(),
        ]);
    }

    /**
     * Forward trace for a processed lot: which customers received it.
     */
    public function process(Process $process)
    {
        $process->load(['product', 'batch.vendor', 'exportLines.export.customer']);

        $destinations = collect();
        foreach ($process->exportLines as $line) {
            $destinations->push($this->row('Shipped directly', $line));
        }

        $subject = [
            'kind' => 'Processed lot',
            'code' => $process->code,
            'product' => $process->product?->name,
            'vendor' => $process->batch?->vendor?->name,
            'origin' => $process->batch?->vendor?->origin,
            'truck' => $process->batch?->truck_no,
            'harvest' => $process->batch?->harvest_date,
            'quantity' => $process->quantity,
            'remaining' => $process->current_quantity,
            'source_batch' => $process->batch?->code,
        ];

        return view('forward-trace', [
            'subject' => $subject,
            'destinations' => $destinations->filter()->sortBy('shipped')->values(),
        ]);
    }

    /**
     * Normalise one export line into a destination row. Returns null when the
     * line belongs to a cancelled (soft-deleted) export.
     */
    private function row(string $path, ExportLine $line): ?array
    {
        $export = $line->export;
        if (! $export) {
            return null;
        }

        return [
            'path' => $path,
            'po' => $export->po_number,
            'customer' => $export->customer?->name,
            'location' => $export->customer?->location,
            'container' => $line->container_no,
            'seal' => $line->seal_no,
            'serial' => $line->serial,
            'quantity' => $line->quantity,
            'shipped' => $export->shipped_on,
            'export_id' => $export->id,
        ];
    }
}
