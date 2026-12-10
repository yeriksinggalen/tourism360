<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('destination_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('meeting_no');
            $table->string('title');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['lecturer_id', 'status']);
        });

        Schema::create('datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->boolean('synthetic')->default(true);
            $table->json('payload_json');
            $table->timestamps();
            $table->unique(['case_id', 'version']);
        });

        Schema::create('scenarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->json('parameters_json');
            $table->timestamps();
            $table->unique(['dataset_id', 'name']);
        });

        Schema::create('simulation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scenario_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->json('inputs_json');
            $table->json('results_json');
            $table->timestamps();
            $table->index(['student_id', 'created_at']);
        });

        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simulation_run_id')->unique()->constrained()->restrictOnDelete();
            $table->text('problem')->nullable();
            $table->json('requirements_json')->nullable();
            $table->text('prototype_url')->nullable();
            $table->enum('status', ['draft', 'submitted', 'assessed'])->default('draft');
            $table->timestamps();
        });

        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->restrictOnDelete();
            $table->foreignId('lecturer_id')->constrained('users')->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->text('feedback');
            $table->timestamps();
            $table->unique(['submission_id', 'lecturer_id']);
        });

        Schema::create('roadmap_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('priority');
            $table->text('action');
            $table->date('target_date')->nullable();
            $table->timestamps();
            $table->index(['submission_id', 'priority']);
        });

        if (in_array(DB::getDriverName(), ['mariadb', 'mysql', 'pgsql'], true)) {
            DB::statement('ALTER TABLE assessments ADD CONSTRAINT assessments_valid_score CHECK (score BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roadmap_items');
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('submissions');
        Schema::dropIfExists('simulation_runs');
        Schema::dropIfExists('scenarios');
        Schema::dropIfExists('datasets');
        Schema::dropIfExists('cases');
    }
};
