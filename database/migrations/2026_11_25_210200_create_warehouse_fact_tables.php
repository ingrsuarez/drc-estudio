<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fact_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('source', 50);
            $table->string('external_id');
            $table->string('document_type', 50)->nullable();
            $table->string('number')->nullable();
            $table->date('issued_on');
            $table->decimal('total', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->string('currency', 3)->default('ARS');
            $table->string('counterparty_name')->nullable();
            $table->string('counterparty_tax_id', 20)->nullable();
            $table->string('status', 30)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'source', 'external_id']);
            $table->index(['client_id', 'issued_on']);
        });

        Schema::create('fact_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('source', 50);
            $table->string('external_id');
            $table->date('collected_on');
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('currency', 3)->default('ARS');
            $table->string('method')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'source', 'external_id']);
            $table->index(['client_id', 'collected_on']);
        });

        Schema::create('fact_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('source', 50);
            $table->string('external_id');
            $table->date('paid_on');
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('currency', 3)->default('ARS');
            $table->string('method')->nullable();
            $table->string('counterparty_name')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'source', 'external_id']);
            $table->index(['client_id', 'paid_on']);
        });

        Schema::create('fact_bank_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('source', 50);
            $table->string('external_id');
            $table->date('moved_on');
            $table->string('account_name')->nullable();
            $table->string('description')->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->string('currency', 3)->default('ARS');
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'source', 'external_id']);
            $table->index(['client_id', 'moved_on']);
        });

        Schema::create('fact_tax_obligations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('source', 50);
            $table->string('external_id');
            $table->string('tax_code');
            $table->string('period', 10)->nullable(); // MMYYYY or YYYY-MM
            $table->date('due_on')->nullable();
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('status', 30)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'source', 'external_id']);
            $table->index(['client_id', 'tax_code', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fact_tax_obligations');
        Schema::dropIfExists('fact_bank_movements');
        Schema::dropIfExists('fact_payments');
        Schema::dropIfExists('fact_collections');
        Schema::dropIfExists('fact_invoices');
    }
};
