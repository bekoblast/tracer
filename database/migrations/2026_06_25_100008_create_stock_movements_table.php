<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            // What stock changed: a Batch or a Process
            $table->string('sourceable_type');
            $table->unsignedBigInteger('sourceable_id');
            $table->string('type');                          // see App\Enums\StockMovementType
            $table->decimal('quantity', 16, 2);              // signed: + adds, - removes
            $table->decimal('balance_after', 16, 2)->nullable();
            // What caused it (optional): a Process or an ExportLine
            $table->nullableMorphs('reference');
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['sourceable_type', 'sourceable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
