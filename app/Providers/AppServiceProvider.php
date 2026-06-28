<?php

namespace App\Providers;

use App\Models\Batch;
use App\Models\ExportLine;
use App\Models\Process;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Store clean aliases in *_type columns (sourceable / reference).
        Relation::enforceMorphMap([
            'batch' => Batch::class,
            'process' => Process::class,
            'export_line' => ExportLine::class,
        ]);
    }
}
