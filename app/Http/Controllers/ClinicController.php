<?php

namespace App\Http\Controllers;

use App\Models\Antrian;
use App\Models\Dokter;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClinicController extends Controller
{
    private const DAILY_QUEUE_LIMIT = 15;

    private const PRACTICE_DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    private const CLINIC_PRESENTATION = [
        'anak' => [
            'eyebrow' => 'Kesehatan anak',
            'icon' => 'child',
            'color' => 'mint',
        ],
        'penyakit-dalam' => [
            'eyebrow' => 'Kesehatan dewasa',
            'icon' => 'stethoscope',
            'color' => 'blue',
        ],
        'gigi' => [
            'eyebrow' => 'Kesehatan gigi',
            'icon' => 'tooth',
            'color' => 'pink',
        ],
        'umum' => [
            'eyebrow' => 'Layanan umum',
            'icon' => 'plus',
            'color' => 'orange',
        ],
    ];

    public function dashboard(Request $request): View
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            $validatedSearches = $request->validate([
                'user_search' => ['nullable', 'string', 'max:255'],
                'patient_search' => ['nullable', 'string', 'max:255'],
                'poli_search' => ['nullable', 'string', 'max:255'],
            ]);
            $userSearch = trim($validatedSearches['user_search'] ?? '');
            $patientSearch = trim($validatedSearches['patient_search'] ?? '');
            $poliSearch = trim($validatedSearches['poli_search'] ?? '');

            $usersQuery = User::query()->with('polis')->orderBy('name');

            if ($userSearch !== '') {
                $pattern = '%'.$userSearch.'%';
                $rolePattern = '%'.str_replace(' ', '_', $userSearch).'%';
                $usersQuery->where(fn (Builder $query) => $query
                    ->where('name', 'like', $pattern)
                    ->orWhere('username', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('role', 'like', $rolePattern));
            }

            $patientsQuery = User::query()->where('role', 'pasien')->orderBy('name');

            if ($patientSearch !== '') {
                $pattern = '%'.$patientSearch.'%';
                $patientsQuery->where(fn (Builder $query) => $query
                    ->where('name', 'like', $pattern)
                    ->orWhere('nik', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern));
            }

            $polisQuery = Poli::query()->withCount('antrians')->orderBy('name');

            if ($poliSearch !== '') {
                $pattern = '%'.$poliSearch.'%';
                $polisQuery->where(fn (Builder $query) => $query
                    ->where('name', 'like', $pattern)
                    ->orWhere('description', 'like', $pattern));
            }

            return view('dashboard.admin', [
                'users' => $usersQuery->paginate(10, ['*'], 'user_page')->withQueryString(),
                'patients' => $patientsQuery->paginate(10, ['*'], 'patient_page')->withQueryString(),
                'polis' => $polisQuery->paginate(10, ['*'], 'poli_page')->withQueryString(),
                'allPolis' => Poli::query()->select(['id', 'name'])->orderBy('name')->get(),
                'searches' => [
                    'user_search' => $userSearch,
                    'patient_search' => $patientSearch,
                    'poli_search' => $poliSearch,
                ],
            ]);
        }

        if ($user->role === 'kepala_poli') {
            $polis = $user->polis()->with(['antrians' => fn ($query) => $query
                ->whereDate('tanggal', today())
                ->orderBy('nomor')])->get();

            return view('dashboard.kepala-poli', compact('polis'));
        }

        $polyclinics = Poli::query()
            ->where('is_active', true)
            ->with(['dokters' => fn ($query) => $query
                ->where('is_active', true)
                ->with(['jadwal' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('hari')
                    ->orderBy('jam_mulai')])])
            ->orderBy('name')
            ->get()
            ->map(fn (Poli $poli) => $this->presentClinic($poli))
            ->all();

        $todayQueue = Antrian::query()
            ->with('poli')
            ->where('user_id', $user->id)
            ->whereDate('tanggal', today())
            ->where('status', '!=', 'dibatalkan')
            ->latest('id')
            ->first();

        return view('dashboard', compact('polyclinics', 'todayQueue'));
    }

    public function queueReport(Request $request): View
    {
        $user = auth()->user();
        abort_unless($user->role === 'kepala_poli', 403);

        if (! $request->query->has('periode')) {
            $request->merge(['periode' => 'harian']);

            if (! $request->query->has('tanggal')) {
                $request->merge(['tanggal' => today()->toDateString()]);
            }
        }

        $period = $request->input('periode');
        $validated = $request->validate([
            'periode' => ['required', Rule::in(['harian', 'bulanan'])],
            'tanggal' => [Rule::requiredIf($period === 'harian'), 'nullable', 'date_format:Y-m-d'],
            'bulan' => [Rule::requiredIf($period === 'bulanan'), 'nullable', 'integer', 'between:1,12'],
            'tahun' => [Rule::requiredIf($period === 'bulanan'), 'nullable', 'integer', 'between:1000,9999'],
            'poli_id' => ['nullable', 'integer'],
        ]);

        $polis = $user->polis()->orderBy('name')->get();
        $poliId = $validated['poli_id'] ?? $polis->first()?->id;
        $poli = null;
        $antrians = collect();

        if ($poliId !== null) {
            $poli = $polis->firstWhere('id', (int) $poliId);
            abort_unless($poli instanceof Poli, 403);

            $query = $poli->antrians()
                ->with('user')
                ->orderBy('tanggal')
                ->orderBy('nomor');

            if ($validated['periode'] === 'harian') {
                $query->whereDate('tanggal', $validated['tanggal']);
            } else {
                $query->whereYear('tanggal', $validated['tahun'])
                    ->whereMonth('tanggal', $validated['bulan']);
            }

            $antrians = $query->get();
        }

        $filters = [
            'periode' => $validated['periode'],
            'tanggal' => $validated['tanggal'] ?? today()->toDateString(),
            'bulan' => $validated['bulan'] ?? today()->month,
            'tahun' => $validated['tahun'] ?? today()->year,
            'poli_id' => $poli?->id,
        ];
        $periodLabel = $filters['periode'] === 'harian'
            ? 'Harian, '.Carbon::parse($filters['tanggal'])->format('d-m-Y')
            : \sprintf('Bulanan, %02d/%d', (int) $filters['bulan'], (int) $filters['tahun']);
        $statistics = [
            'total' => $antrians->count(),
            'selesai' => $antrians->where('status', 'selesai')->count(),
            'menunggu' => $antrians->where('status', 'menunggu')->count(),
            'dipanggil' => $antrians->where('status', 'dipanggil')->count(),
        ];

        return view('dashboard.laporan-antrian', compact(
            'antrians',
            'filters',
            'periodLabel',
            'poli',
            'polis',
            'statistics',
        ));
    }

    public function showPoli(string $slug): View
    {
        abort_unless(auth()->user()->role === 'pasien', 403);

        $poli = Poli::query()
            ->with(['dokters' => fn ($query) => $query
                ->where('is_active', true)
                ->with(['jadwal' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('hari')
                    ->orderBy('jam_mulai')])])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
        $clinic = $this->presentClinic($poli);
        $clinic['current_queue'] = $poli->antrians()->whereDate('tanggal', today())->max('nomor') ?? 0;
        $clinic['waiting'] = $poli->antrians()
            ->whereDate('tanggal', today())
            ->where('status', 'menunggu')
            ->count();
        $clinic['user_queue'] = $poli->antrians()
            ->whereDate('tanggal', today())
            ->where('user_id', auth()->id())
            ->where('status', '!=', 'dibatalkan')
            ->first();

        return view('poli.show', compact('clinic', 'poli'));
    }

    public function storeQueue(Poli $poli): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'pasien', 403);
        abort_unless($poli->is_active, 404);

        $queue = DB::transaction(function () use ($poli): Antrian {
            $lockedPoli = Poli::query()->lockForUpdate()->findOrFail($poli->id);
            $existingQueue = $lockedPoli->antrians()
                ->whereDate('tanggal', today())
                ->where('user_id', auth()->id())
                ->where('status', '!=', 'dibatalkan')
                ->first();

            if ($existingQueue) {
                return $existingQueue;
            }

            $availability = $this->queueAvailability($lockedPoli);

            if (! $availability['is_open']) {
                throw ValidationException::withMessages([
                    'schedule' => $availability['status'] === 'Penuh'
                        ? 'Kuota antrean hari ini sudah mencapai 15 pasien.'
                        : 'Pemesanan dibuka pukul 06.00–10.00 WIB, maksimal 15 pasien per poli per hari.',
                ]);
            }

            $number = (int) $lockedPoli->antrians()
                ->whereDate('tanggal', today())
                ->max('nomor') + 1;

            return $lockedPoli->antrians()->create([
                'user_id' => auth()->id(),
                'nama_pasien' => auth()->user()->name,
                'tanggal' => today(),
                'nomor' => $number,
                'status' => 'menunggu',
            ]);
        });

        return redirect()->route('antrian.show', $queue);
    }

    public function showQueue(Antrian $antrian): View
    {
        abort_unless($antrian->user_id === auth()->id(), 403);

        return view('antrian.show', ['antrian' => $antrian->load('poli')]);
    }

    public function queueStatus(Antrian $antrian): JsonResponse
    {
        abort_unless($antrian->user_id === auth()->id(), 403);

        return response()->json(['status' => $antrian->status])
            ->header('Cache-Control', 'no-store');
    }

    public function cancelQueue(Antrian $antrian): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'pasien', 403);
        abort_unless($antrian->user_id === auth()->id(), 403);

        DB::transaction(function () use ($antrian): void {
            $lockedQueue = Antrian::query()->lockForUpdate()->findOrFail($antrian->id);
            abort_unless($lockedQueue->user_id === auth()->id(), 403);

            if ($lockedQueue->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'queue' => 'Antrean yang sudah dipanggil atau diproses tidak dapat dibatalkan.',
                ]);
            }

            $lockedQueue->update(['status' => 'dibatalkan']);
        });

        return redirect()->route('antrian.show', $antrian)
            ->with('status', 'Antrean dibatalkan. Nomor antrean ini hangus dan tidak dapat digunakan kembali.');
    }

    public function downloadQueue(Antrian $antrian): Response
    {
        abort_unless($antrian->user_id === auth()->id(), 403);
        abort_unless(in_array($antrian->status, ['menunggu', 'dipanggil'], true), 403);

        $content = implode(PHP_EOL, [
            'KLINIK BIOTAMA',
            'TIKET ANTREAN',
            'Nama: '.$antrian->nama_pasien,
            'Poli: '.$antrian->poli->name,
            'Tanggal: '.$antrian->tanggal->format('d-m-Y'),
            'Nomor antrean: '.$this->queueLabel($antrian->poli, $antrian->nomor),
            'Status: '.ucfirst($antrian->status),
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tiket-antrean-'.$antrian->id.'.txt"',
        ]);
    }

    public function updateQueue(Request $request, Antrian $antrian): RedirectResponse
    {
        abort_unless(auth()->user()->polis()->whereKey($antrian->poli_id)->exists(), 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'dipanggil', 'selesai'])],
        ]);

        DB::transaction(function () use ($antrian, $validated): void {
            $lockedQueue = Antrian::query()->lockForUpdate()->findOrFail($antrian->id);
            abort_unless(auth()->user()->polis()->whereKey($lockedQueue->poli_id)->exists(), 403);

            if ($lockedQueue->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Antrean yang sudah dibatalkan tidak dapat diperbarui.',
                ]);
            }

            $lockedQueue->update([
                'status' => $validated['status'],
                'waktu_dipanggil' => $validated['status'] === 'dipanggil' ? now() : $lockedQueue->waktu_dipanggil,
                'waktu_selesai' => $validated['status'] === 'selesai' ? now() : $lockedQueue->waktu_selesai,
            ]);
        });

        return back()->with('status', 'Status antrean berhasil diperbarui.');
    }

    public function createPatient(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique(User::class)],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'nik' => ['required', 'digits:16', Rule::unique(User::class)],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::query()->create([
            ...$validated,
            'username' => Str::lower($validated['username']),
            'email' => Str::lower($validated['email']),
            'role' => 'pasien',
        ]);

        return back()->with('status', 'Data pasien berhasil ditambahkan.');
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($user->is(auth()->user()) && $request->input('role') !== 'admin') {
            return back()->withErrors(['role' => 'Role akun admin yang sedang digunakan tidak dapat diubah.']);
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(['pasien', 'kepala_poli', 'admin'])],
            'poli_id' => [
                Rule::requiredIf($request->input('role') === 'kepala_poli'),
                'nullable',
                'integer',
                Rule::exists('polis', 'id'),
            ],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->update(['role' => $validated['role']]);
            $user->polis()->sync(
                $validated['role'] === 'kepala_poli' ? [$validated['poli_id']] : [],
            );
        });

        return back()->with('status', 'Role pengguna berhasil diperbarui.');
    }

    public function deletePatient(User $user): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($user->role === 'pasien', 404);

        $user->delete();

        return back()->with('status', 'Data pasien berhasil dihapus.');
    }

    public function createPoli(Request $request): RedirectResponse
    {
        $this->authorizeAdmin();

        $slug = Str::slug($request->input('slug') ?: $request->input('name', ''));
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('polis', 'name')],
            'slug' => ['required', 'string', 'max:255', Rule::unique('polis', 'slug')],
            'description' => ['nullable', 'string', 'max:2000'],
            'dokter' => ['required', 'array'],
            'dokter.name' => ['required', 'string', 'max:255'],
            'dokter.specialty' => ['nullable', 'string', 'max:255'],
            'dokter.phone' => ['nullable', 'string', 'max:20'],
            'jadwal' => ['required', 'array'],
            'jadwal.hari' => ['required', 'string', 'max:100'],
            'jadwal.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.jam_selesai' => ['required', 'date_format:H:i', 'after:jadwal.jam_mulai'],
        ]);
        $practiceDays = $this->parsePracticeDays($validated['jadwal']['hari']);

        DB::transaction(function () use ($validated, $practiceDays): void {
            $poli = Poli::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'],
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            $dokter = $poli->dokters()->create([
                ...$validated['dokter'],
                'is_active' => true,
            ]);

            foreach ($practiceDays as $hari) {
                $poli->jadwal()->create([
                    'hari' => $hari,
                    'jam_mulai' => $validated['jadwal']['jam_mulai'],
                    'jam_selesai' => $validated['jadwal']['jam_selesai'],
                    'dokter_id' => $dokter->id,
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('status', 'Poli, dokter, dan jadwal praktik berhasil ditambahkan.');
    }

    /**
     * @return list<int>
     */
    private function parsePracticeDays(string $input): array
    {
        $dayNumbers = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            "jum'at" => 5,
            'jum’at' => 5,
            'sabtu' => 6,
            'minggu' => 7,
        ];
        $input = Str::lower(str_replace(['–', '—'], '-', trim($input)));
        $days = [];

        foreach (explode(',', $input) as $range) {
            $parts = preg_split('/\s*-\s*/u', trim($range));

            if ($range === '' || $parts === false || count($parts) > 2) {
                throw ValidationException::withMessages([
                    'jadwal.hari' => 'Format hari praktik tidak valid. Gunakan contoh Senin-Jumat atau Senin, Rabu, Jumat.',
                ]);
            }

            $startDay = $dayNumbers[trim($parts[0])] ?? null;
            $endDay = $dayNumbers[trim($parts[1] ?? $parts[0])] ?? null;

            if ($startDay === null || $endDay === null || $endDay < $startDay) {
                throw ValidationException::withMessages([
                    'jadwal.hari' => 'Format hari praktik tidak valid. Gunakan contoh Senin-Jumat atau Senin, Rabu, Jumat.',
                ]);
            }

            for ($day = $startDay; $day <= $endDay; $day++) {
                if (in_array($day, $days, true)) {
                    throw ValidationException::withMessages([
                        'jadwal.hari' => 'Hari praktik tidak boleh dipilih lebih dari sekali.',
                    ]);
                }

                $days[] = $day;
            }
        }

        sort($days);

        return $days;
    }

    public function deletePoli(Poli $poli): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($poli->antrians()->exists()) {
            return back()->withErrors(['poli' => 'Poli yang sudah memiliki riwayat antrean tidak dapat dihapus.']);
        }

        $poli->delete();

        return back()->with('status', 'Poli berhasil dihapus.');
    }

    /**
     * @return array{
     *     eyebrow: string,
     *     icon: string,
     *     color: string,
     *     id: int,
     *     slug: string,
     *     name: string,
     *     description: string,
     *     doctors: list<array{name: string, specialty: string|null, schedules: list<array{day: string, start: string, end: string}>}>,
     *     status: string,
     *     is_open: bool,
     *     is_full: bool
     * }
     */
    private function presentClinic(Poli $poli): array
    {
        $preset = self::CLINIC_PRESENTATION[$poli->slug] ?? [
            'eyebrow' => 'Layanan kesehatan',
            'icon' => 'plus',
            'color' => 'mint',
        ];

        $availability = $this->queueAvailability($poli);

        $hasPracticeToday = $poli->dokters->contains(
            fn (Dokter $dokter): bool => $dokter->jadwal->contains(
                fn ($jadwal): bool => (int) $jadwal->hari === (int) today()->dayOfWeekIso
            )
        );

        $status = $availability['status'] === 'Penuh'
            ? 'Penuh'
            : ($hasPracticeToday ? 'Buka' : 'Tutup');

        $doctors = array_values($poli->dokters->map(fn (Dokter $dokter): array => [
            'name' => $dokter->name,
            'specialty' => $dokter->specialty,
            'schedules' => $this->groupPracticeSchedules($dokter),
        ])->all());

        return [
            ...$preset,
            'id' => $poli->id,
            'slug' => $poli->slug,
            'name' => $poli->name,
            'description' => $poli->description ?: 'Layanan pemeriksaan dan konsultasi kesehatan di Klinik Biotama.',
            'doctors' => $doctors,
            'status' => $status,
            'is_open' => $availability['is_open'],
            'is_full' => $status === 'Penuh',
        ];
    }

    /**
     * @return list<array{day: string, start: string, end: string}>
     */
    private function groupPracticeSchedules(Dokter $dokter): array
    {
        $groups = [];

        foreach ($dokter->jadwal as $jadwal) {
            $dayNumber = (int) $jadwal->hari;
            $dayName = self::PRACTICE_DAYS[$dayNumber] ?? 'Hari tidak diketahui';
            $start = substr($jadwal->jam_mulai, 0, 5);
            $end = substr($jadwal->jam_selesai, 0, 5);
            $lastIndex = array_key_last($groups);
            $lastGroup = $lastIndex === null ? null : $groups[$lastIndex];

            if ($lastGroup !== null
                && $dayNumber === $lastGroup['end_day'] + 1
                && $start === $lastGroup['start']
                && $end === $lastGroup['end']) {
                $groups[$lastIndex]['end_day'] = $dayNumber;
                $groups[$lastIndex]['day'] = $groups[$lastIndex]['start_name'].'–'.$dayName;

                continue;
            }

            $groups[] = [
                'day' => $dayName,
                'start_name' => $dayName,
                'end_day' => $dayNumber,
                'start' => $start,
                'end' => $end,
            ];
        }

        return array_map(fn (array $group): array => [
            'day' => $group['day'],
            'start' => $group['start'],
            'end' => $group['end'],
        ], $groups);
    }

    /**
     * @return array{status: string, is_open: bool}
     */
    private function queueAvailability(Poli $poli): array
    {
        if (! $poli->is_active) {
            return ['status' => 'Tutup', 'is_open' => false];
        }

        $queueCount = $poli->antrians()->whereDate('tanggal', today())->count();

        if ($queueCount >= self::DAILY_QUEUE_LIMIT) {
            return ['status' => 'Penuh', 'is_open' => false];
        }

        return ['status' => 'Buka', 'is_open' => true];
    }

    private function queueLabel(Poli $poli, int $number): string
    {
        return strtoupper(Str::substr($poli->slug, 0, 1)).'-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->role === 'admin', 403);
    }
}
