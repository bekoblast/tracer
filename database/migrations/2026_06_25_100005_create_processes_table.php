<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table) {
            $table->id();
            $table->string('code')->index();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();   // source raw batch
            $table->foreignId('product_id')->constrained()->restrictOnDelete(); // output grade
            $table->date('started_on');
            $table->date('ended_on')->nullable();
            $table->decimal('quantity', 16, 2)->default(0);          // produced qty
            $table->decimal('current_quantity', 16, 2)->default(0);  // cached remaining
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processes');
    }
};
