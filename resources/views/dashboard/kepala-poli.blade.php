<x-layouts::clinic :title="__('Dashboard Kepala Poli')">
    <section class="welcome-banner staff-banner">
        <div class="welcome-copy">
            <span class="eyebrow eyebrow-light">DASHBOARD KEPALA POLI</span>
            <h1>Halo, {{ explode(' ', auth()->user()->name)[0] }}</h1>
            <p>Kelola antrean dan lihat pasien yang terdaftar pada poli yang Anda tangani.</p>
            <a class="button-secondary report-dashboard-button" href="{{ route('kepala-poli.laporan') }}">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M7 14h10v7H7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M17 11h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                Cetak Laporan
            </a>
        </div>
    </section>

    <x-auth-session-status class="auth-status" :status="session('status')" />
    @if ($errors->has('status'))
        <div class="flow-alert" role="alert">{{ $errors->first('status') }}</div>
    @endif

    @forelse ($polis as $poli)
        <section id="antrean-hari-ini" class="flow-panel">
            <div class="flow-panel-heading">
                <div><span class="eyebrow">ANTREAN HARI INI</span><h2>{{ $poli->name }}</h2></div>
                <span class="section-count">{{ $poli->antrians->count() }} antrean</span>
            </div>

            @if ($poli->antrians->isEmpty())
                <p class="flow-empty">Belum ada pasien yang mengambil antrean hari ini.</p>
            @else
                <div class="flow-table-wrap">
                    <table class="flow-table">
                        <thead><tr><th>Nomor</th><th>Nama pasien</th><th>Status</th><th>Perbarui status</th></tr></thead>
                        <tbody>
                            @foreach ($poli->antrians as $antrian)
                                <tr>
                                    <td><strong>{{ strtoupper(substr($poli->slug, 0, 1)) }}-{{ str_pad((string) $antrian->nomor, 2, '0', STR_PAD_LEFT) }}</strong></td>
                                    <td>{{ $antrian->nama_pasien }}</td>
                                    <td><span class="status-pill status-{{ $antrian->status }}">{{ ucfirst($antrian->status) }}</span></td>
                                    <td>
                                        @if ($antrian->status !== 'dibatalkan')
                                            <form method="POST" action="{{ route('antrian.update', $antrian) }}" class="inline-form">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" aria-label="Status antrean {{ $antrian->nomor }}">
                                                    @foreach (['menunggu' => 'Menunggu', 'dipanggil' => 'Dipanggil', 'selesai' => 'Selesai'] as $value => $label)
                                                        <option value="{{ $value }}" @selected($antrian->status === $value)>{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                                <button class="button-secondary" type="submit">Simpan</button>
                                            </form>
                                        @else
                                            <span>Nomor hangus</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @empty
        <section class="flow-panel"><p class="flow-empty">Akun Anda belum ditugaskan ke poli. Hubungi admin untuk menetapkan poli.</p></section>
    @endforelse
</x-layouts::clinic>
