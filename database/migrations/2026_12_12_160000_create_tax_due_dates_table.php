<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_due_dates', function (Blueprint $table) {
            $table->id();
            $table->string('authority', 20);
            $table->unsignedTinyInteger('cuit_ending');
            $table->date('due_on');
            $table->string('title');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_due_dates');
    }
};
