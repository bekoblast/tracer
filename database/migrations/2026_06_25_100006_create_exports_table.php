<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('ordered_on');
            $table->date('shipped_on')->nullable();
            $table->string('po_number')->nullable();    // Purchase Order
            $table->string('coa_number')->nullable();   // Certificate of Analysis
            $table->string('bol_number')->nullable();   // Bill of Lading
            $table->unsignedBigInteger('legacy_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exports');
    }
};
