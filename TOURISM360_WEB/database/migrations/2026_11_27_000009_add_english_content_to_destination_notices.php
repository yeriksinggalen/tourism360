<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destination_notices', function (Blueprint $table): void {
            $table->string('title_en', 140)->nullable()->after('title');
            $table->text('message_en')->nullable()->after('message');
        });
    }

    public function down(): void
    {
        Schema::table('destination_notices', function (Blueprint $table): void {
            $table->dropColumn(['title_en', 'message_en']);
        });
    }
};
