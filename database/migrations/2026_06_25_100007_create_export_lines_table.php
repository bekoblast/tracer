<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('export_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('export_id')->constrained()->cascadeOnDelete();
            // Polymorphic source: a Batch OR a Process (replaces legacy type + batch_id)
            $table->string('sourceable_type');
            $table->unsignedBigInteger('sourceable_id');
            $table->string('serial')->nullable();
            $table->decimal('quantity', 16, 2);
            $table->string('container_no')->nullable();
            $table->string('seal_no')->nullable();
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->timestamps();

            $table->index(['sourceable_type', 'sourceable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_lines');
    }
};
