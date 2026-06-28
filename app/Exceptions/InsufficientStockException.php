<?php

namespace App\Exceptions;

use App\Models\Batch;
use App\Models\Process;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Thrown when an operation would push a batch/process balance below zero.
 * This is the guard that makes the legacy negative-stock bug impossible.
 */
class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public Model $source,
        public string $available,
        public string $requested,
    ) {
        parent::__construct(sprintf(
            'Insufficient stock for %s "%s": tried to remove %s but only %s is available.',
            $source instanceof Batch ? 'batch' : ($source instanceof Process ? 'process' : class_basename($source)),
            $source->code ?? $source->getKey(),
            ltrim($requested, '-'),
            $available,
        ));
    }
}
