<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\ExportLine;
use App\Models\Process;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The single source of truth for changing stock.
 *
 * Every change runs in a transaction, locks the affected row, writes an
 * immutable stock_movements ledger entry, updates the cached
 * current_quantity, and (unless importing history) refuses to go negative.
 */
class StockService
{
    private const SCALE = 2;

    /** Record raw intake of a batch (always positive, no guard). */
    public function intake(Model $source, string|float $quantity, ?string $note = null): StockMovement
    {
        return $this->apply(
            $source,
            StockMovementType::Intake,
            $this->abs($quantity),
            reference: null,
            note: $note ?? 'Raw intake',
            guard: false,
        );
    }

    /**
     * A process consumes from its source batch and creates processed stock.
     * Throws InsufficientStockException if the source batch can't cover it.
     */
    public function applyProcess(Process $process): void
    {
        DB::transaction(function () use ($process) {
            $qty = (string) $process->quantity;

            $this->apply(
                $process->batch,
                StockMovementType::ProcessOut,
                $this->negate($qty),
                reference: $process,
                note: 'Consumed by process '.$process->code,
                guard: true,
            );

            $this->apply(
                $process,
                StockMovementType::ProcessIn,
                $this->abs($qty),
                reference: $process,
                note: 'Produced by process '.$process->code,
                guard: false,
            );
        });
    }

    /** Allocate an export line's quantity from its source batch/process. */
    public function applyExportLine(ExportLine $line): StockMovement
    {
        return $this->apply(
            $line->sourceable,
            StockMovementType::ExportOut,
            $this->negate((string) $line->quantity),
            reference: $line,
            note: 'Exported on order #'.$line->export_id,
            guard: true,
        );
    }

    /**
     * Reverse every non-reversal movement caused by a reference (a Process
     * being deleted, or an ExportLine being removed), restoring stock.
     */
    public function reverseReference(Model $reference, ?string $note = null): void
    {
        DB::transaction(function () use ($reference, $note) {
            $movements = StockMovement::query()
                ->where('reference_type', $reference->getMorphClass())
                ->where('reference_id', $reference->getKey())
                ->where('type', '!=', StockMovementType::Reversal->value)
                ->get();

            foreach ($movements as $movement) {
                $this->apply(
                    $movement->sourceable,
                    StockMovementType::Reversal,
                    // True sign-flip: a -250 allocation reverses to +250.
                    bcmul((string) $movement->quantity, '-1', self::SCALE),
                    reference: $reference,
                    note: $note ?? 'Reversal of '.$movement->type->value,
                    guard: false,
                );
            }
        });
    }

    /** Manual correction. Positive adds, negative removes (guarded). */
    public function adjust(Model $source, string|float $signedQuantity, ?string $note = null): StockMovement
    {
        return $this->apply(
            $source,
            StockMovementType::Adjustment,
            $this->scale((string) $signedQuantity),
            reference: null,
            note: $note ?? 'Manual adjustment',
            guard: true,
        );
    }

    /**
     * The single low-level primitive. Locks the source row, validates,
     * writes the ledger entry and updates the cached balance.
     */
    public function apply(
        Model $source,
        StockMovementType $type,
        string $signedQuantity,
        ?Model $reference,
        ?string $note,
        bool $guard,
    ): StockMovement {
        return DB::transaction(function () use ($source, $type, $signedQuantity, $reference, $note, $guard) {
            // Lock the live row to serialise concurrent allocations.
            $locked = $source->newQuery()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();

            $current = $this->scale((string) $locked->current_quantity);
            $newBalance = bcadd($current, $signedQuantity, self::SCALE);

            if ($guard && bccomp($newBalance, '0', self::SCALE) < 0) {
                throw new InsufficientStockException($source, $current, $signedQuantity);
            }

            $movement = new StockMovement([
                'type' => $type,
                'quantity' => $signedQuantity,
                'balance_after' => $newBalance,
                'note' => $note,
                'user_id' => Auth::id(),
            ]);
            $movement->sourceable()->associate($source);

            if ($reference) {
                $movement->reference()->associate($reference);
            }

            $movement->save();

            $source->forceFill(['current_quantity' => $newBalance])->saveQuietly();

            return $movement;
        });
    }

    private function scale(string $value): string
    {
        return bcadd($value, '0', self::SCALE);
    }

    private function abs(string|float $value): string
    {
        $v = $this->scale((string) $value);

        return bccomp($v, '0', self::SCALE) < 0 ? bcmul($v, '-1', self::SCALE) : $v;
    }

    private function negate(string|float $value): string
    {
        return bcmul($this->abs($value), '-1', self::SCALE);
    }
}
