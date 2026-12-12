<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Money is integer baisa (1 OMR = 1000 baisa) and weight is grams, so no total
 * is ever the sum of rounded floats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20);
            $table->unsignedInteger('capacity');
            $table->timestamps();
        });

        Schema::create('varieties', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('price_baisa_per_kg');
            $table->timestamps();
        });

        Schema::create('seed_varieties', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('account_code', 20)->unique();
            $table->boolean('is_contracted')->default(false);
            $table->timestamps();
        });

        Schema::create('batch_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('variety_id')->constrained()->restrictOnDelete();
            $table->foreignId('seed_variety_id')->constrained()->restrictOnDelete();
            $table->string('seed_lot', 60);
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();
            $table->timestamp('sown_at');
            $table->unsignedInteger('plant_count');
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['zone_id', 'status']);
        });

        Schema::create('batch_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();
            $table->timestamp('from_at');
            $table->timestamp('to_at')->nullable();
        });

        Schema::create('batch_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('percent');

            $table->unique(['batch_id', 'client_id']);
        });

        Schema::create('batch_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('description');
            $table->string('actor', 60)->default('Operator');
            $table->timestamp('occurred_at');

            $table->index(['batch_id', 'occurred_at']);
        });

        Schema::create('harvest_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('harvested_at');
            $table->unsignedInteger('total_weight_g');
            $table->unsignedInteger('avg_head_weight_g');
            $table->string('grade', 2);
            $table->unsignedInteger('reject_count')->default(0);
            $table->string('reject_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->decimal('ec', 4, 2);
            $table->decimal('ph', 4, 2);
            $table->decimal('air_temp', 5, 2);
            $table->decimal('water_temp', 5, 2);
            $table->decimal('humidity', 5, 2);

            $table->unique(['zone_id', 'recorded_at']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 20);
            $table->decimal('value', 6, 2);
            $table->timestamp('opened_at');
            $table->timestamp('acknowledged_at')->nullable();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->date('delivery_date');
            $table->unsignedInteger('total_baisa');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variety_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('kg');
            $table->unsignedInteger('unit_price_baisa');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_baisa');
            $table->string('status', 20);
            $table->date('issued_at');
        });

        // The audit trail of who opened the demo. Not demo data: the nightly
        // reset must never touch it.
        Schema::create('demo_access_logs', function (Blueprint $table) {
            $table->id();
            $table->string('ip', 45);
            $table->string('user_agent', 500)->nullable();
            $table->string('path');
            $table->string('result', 20);
            $table->timestamp('created_at')->index();

            $table->index(['ip', 'result', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach ([
            'demo_access_logs', 'invoices', 'order_items', 'orders', 'alerts', 'sensor_readings',
            'harvest_records', 'batch_events', 'batch_allocations', 'batch_placements', 'batches',
            'batch_sequences', 'clients', 'seed_varieties', 'varieties', 'zones', 'farms',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
