<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('destinations')
            ->where('slug', 'bromo')
            ->where('regency', 'Kawasan Bromo Tengger Semeru')
            ->update([
                'regency' => 'Taman nasional mencakup Kabupaten Malang, Lumajang, Pasuruan, dan Probolinggo',
                'updated_at' => now(),
            ]);

        DB::table('destinations')
            ->where('slug', 'danau-toba')
            ->where('regency', 'Kawasan Danau Toba')
            ->update([
                'regency' => 'Parapat, Kabupaten Simalungun',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('destinations')
            ->where('slug', 'bromo')
            ->where('regency', 'Taman nasional mencakup Kabupaten Malang, Lumajang, Pasuruan, dan Probolinggo')
            ->update([
                'regency' => 'Kawasan Bromo Tengger Semeru',
                'updated_at' => now(),
            ]);

        DB::table('destinations')
            ->where('slug', 'danau-toba')
            ->where('regency', 'Parapat, Kabupaten Simalungun')
            ->update([
                'regency' => 'Kawasan Danau Toba',
                'updated_at' => now(),
            ]);
    }
};
