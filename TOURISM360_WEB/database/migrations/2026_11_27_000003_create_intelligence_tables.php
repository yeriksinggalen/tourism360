<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->string('type', 50);
            $table->string('unit', 30);
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active');
            $table->timestamps();
            $table->index(['destination_id', 'status']);
        });

        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sensor_id')->constrained()->restrictOnDelete();
            $table->decimal('value', 14, 4);
            $table->dateTime('recorded_at');
            $table->timestamps();
            $table->index(['sensor_id', 'recorded_at']);
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sensor_id')->constrained()->restrictOnDelete();
            $table->enum('severity', ['warning', 'critical']);
            $table->enum('status', ['open', 'acknowledged', 'resolved'])->default('open');
            $table->timestamps();
            $table->index(['sensor_id', 'status', 'created_at']);
        });

        Schema::create('analytics_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('destination_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('metric', 80);
            $table->json('parameters_json');
            $table->json('result_json');
            $table->timestamps();
            $table->index(['destination_id', 'metric', 'created_at']);
        });

        Schema::create('ai_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('prompt_redacted')->nullable();
            $table->json('result_json')->nullable();
            $table->enum('status', ['pending', 'completed', 'fallback', 'failed'])->default('pending');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('dimension', 80);
            $table->decimal('score', 5, 2);
            $table->text('mitigation');
            $table->timestamps();
            $table->index(['destination_id', 'dimension', 'created_at']);
        });

        if (in_array(DB::getDriverName(), ['mariadb', 'mysql', 'pgsql'], true)) {
            DB::statement('ALTER TABLE risk_assessments ADD CONSTRAINT risk_assessments_valid_score CHECK (score BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('ai_requests');
        Schema::dropIfExists('analytics_runs');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('sensor_readings');
        Schema::dropIfExists('sensors');
    }
};
