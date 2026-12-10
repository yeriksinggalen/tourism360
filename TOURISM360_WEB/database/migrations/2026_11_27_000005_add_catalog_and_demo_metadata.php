<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        DB::table('users')->where('email', 'like', 'sandbox-%@tourism360.example')->update(['is_demo' => true]);

        Schema::table('destinations', function (Blueprint $table) {
            $table->string('regency', 160)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('official_url', 2048)->nullable();
            $table->text('visit_notes')->nullable();
            $table->json('travel_references')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            $table->dropColumn(['regency', 'timezone', 'official_url', 'visit_notes', 'travel_references']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }
};
