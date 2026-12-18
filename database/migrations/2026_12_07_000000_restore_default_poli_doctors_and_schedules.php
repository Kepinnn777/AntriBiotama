<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const DOCTORS = [
        'anak' => [
            'name' => 'dr. Aditya Pratama',
            'specialty' => 'Sp.A',
            'days' => [1, 2, 3, 4, 5],
            'start' => '08:00:00',
            'end' => '14:00:00',
        ],
        'penyakit-dalam' => [
            'name' => 'dr. Maya Kusuma',
            'specialty' => 'Sp.PD',
            'days' => [1, 2, 3, 4, 5, 6],
            'start' => '09:00:00',
            'end' => '15:00:00',
        ],
        'gigi' => [
            'name' => 'drg. Nabila Putri',
            'specialty' => null,
            'days' => [1, 2, 3, 4, 5],
            'start' => '09:00:00',
            'end' => '15:00:00',
        ],
        'umum' => [
            'name' => 'dr. Rizky Ramadhan',
            'specialty' => null,
            'days' => [1, 2, 3, 4, 5, 6],
            'start' => '08:00:00',
            'end' => '14:00:00',
        ],
    ];

    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (self::DOCTORS as $slug => $data) {
                $poliId = DB::table('polis')->where('slug', $slug)->value('id');

                if ($poliId === null) {
                    continue;
                }

                $hasExistingData = DB::table('dokters')->where('poli_id', $poliId)->exists()
                    || DB::table('jadwal_poli')->where('poli_id', $poliId)->exists();

                if ($hasExistingData) {
                    continue;
                }

                $now = now();
                $dokterId = DB::table('dokters')->insertGetId([
                    'poli_id' => $poliId,
                    'name' => $data['name'],
                    'specialty' => $data['specialty'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('jadwal_poli')->insert(array_map(
                    fn (int $hari): array => [
                        'poli_id' => $poliId,
                        'dokter_id' => $dokterId,
                        'hari' => $hari,
                        'jam_mulai' => $data['start'],
                        'jam_selesai' => $data['end'],
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    $data['days'],
                ));
            }
        });
    }

    public function down(): void
    {
        // Keep migrated clinic data intact if this migration is rolled back.
    }
};
