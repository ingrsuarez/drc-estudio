<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('connector', 50); // labit, bejerman, tango, arca
            $table->string('name');
            $table->text('config'); // encrypted JSON
            $table->string('status', 20)->default('idle'); // idle, syncing, error, ok
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['client_id', 'connector', 'name']);
        });

        Schema::create('dashboard_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // financiero, impuestos
            $table->string('name');
            $table->string('description')->nullable();
            $table->json('layout')->nullable(); // widgets config
            $table->string('permission_name')->unique(); // dashboard.financiero.view
            $table->boolean('is_template')->default(true);
            $table->timestamps();
        });

        Schema::create('client_dashboards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('dashboard_definition_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->json('layout')->nullable(); // override of template
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['client_id', 'dashboard_definition_id']);
        });

        Schema::create('client_dashboard_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_dashboard_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'client_dashboard_id'], 'client_dashboard_entitlement_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_dashboard_entitlements');
        Schema::dropIfExists('client_dashboards');
        Schema::dropIfExists('dashboard_definitions');
        Schema::dropIfExists('client_connections');
    }
};
