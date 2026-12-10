<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destination_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('destination_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 140);
            $table->string('category', 32);
            $table->string('severity', 16)->default('info');
            $table->text('message');
            $table->string('source_label', 120)->nullable();
            $table->text('source_url')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['destination_id', 'is_published', 'starts_at', 'ends_at'], 'destination_notice_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destination_notices');
    }
};
