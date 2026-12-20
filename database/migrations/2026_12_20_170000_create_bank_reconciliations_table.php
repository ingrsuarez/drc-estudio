<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fact_bank_movement_id')->constrained('fact_bank_movements')->cascadeOnDelete();
            $table->string('match_type', 20);
            $table->unsignedBigInteger('match_id');
            $table->timestamps();

            $table->unique('fact_bank_movement_id');
            $table->unique(['match_type', 'match_id']);
            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliations');
    }
};
