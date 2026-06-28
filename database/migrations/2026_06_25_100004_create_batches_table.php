<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('code')->index();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->date('harvest_date')->nullable();
            $table->date('received_date');
            $table->string('truck_no')->nullable();
            $table->decimal('quantity', 16, 2)->default(0);          // original intake qty
            $table->decimal('current_quantity', 16, 2)->default(0);  // cached remaining (= sum of movements)
            $table->string('status')->default('raw');                // raw | ready
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};
