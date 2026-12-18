<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const POLIS = [
        [
            'name' => 'Poli Anak',
            'slug' => 'anak',
            'description' => 'Perawatan si kecil dengan penuh perhatian, mulai dari pemeriksaan rutin hingga konsultasi tumbuh kembang.',
        ],
        [
            'name' => 'Poli Penyakit Dalam',
            'slug' => 'penyakit-dalam',
            'description' => 'Konsultasi kesehatan untuk dewasa dan pemeriksaan menyeluruh.',
        ],
        [
            'name' => 'Poli Gigi',
            'slug' => 'gigi',
            'description' => 'Perawatan gigi dan mulut dengan nyaman bersama dokter gigi kami.',
        ],
        [
            'name' => 'Poli Umum',
            'slug' => 'umum',
            'description' => 'Layanan pemeriksaan awal dan konsultasi untuk berbagai keluhan kesehatan.',
        ],
    ];

    public function up(): void
    {
        $now = now();

        DB::table('polis')->insertOrIgnore(array_map(
            fn (array $poli): array => [...$poli, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            self::POLIS,
        ));
    }

    public function down(): void
    {
        foreach (self::POLIS as $poli) {
            $poliId = DB::table('polis')->where('slug', $poli['slug'])->value('id');

            if ($poliId === null) {
                continue;
            }

            $isInUse = DB::table('antrians')->where('poli_id', $poliId)->exists()
                || DB::table('poli_user')->where('poli_id', $poliId)->exists()
                || DB::table('dokters')->where('poli_id', $poliId)->exists()
                || DB::table('jadwal_poli')->where('poli_id', $poliId)->exists();

            if (! $isInUse) {
                DB::table('polis')->where('id', $poliId)->delete();
            }
        }
    }
};
