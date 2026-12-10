<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destinations', function (Blueprint $table): void {
            $table->string('name_en')->nullable();
            $table->string('category_en', 80)->nullable();
            $table->string('province_en', 80)->nullable();
            $table->string('regency_en', 160)->nullable();
            $table->text('description_en')->nullable();
            $table->text('visit_notes_en')->nullable();
            $table->date('source_verified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table): void {
            $table->dropColumn([
                'name_en', 'category_en', 'province_en', 'regency_en',
                'description_en', 'visit_notes_en', 'source_verified_at',
            ]);
        });
    }
};
