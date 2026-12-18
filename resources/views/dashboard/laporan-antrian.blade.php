<x-layouts::clinic :title="__('Laporan Antrian')">
    <section class="queue-report-page">
        <section class="flow-panel report-filters no-print">
            <div class="flow-panel-heading">
                <div><span class="eyebrow">LAPORAN ADMINISTRASI</span><h2>Filter laporan antrian</h2></div>
            </div>

            @if ($errors->any())
                <div class="flow-alert" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="GET" action="{{ route('kepala-poli.laporan') }}" class="flow-form report-filter-form">
                <label class="form-field">
                    <span>Jenis periode</span>
                    <select name="periode" data-report-period>
                        <option value="harian" @selected($filters['periode'] === 'harian')>Harian</option>
                        <option value="bulanan" @selected($filters['periode'] === 'bulanan')>Bulanan</option>
                    </select>
                </label>

                @if ($polis->count() > 1)
                    <label class="form-field">
                        <span>Poli</span>
                        <select name="poli_id">
                            @foreach ($polis as $assignedPoli)
                                <option value="{{ $assignedPoli->id }}" @selected($poli?->id === $assignedPoli->id)>{{ $assignedPoli->name }}</option>
                            @endforeach
                        </select>
                    </label>
                @elseif ($poli)
                    <input type="hidden" name="poli_id" value="{{ $poli->id }}">
                @endif

                <label class="form-field" data-period-field="harian">
                    <span>Tanggal</span>
                    <input type="date" name="tanggal" value="{{ $filters['tanggal'] }}">
                </label>

                <div class="report-month-fields" data-period-field="bulanan">
                    <label class="form-field">
                        <span>Bulan</span>
                        <select name="bulan">
                            @foreach (range(1, 12) as $month)
                                <option value="{{ $month }}" @selected((int) $filters['bulan'] === $month)>{{ \Illuminate\Support\Carbon::createFromDate((int) $filters['tahun'], $month, 1)->locale('id')->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-field">
                        <span>Tahun</span>
                        <input type="number" name="tahun" min="1000" max="9999" value="{{ $filters['tahun'] }}">
                    </label>
                </div>

                <button class="button-primary" type="submit">Tampilkan Laporan</button>
            </form>

            @if ($polis->isEmpty())
                <p class="flow-empty">Akun Anda belum ditugaskan ke poli. Hubungi admin untuk menetapkan poli.</p>
            @endif
        </section>

        <section class="flow-panel queue-report">
            <header class="report-heading">
                <span class="eyebrow">KLINIK BIOTAMA</span>
                <h1>LAPORAN ANTRIAN KLINIK BIOTAMA</h1>
                @if ($poli)
                    <p>Nama poli: <strong>{{ $poli->name }}</strong></p>
                @endif
                <p>Periode laporan: <strong>{{ $periodLabel }}</strong></p>
            </header>

            <div class="report-statistics" aria-label="Ringkasan statistik antrian">
                <article class="report-stat-card"><span>Total seluruh antrian</span><strong>{{ $statistics['total'] }}</strong></article>
                <article class="report-stat-card"><span>Antrian selesai</span><strong>{{ $statistics['selesai'] }}</strong></article>
                <article class="report-stat-card"><span>Antrian menunggu</span><strong>{{ $statistics['menunggu'] }}</strong></article>
                <article class="report-stat-card"><span>Antrian dipanggil</span><strong>{{ $statistics['dipanggil'] }}</strong></article>
            </div>

            <div class="flow-table-wrap report-table-wrap">
                <table class="flow-table report-table">
                    <thead>
                        <tr>
                            <th>Tanggal antrian</th>
                            <th>Nomor antrian</th>
                            <th>Nama pasien</th>
                            <th>Status</th>
                            <th>Waktu dipanggil</th>
                            <th>Waktu selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($antrians as $antrian)
                            <tr>
                                <td>{{ $antrian->tanggal->format('d-m-Y') }}</td>
                                <td><strong>{{ strtoupper(substr($poli->slug, 0, 1)) }}-{{ str_pad((string) $antrian->nomor, 2, '0', STR_PAD_LEFT) }}</strong></td>
                                <td>{{ $antrian->nama_pasien }}</td>
                                <td>{{ ucfirst($antrian->status) }}</td>
                                <td>{{ $antrian->waktu_dipanggil?->format('H:i') ?? '-' }}</td>
                                <td>{{ $antrian->waktu_selesai?->format('H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="flow-empty">Tidak ada data antrian pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="report-actions no-print">
            <button class="button-primary" type="button" onclick="window.print()">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M7 14h10v7H7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 11h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                Cetak Laporan
            </button>
            <a class="button-secondary" href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
        </div>
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const period = document.querySelector('[data-report-period]');
            const fields = document.querySelectorAll('[data-period-field]');

            if (!period) {
                return;
            }

            const updatePeriodFields = function () {
                fields.forEach(function (fieldGroup) {
                    const isActive = fieldGroup.dataset.periodField === period.value;
                    fieldGroup.hidden = !isActive;
                    fieldGroup.querySelectorAll('input, select').forEach(function (input) {
                        input.disabled = !isActive;
                        input.required = isActive;
                    });
                });
            };

            period.addEventListener('change', updatePeriodFields);
            updatePeriodFields();
        });
    </script>
</x-layouts::clinic>
