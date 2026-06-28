<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->boolean('reconciled')->default(false)->after('status');
        });
        Schema::table('processes', function (Blueprint $table) {
            $table->boolean('reconciled')->default(false)->after('current_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('batches', fn (Blueprint $table) => $table->dropColumn('reconciled'));
        Schema::table('processes', fn (Blueprint $table) => $table->dropColumn('reconciled'));
    }
};
