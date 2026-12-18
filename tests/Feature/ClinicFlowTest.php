<?php

namespace Tests\Feature;

use App\Models\Antrian;
use App\Models\Dokter;
use App\Models\JadwalPoli;
use App\Models\Poli;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_queue_is_persisted_and_not_duplicated_for_the_same_day(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 06:00:00', 'Asia/Jakarta'));
        $patient = User::factory()->create();
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Persistensi',
            'slug' => 'anak-persistensi',
            'description' => 'Layanan anak.',
            'is_active' => true,
        ]);
        $this->addPracticeSchedule($poli, [1]);

        $firstResponse = $this->actingAs($patient)->post(route('antrian.store', $poli));
        $firstResponse->assertRedirect(route('antrian.show', Antrian::query()->first()));

        $this->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->first()));

        $this->assertDatabaseCount('antrians', 1);
        $this->assertDatabaseHas('antrians', [
            'user_id' => $patient->id,
            'poli_id' => $poli->id,
            'nomor' => 1,
            'status' => 'menunggu',
        ]);
        $this->assertSame(today()->toDateString(), Antrian::query()->firstOrFail()->tanggal->toDateString());
    }

    public function test_patient_can_take_queue_at_any_time_on_a_practice_day(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 23:30:00', 'Asia/Jakarta'));
        $patient = User::factory()->create();
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Fleksibel',
            'slug' => 'anak-fleksibel',
            'is_active' => true,
        ]);
        $this->addPracticeSchedule($poli, [1]);

        $this->actingAs($patient)
            ->get(route('poli.show', 'anak-fleksibel'))
            ->assertOk()
            ->assertSee('Pemesanan dibuka pukul 06.00–10.00 WIB, maksimal 15 pasien per poli per hari.')
            ->assertSee('Ambil nomor antrean');

        $this->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->first()));

        $this->assertDatabaseCount('antrians', 1);
    }

    public function test_patient_can_take_queue_on_a_day_without_practice_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 11:00:00', 'Asia/Jakarta'));
        $patient = User::factory()->create();
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Sabtu',
            'slug' => 'anak-sabtu',
            'is_active' => true,
        ]);
        $this->addPracticeSchedule($poli, [1]);

        $this->actingAs($patient)
            ->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->first()));

        $this->assertDatabaseCount('antrians', 1);
    }

    public function test_booking_allows_the_fifteenth_queue_but_rejects_the_sixteenth(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Kuota',
            'slug' => 'anak-kuota',
            'is_active' => true,
        ]);
        $this->addPracticeSchedule($poli, [1]);

        for ($number = 1; $number < 15; $number++) {
            Antrian::query()->create([
                'poli_id' => $poli->id,
                'nama_pasien' => 'Pasien '.$number,
                'tanggal' => today(),
                'nomor' => $number,
            ]);
        }

        $fifteenthPatient = User::factory()->create();
        $this->actingAs($fifteenthPatient)
            ->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->latest('id')->first()));

        $sixteenthPatient = User::factory()->create();
        $this->actingAs($sixteenthPatient)
            ->from(route('poli.show', 'anak-kuota'))
            ->post(route('antrian.store', $poli))
            ->assertSessionHasErrors('schedule');

        $this->assertDatabaseCount('antrians', 15);

        $this->get(route('poli.show', 'anak-kuota'))
            ->assertOk()
            ->assertSee('Penuh')
            ->assertDontSee('Ambil nomor antrean');
    }

    public function test_canceled_queue_is_recorded_and_its_number_is_not_reused(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Pembatalan',
            'slug' => 'anak-pembatalan',
            'is_active' => true,
        ]);
        $this->addPracticeSchedule($poli, [1]);
        $firstPatient = User::factory()->create();
        $firstQueue = Antrian::query()->create([
            'poli_id' => $poli->id,
            'user_id' => $firstPatient->id,
            'nama_pasien' => $firstPatient->name,
            'tanggal' => today(),
            'nomor' => 1,
        ]);

        $secondPatient = User::factory()->create();
        $this->actingAs($secondPatient)
            ->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->where('nomor', 2)->first()));

        $this->actingAs($firstPatient)
            ->post(route('antrian.cancel', $firstQueue))
            ->assertRedirect(route('antrian.show', $firstQueue));

        $this->assertDatabaseHas('antrians', [
            'id' => $firstQueue->id,
            'nomor' => 1,
            'status' => 'dibatalkan',
        ]);
        $this->get(route('antrian.show', $firstQueue))
            ->assertOk()
            ->assertSee('Antrean dibatalkan')
            ->assertDontSee('Batalkan antrean')
            ->assertDontSee('Unduh tiket')
            ->assertDontSee('Cetak tiket');

        $this->get(route('antrian.download', $firstQueue))
            ->assertForbidden();

        $this->post(route('antrian.store', $poli))
            ->assertRedirect(route('antrian.show', Antrian::query()->where('nomor', 3)->first()));

        $this->assertDatabaseHas('antrians', [
            'poli_id' => $poli->id,
            'nomor' => 3,
            'status' => 'menunggu',
        ]);

        $head = User::factory()->create(['role' => 'kepala_poli']);
        $head->polis()->attach($poli);
        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dibatalkan');

        $this->patch(route('antrian.update', $firstQueue), ['status' => 'menunggu'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('antrians', [
            'id' => $firstQueue->id,
            'status' => 'dibatalkan',
        ]);
    }

    public function test_patient_cannot_cancel_another_patients_queue_or_a_called_queue(): void
    {
        $owner = User::factory()->create();
        $otherPatient = User::factory()->create();
        $poli = Poli::query()->create(['name' => 'Poli Umum Cancel', 'slug' => 'umum-cancel']);
        $queue = Antrian::query()->create([
            'poli_id' => $poli->id,
            'user_id' => $owner->id,
            'nama_pasien' => $owner->name,
            'tanggal' => today(),
            'nomor' => 1,
        ]);

        $this->actingAs($otherPatient)
            ->post(route('antrian.cancel', $queue))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('antrian.show', $queue))
            ->assertOk();
        $queue->update(['status' => 'dipanggil']);

        $this->post(route('antrian.cancel', $queue))
            ->assertSessionHasErrors('queue');

        $this->assertDatabaseHas('antrians', [
            'id' => $queue->id,
            'status' => 'dipanggil',
        ]);

        $this->get(route('antrian.show', $queue))
            ->assertOk()
            ->assertSee('Cetak tiket')
            ->assertSee('Unduh tiket');
        $this->get(route('antrian.download', $queue))->assertOk();
    }

    public function test_completed_ticket_cannot_be_printed_or_downloaded(): void
    {
        $owner = User::factory()->create();
        $poli = Poli::query()->create(['name' => 'Poli Selesai', 'slug' => 'poli-selesai']);
        $queue = Antrian::query()->create([
            'poli_id' => $poli->id,
            'user_id' => $owner->id,
            'nama_pasien' => $owner->name,
            'tanggal' => today(),
            'nomor' => 1,
            'status' => 'selesai',
            'waktu_selesai' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('antrian.show', $queue))
            ->assertOk()
            ->assertSee('ANTREAN SELESAI')
            ->assertSee('Tiket ini tidak dapat dicetak atau diunduh kembali.')
            ->assertSee('ticket-completed-print-message', false)
            ->assertDontSee('Cetak tiket')
            ->assertDontSee('Unduh tiket');

        $this->get(route('antrian.download', $queue))->assertForbidden();
    }

    public function test_patients_cannot_view_another_patients_ticket(): void
    {
        $owner = User::factory()->create();
        $otherPatient = User::factory()->create();
        $poli = Poli::query()->create(['name' => 'Poli Umum Flow', 'slug' => 'umum-flow']);
        $queue = Antrian::query()->create([
            'poli_id' => $poli->id,
            'user_id' => $owner->id,
            'nama_pasien' => $owner->name,
            'tanggal' => today(),
            'nomor' => 1,
            'status' => 'menunggu',
        ]);

        $this->actingAs($otherPatient)
            ->get(route('antrian.show', $queue))
            ->assertForbidden();

        $this->get(route('antrian.status', $queue))
            ->assertForbidden();
    }

    public function test_kepala_poli_can_update_only_queues_for_assigned_poli(): void
    {
        $manager = User::factory()->create(['role' => 'kepala_poli']);
        $patient = User::factory()->create();
        $assignedPoli = Poli::query()->create(['name' => 'Poli Gigi Flow', 'slug' => 'gigi-flow']);
        $otherPoli = Poli::query()->create(['name' => 'Poli Anak Flow', 'slug' => 'anak-flow']);
        $manager->polis()->attach($assignedPoli);
        $queue = Antrian::query()->create([
            'poli_id' => $assignedPoli->id,
            'user_id' => $patient->id,
            'nama_pasien' => 'Pasien Contoh',
            'tanggal' => today(),
            'nomor' => 1,
        ]);
        $otherQueue = Antrian::query()->create([
            'poli_id' => $otherPoli->id,
            'nama_pasien' => 'Pasien Lain',
            'tanggal' => today(),
            'nomor' => 1,
        ]);

        $this->actingAs($manager)
            ->patch(route('antrian.update', $queue), ['status' => 'dipanggil'])
            ->assertRedirect();
        $this->assertDatabaseHas('antrians', ['id' => $queue->id, 'status' => 'dipanggil']);

        $response = $this->actingAs($patient)
            ->get(route('antrian.status', $queue))
            ->assertOk()
            ->assertJson(['status' => 'dipanggil']);

        $this->assertStringContainsString(
            'no-store',
            $response->headers->get('Cache-Control', '')
        );
        $this->get(route('antrian.show', $queue))
            ->assertOk()
            ->assertSee('status-dipanggil')
            ->assertSee('Dipanggil');

        $this->actingAs($manager)
            ->patch(route('antrian.update', $otherQueue), ['status' => 'selesai'])
            ->assertForbidden();
        $this->assertDatabaseHas('antrians', ['id' => $otherQueue->id, 'status' => 'menunggu']);
    }

    public function test_admin_can_create_poli_and_patients_cannot_access_admin_routes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create();
        $existingScheduleCount = JadwalPoli::query()->count();

        $this->actingAs($admin)
            ->post(route('admin.poli.store'), [
                'name' => 'Poli Kulit',
                'description' => 'Layanan kulit.',
                'dokter' => [
                    'name' => 'Dokter Poli Kulit',
                    'specialty' => 'Kulit',
                    'phone' => '08123456789',
                ],
                'jadwal' => [
                    'hari' => 'Senin-Jumat',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '14:00',
                ],
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('polis', ['name' => 'Poli Kulit', 'slug' => 'poli-kulit']);
        $poli = Poli::query()->where('slug', 'poli-kulit')->firstOrFail();
        $doctor = Dokter::query()->where('poli_id', $poli->id)->firstOrFail();
        $this->assertSame('Dokter Poli Kulit', $doctor->name);
        $this->assertSame('Kulit', $doctor->specialty);
        $this->assertSame('08123456789', $doctor->phone);
        $this->assertSame($existingScheduleCount + 5, JadwalPoli::query()->count());
        $this->assertDatabaseHas('jadwal_poli', [
            'poli_id' => $poli->id,
            'dokter_id' => $doctor->id,
            'hari' => 1,
        ]);
        $this->assertDatabaseHas('jadwal_poli', [
            'poli_id' => $poli->id,
            'dokter_id' => $doctor->id,
            'hari' => 5,
        ]);
        $mondaySchedule = $poli->jadwal()->where('hari', 1)->firstOrFail();
        $fridaySchedule = $poli->jadwal()->where('hari', 5)->firstOrFail();
        $this->assertSame('08:00', substr($mondaySchedule->jam_mulai, 0, 5));
        $this->assertSame('14:00', substr($mondaySchedule->jam_selesai, 0, 5));
        $this->assertSame('08:00', substr($fridaySchedule->jam_mulai, 0, 5));
        $this->assertSame('14:00', substr($fridaySchedule->jam_selesai, 0, 5));

        $this->actingAs($patient)
            ->post(route('admin.poli.store'), ['name' => 'Poli Mata'])
            ->assertForbidden();
    }

    public function test_admin_cannot_create_poli_with_duplicate_days_or_invalid_time_ranges(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existingDoctorCount = Dokter::query()->count();
        $existingScheduleCount = JadwalPoli::query()->count();
        $validData = [
            'name' => 'Poli Jadwal Tidak Valid',
            'dokter' => ['name' => 'Dokter Validasi'],
            'jadwal' => [
                'hari' => 'Senin-Jumat, Rabu',
                'jam_mulai' => '08:00',
                'jam_selesai' => '14:00',
            ],
        ];

        $this->actingAs($admin)
            ->post(route('admin.poli.store'), $validData)
            ->assertSessionHasErrors('jadwal.hari');

        $validData['name'] = 'Poli Jam Tidak Valid';
        $validData['jadwal'] = ['hari' => 'Selasa', 'jam_mulai' => '14:00', 'jam_selesai' => '08:00'];

        $this->post(route('admin.poli.store'), $validData)
            ->assertSessionHasErrors('jadwal.jam_selesai');

        $validData['name'] = 'Poli Rentang Hari Tidak Valid';
        $validData['jadwal'] = ['hari' => 'Minggu-Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '14:00'];

        $this->post(route('admin.poli.store'), $validData)
            ->assertSessionHasErrors('jadwal.hari');

        $validData['name'] = 'Poli Tanpa Hari';
        $validData['jadwal'] = ['hari' => '', 'jam_mulai' => '08:00', 'jam_selesai' => '14:00'];

        $this->post(route('admin.poli.store'), $validData)
            ->assertSessionHasErrors('jadwal.hari');

        $this->assertDatabaseMissing('polis', ['name' => 'Poli Jadwal Tidak Valid']);
        $this->assertDatabaseMissing('polis', ['name' => 'Poli Jam Tidak Valid']);
        $this->assertDatabaseMissing('polis', ['name' => 'Poli Rentang Hari Tidak Valid']);
        $this->assertDatabaseMissing('polis', ['name' => 'Poli Tanpa Hari']);
        $this->assertSame($existingDoctorCount, Dokter::query()->count());
        $this->assertSame($existingScheduleCount, JadwalPoli::query()->count());
    }

    public function test_default_poli_doctors_and_schedules_are_restored_from_previous_dashboard_data(): void
    {
        $patient = User::factory()->create(['role' => 'pasien']);
        $dashboard = $this->actingAs($patient)->get(route('dashboard'));

        $dashboard->assertOk()
            ->assertSee('dr. Aditya Pratama')
            ->assertSee('dr. Maya Kusuma')
            ->assertSee('drg. Nabila Putri')
            ->assertSee('dr. Rizky Ramadhan')
            ->assertSee('Senin–Jumat · 08.00–14.00')
            ->assertSee('Senin–Sabtu · 09.00–15.00')
            ->assertDontSee('Selasa · 08.00–14.00');

        $poli = Poli::query()->where('slug', 'anak')->firstOrFail();
        $doctor = $poli->dokters()->where('name', 'dr. Aditya Pratama')->firstOrFail();
        $this->assertSame('Sp.A', $doctor->specialty);
        $this->assertSame([1, 2, 3, 4, 5], $doctor->jadwal()
            ->orderBy('hari')
            ->get()
            ->map(fn (JadwalPoli $jadwal): int => (int) $jadwal->hari)
            ->all());
    }

    public function test_patient_dashboard_and_poli_detail_use_database_doctors_and_schedules(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 08:00:00', 'Asia/Jakarta'));
        $patient = User::factory()->create(['role' => 'pasien']);
        $poli = Poli::query()->create([
            'name' => 'Poli Anak Database',
            'slug' => 'anak-database',
            'is_active' => true,
        ]);
        $firstDoctor = $poli->dokters()->create([
            'name' => 'Dokter Database Satu',
            'specialty' => 'Anak',
            'is_active' => true,
        ]);
        $secondDoctor = $poli->dokters()->create([
            'name' => 'Dokter Database Dua',
            'specialty' => 'Tumbuh Kembang',
            'is_active' => true,
        ]);
        $otherPoli = Poli::query()->create([
            'name' => 'Poli Lain Database',
            'slug' => 'lain-database',
            'is_active' => true,
        ]);
        $otherDoctor = $otherPoli->dokters()->create([
            'name' => 'Dokter Poli Lain',
            'is_active' => true,
        ]);

        foreach ([
            [$poli, $firstDoctor, 1, '08:00', '14:00'],
            [$poli, $firstDoctor, 5, '09:00', '13:00'],
            [$poli, $secondDoctor, 3, '10:00', '16:00'],
            [$otherPoli, $otherDoctor, 4, '07:00', '11:00'],
        ] as [$schedulePoli, $doctor, $day, $start, $end]) {
            $schedulePoli->jadwal()->create([
                'dokter_id' => $doctor->id,
                'hari' => $day,
                'jam_mulai' => $start,
                'jam_selesai' => $end,
                'is_active' => true,
            ]);
        }

        $dashboard = $this->actingAs($patient)->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee('Dokter Database Satu')
            ->assertSee('Dokter Database Dua')
            ->assertSee('Senin · 08.00–14.00')
            ->assertSee('Rabu · 10.00–16.00');
        $dashboard->assertSee(str_pad((string) Poli::query()->where('is_active', true)->count(), 2, '0', STR_PAD_LEFT).' layanan tersedia');
        $dashboard->assertViewHas('polyclinics', function (array $clinics) use ($poli, $otherPoli): bool {
            $target = collect($clinics)->firstWhere('id', $poli->id);
            $other = collect($clinics)->firstWhere('id', $otherPoli->id);
            $firstDoctor = collect($target['doctors'])->firstWhere('name', 'Dokter Database Satu');
            $secondDoctor = collect($target['doctors'])->firstWhere('name', 'Dokter Database Dua');

            return $target['status'] === 'Buka'
                && $firstDoctor['schedules'][0] === ['day' => 'Senin', 'start' => '08:00', 'end' => '14:00']
                && $firstDoctor['schedules'][1] === ['day' => 'Jumat', 'start' => '09:00', 'end' => '13:00']
                && $secondDoctor['schedules'][0] === ['day' => 'Rabu', 'start' => '10:00', 'end' => '16:00']
                && $other['doctors'][0]['name'] === 'Dokter Poli Lain'
                && $other['status'] === 'Tutup';
        });

        $this->get(route('poli.show', ['slug' => $poli->slug]))
            ->assertOk()
            ->assertSee('Dokter Database Satu')
            ->assertSee('Dokter Database Dua')
            ->assertSee('Senin · 08.00–14.00')
            ->assertSee('Jumat · 09.00–13.00')
            ->assertSee('Rabu · 10.00–16.00')
            ->assertDontSee('Dokter Poli Lain')
            ->assertDontSee('dr. Aditya Pratama');
    }

    public function test_admin_user_search_matches_name_username_email_and_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create([
            'name' => 'AdminSearch Name',
            'username' => 'uniquesearchuser',
            'email' => 'search.user@example.test',
            'role' => 'kepala_poli',
        ]);

        foreach (['adminsearch name', 'uniquesearchuser', 'search.user@example.test', 'kepala poli'] as $term) {
            $this->actingAs($admin)
                ->get(route('dashboard', ['user_search' => $term]))
                ->assertOk()
                ->assertDontSee('Pagination Navigation')
                ->assertViewHas('users', fn ($users): bool => $users->pluck('id')->all() === [$manager->id]);
        }
    }

    public function test_admin_patient_search_matches_name_nik_and_whatsapp_number(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $patient = User::factory()->create([
            'name' => 'Nama Pasien Search',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
        ]);
        User::factory()->create(['name' => 'Pasien Tidak Cocok']);

        foreach (['nama pasien search', '1234567890123456', '081234567890'] as $term) {
            $this->actingAs($admin)
                ->get(route('dashboard', ['patient_search' => $term]))
                ->assertOk()
                ->assertViewHas('patients', fn ($patients): bool => $patients->pluck('id')->all() === [$patient->id]);
        }
    }

    public function test_admin_poli_search_matches_name_and_description(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $poli = Poli::query()->create([
            'name' => 'Poli Search Target',
            'slug' => 'poli-search-target',
            'description' => 'Deskripsi khusus pencarian.',
        ]);
        Poli::query()->create(['name' => 'Poli Search Lain', 'slug' => 'poli-search-lain']);

        foreach (['poli search target', 'deskripsi khusus pencarian'] as $term) {
            $this->actingAs($admin)
                ->get(route('dashboard', ['poli_search' => $term]))
                ->assertOk()
                ->assertViewHas('polis', fn ($polis): bool => $polis->pluck('id')->all() === [$poli->id]);
        }
    }

    public function test_admin_searches_work_independently_and_show_empty_results(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create([
            'name' => 'Manager Search Match',
            'username' => 'manager-search-match',
            'role' => 'kepala_poli',
        ]);
        $patient = User::factory()->create([
            'name' => 'Patient Search Match',
            'nik' => '6543210987654321',
        ]);
        $poli = Poli::query()->create([
            'name' => 'Poli Independent Match',
            'slug' => 'poli-independent-match',
            'description' => 'Independent description match',
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard', [
                'user_search' => 'manager-search-match',
                'patient_search' => '6543210987654321',
                'poli_search' => 'independent description match',
            ]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->pluck('id')->all() === [$manager->id])
            ->assertViewHas('patients', fn ($patients): bool => $patients->pluck('id')->all() === [$patient->id])
            ->assertViewHas('polis', fn ($polis): bool => $polis->pluck('id')->all() === [$poli->id])
            ->assertSee('name="patient_search" value="6543210987654321"', false)
            ->assertSee('name="poli_search" value="independent description match"', false);

        $this->get(route('dashboard', [
            'user_search' => 'no-user-match',
            'patient_search' => 'no-patient-match',
            'poli_search' => 'no-poli-match',
        ]))
            ->assertOk()
            ->assertSeeText('Data tidak ditemukan')
            ->assertViewHas('users', fn ($users): bool => $users->isEmpty())
            ->assertViewHas('patients', fn ($patients): bool => $patients->isEmpty())
            ->assertViewHas('polis', fn ($polis): bool => $polis->isEmpty());

        $this->get(route('dashboard', [
            'user_search' => '',
            'patient_search' => '',
            'poli_search' => '',
        ]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->count() === 3)
            ->assertViewHas('patients', fn ($patients): bool => $patients->count() === 1)
            ->assertViewHas('polis', fn ($polis): bool => $polis->contains('id', $poli->id));
    }

    public function test_admin_tables_paginate_independently_and_keep_search_queries(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        for ($number = 1; $number <= 11; $number++) {
            User::factory()->create([
                'name' => 'Pagination Patient '.$number,
                'role' => 'pasien',
            ]);
            Poli::query()->create([
                'name' => 'Pagination Poli '.$number,
                'slug' => 'pagination-poli-'.$number,
            ]);
        }

        $searches = [
            'user_search' => 'Pagination Patient',
            'patient_search' => 'Pagination Patient',
            'poli_search' => 'Pagination Poli',
        ];

        $this->actingAs($admin)
            ->get(route('dashboard', [...$searches, 'user_page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->currentPage() === 2
                && $users->count() === 1
                && $users->total() === 11
                && str_contains($users->url(1), 'patient_search=Pagination')
                && str_contains($users->url(1), 'poli_search=Pagination'))
            ->assertViewHas('patients', fn ($patients): bool => $patients->currentPage() === 1
                && $patients->count() === 10
                && $patients->total() === 11)
            ->assertViewHas('polis', fn ($polis): bool => $polis->currentPage() === 1
                && $polis->count() === 10
                && $polis->total() === 11)
            ->assertSee('Menampilkan 11–11 dari 11 data')
            ->assertSee('Pagination Navigation')
            ->assertDontSee('name="user_page"', false)
            ->assertDontSee('name="patient_page"', false)
            ->assertDontSee('name="poli_page"', false);

        $this->get(route('dashboard', [...$searches, 'user_page' => 2, 'patient_page' => 2, 'poli_page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->currentPage() === 2
                && $users->count() === 1
                && str_contains($users->url(1), 'patient_page=2')
                && str_contains($users->url(1), 'poli_page=2'))
            ->assertViewHas('patients', fn ($patients): bool => $patients->currentPage() === 2
                && $patients->count() === 1
                && str_contains($patients->url(1), 'user_page=2')
                && str_contains($patients->url(1), 'poli_page=2'))
            ->assertViewHas('polis', fn ($polis): bool => $polis->currentPage() === 2
                && $polis->count() === 1
                && str_contains($polis->url(1), 'user_page=2')
                && str_contains($polis->url(1), 'patient_page=2'));
    }

    public function test_dashboard_renders_the_correct_flow_for_each_role(): void
    {
        $patient = User::factory()->create(['role' => 'pasien']);
        $this->actingAs($patient)->get(route('dashboard'))->assertOk()->assertViewIs('dashboard');

        $head = User::factory()->create(['role' => 'kepala_poli']);
        $this->actingAs($head)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.kepala-poli')
            ->assertSee('Cetak Laporan')
            ->assertSee(route('kepala-poli.laporan'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.admin')
            ->assertSee('type="text" name="jadwal[hari]"', false)
            ->assertSee('type="time" name="jadwal[jam_mulai]"', false)
            ->assertSee('type="time" name="jadwal[jam_selesai]"', false)
            ->assertDontSee('Tambah Jadwal');
    }

    private function addPracticeSchedule(Poli $poli, array $days): void
    {
        $doctor = $poli->dokters()->create([
            'name' => 'Dokter '.$poli->name,
            'is_active' => true,
        ]);

        foreach ($days as $day) {
            $poli->jadwal()->create([
                'dokter_id' => $doctor->id,
                'hari' => $day,
                'jam_mulai' => '08:00',
                'jam_selesai' => '14:00',
                'is_active' => true,
            ]);
        }
    }

    public function test_kepala_poli_report_defaults_to_today_when_opened_from_dashboard(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));
        $head = User::factory()->create(['role' => 'kepala_poli']);
        $poli = Poli::query()->create(['name' => 'Poli Laporan Default', 'slug' => 'default-laporan']);
        $head->polis()->attach($poli);

        $this->actingAs($head)
            ->get(route('kepala-poli.laporan'))
            ->assertOk()
            ->assertViewIs('dashboard.laporan-antrian')
            ->assertSee('Harian, 30-11-2026')
            ->assertSee('Poli Laporan Default');
    }

    public function test_kepala_poli_report_shows_daily_queue_data_and_statistics_for_assigned_poli(): void
    {
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));
        $head = User::factory()->create(['role' => 'kepala_poli']);
        $assignedPoli = Poli::query()->create(['name' => 'Poli Laporan Gigi', 'slug' => 'gigi-laporan']);
        $otherPoli = Poli::query()->create(['name' => 'Poli Laporan Anak', 'slug' => 'anak-laporan']);
        $head->polis()->attach($assignedPoli);

        Antrian::query()->create([
            'poli_id' => $assignedPoli->id,
            'nama_pasien' => 'Pasien Menunggu',
            'tanggal' => '2026-11-30',
            'nomor' => 1,
            'status' => 'menunggu',
        ]);
        Antrian::query()->create([
            'poli_id' => $assignedPoli->id,
            'nama_pasien' => 'Pasien Selesai',
            'tanggal' => '2026-11-30',
            'nomor' => 2,
            'status' => 'selesai',
            'waktu_dipanggil' => '2026-11-30 08:15:00',
            'waktu_selesai' => '2026-11-30 08:45:00',
        ]);
        Antrian::query()->create([
            'poli_id' => $assignedPoli->id,
            'nama_pasien' => 'Pasien Dipanggil',
            'tanggal' => '2026-11-30',
            'nomor' => 3,
            'status' => 'dipanggil',
        ]);
        Antrian::query()->create([
            'poli_id' => $assignedPoli->id,
            'nama_pasien' => 'Pasien Dibatalkan',
            'tanggal' => '2026-11-30',
            'nomor' => 4,
            'status' => 'dibatalkan',
        ]);
        Antrian::query()->create([
            'poli_id' => $otherPoli->id,
            'nama_pasien' => 'Pasien Poli Lain',
            'tanggal' => '2026-11-30',
            'nomor' => 1,
        ]);

        $response = $this->actingAs($head)->get(route('kepala-poli.laporan', [
            'periode' => 'harian',
            'tanggal' => '2026-11-30',
            'poli_id' => $assignedPoli->id,
        ]));

        $response->assertOk()
            ->assertViewIs('dashboard.laporan-antrian')
            ->assertSee('LAPORAN ANTRIAN KLINIK BIOTAMA')
            ->assertSee('Poli Laporan Gigi')
            ->assertSee('Pasien Menunggu')
            ->assertSee('Pasien Selesai')
            ->assertSee('Pasien Dipanggil')
            ->assertSee('Pasien Dibatalkan')
            ->assertSee('08:15')
            ->assertSee('08:45')
            ->assertDontSee('Pasien Poli Lain')
            ->assertViewHas('statistics', fn (array $statistics): bool => $statistics === [
                'total' => 4,
                'selesai' => 1,
                'menunggu' => 1,
                'dipanggil' => 1,
            ]);
    }

    public function test_kepala_poli_monthly_report_filters_by_month_and_year(): void
    {
        $head = User::factory()->create(['role' => 'kepala_poli']);
        $poli = Poli::query()->create(['name' => 'Poli Laporan Umum', 'slug' => 'umum-laporan']);
        $head->polis()->attach($poli);

        Antrian::query()->create([
            'poli_id' => $poli->id,
            'nama_pasien' => 'Pasien November',
            'tanggal' => '2026-11-30',
            'nomor' => 1,
        ]);
        Antrian::query()->create([
            'poli_id' => $poli->id,
            'nama_pasien' => 'Pasien Desember',
            'tanggal' => '2026-12-01',
            'nomor' => 1,
        ]);

        $this->actingAs($head)
            ->get(route('kepala-poli.laporan', [
                'periode' => 'bulanan',
                'bulan' => 12,
                'tahun' => 2026,
                'poli_id' => $poli->id,
            ]))
            ->assertOk()
            ->assertSee('Pasien Desember')
            ->assertDontSee('Pasien November');
    }

    public function test_only_kepala_poli_can_view_reports_and_cannot_select_an_unassigned_poli(): void
    {
        $head = User::factory()->create(['role' => 'kepala_poli']);
        $assignedPoli = Poli::query()->create(['name' => 'Poli Laporan Milik', 'slug' => 'milik-laporan']);
        $otherPoli = Poli::query()->create(['name' => 'Poli Laporan Bukan', 'slug' => 'bukan-laporan']);
        $head->polis()->attach($assignedPoli);

        $this->actingAs($head)
            ->get(route('kepala-poli.laporan', ['poli_id' => $otherPoli->id]))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'pasien']))
            ->get(route('kepala-poli.laporan'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('kepala-poli.laporan'))
            ->assertForbidden();

        $this->actingAs($head)
            ->get(route('kepala-poli.laporan', ['periode' => 'harian', 'tanggal' => '30-11-2026']))
            ->assertSessionHasErrors('tanggal');

        $this->get(route('kepala-poli.laporan', [
            'periode' => 'bulanan',
            'bulan' => 13,
            'tahun' => 2026,
        ]))
            ->assertSessionHasErrors('bulan');
    }
}
