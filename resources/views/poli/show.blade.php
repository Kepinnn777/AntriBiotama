<x-layouts::clinic :title="$clinic['name']">
    <div class="poli-breadcrumb"><a href="{{ route('dashboard') }}" wire:navigate>Beranda</a><span>/</span><span>{{ $clinic['name'] }}</span></div>

    <section class="poli-page-heading">
        <div>
            <span class="eyebrow">{{ strtoupper($clinic['eyebrow']) }}</span>
            <h1>{{ $clinic['name'] }}</h1>
            <p>{{ $clinic['description'] }}</p>
        </div>
        <span class="availability {{ $clinic['status'] !== 'Buka' ? 'availability-full' : '' }}"><i></i>{{ $clinic['status'] }}</span>
    </section>

    <div class="poli-detail-grid">
        <section class="doctor-card">
            <div class="doctor-card-heading"><span class="eyebrow">KENALI DOKTER KAMI</span><span class="doctor-card-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M6 4v5a4 4 0 0 0 8 0V4m-8 0H4m2 0h2m6 0h-2m2 0h2m-2 0v8a5 5 0 0 0 10 0v-1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="20" cy="9" r="2" stroke="currentColor" stroke-width="1.7"/></svg>
            </span></div>
            @forelse ($clinic['doctors'] as $doctor)
                <div class="doctor-profile">
                    <div class="doctor-portrait">{{ strtoupper(substr($doctor['name'], 0, 1)) }}</div>
                    <div><span class="eyebrow">{{ $doctor['specialty'] ?: 'DOKTER' }}</span><h2>{{ $doctor['name'] }}</h2><p>Ramah, profesional, dan siap membantu Anda.</p></div>
                </div>
                <div class="schedule-row"><span class="schedule-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="16" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17m-12 4h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </span><span><small>Jadwal praktik · {{ $doctor['name'] }}</small>
                    @forelse ($doctor['schedules'] as $schedule)
                        <strong>{{ $schedule['day'] }} · {{ str_replace(':', '.', $schedule['start']) }}–{{ str_replace(':', '.', $schedule['end']) }}</strong>
                    @empty
                        <strong>Jadwal praktik belum tersedia</strong>
                    @endforelse
                </span></div>
                <div class="doctor-divider"></div>
            @empty
                <div class="doctor-profile">
                    <div class="doctor-portrait" aria-hidden="true">+</div>
                    <div><span class="eyebrow">INFORMASI DOKTER</span><h2>Belum tersedia</h2><p>Belum ada dokter terdaftar untuk poli ini.</p></div>
                </div>
                <div class="doctor-divider"></div>
            @endforelse
            <div class="schedule-row"><span class="schedule-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none"><path d="M12 21s7-6.1 7-12a7 7 0 1 0-14 0c0 5.9 7 12 7 12Z" stroke="currentColor" stroke-width="1.6"/><circle cx="12" cy="9" r="2.2" stroke="currentColor" stroke-width="1.6"/></svg>
            </span><span><small>Lokasi</small><strong>Klinik Biotama, Lantai 1</strong></span></div>
        </section>

        <aside class="queue-card">
            <div class="queue-card-top"><span class="eyebrow">ANTREAN HARI INI</span><span class="queue-live"><i></i> Langsung</span></div>
            <p class="queue-label">Nomor antrean saat ini</p>
            <div class="queue-current">{{ strtoupper(substr($poli->slug, 0, 1)) }}-{{ str_pad((string) $clinic['current_queue'], 2, '0', STR_PAD_LEFT) }}</div>
            <div class="queue-separator"></div>
            <div class="queue-stat"><span>Pasien menunggu</span><strong>{{ $clinic['waiting'] }} orang</strong></div>
            <div class="queue-stat"><span>Estimasi waktu tunggu</span><strong>± {{ $clinic['waiting'] * 10 }} menit</strong></div>
            <p class="queue-note">Pemesanan dibuka pukul 06.00–10.00 WIB, maksimal 15 pasien per poli per hari.</p>

            @error('schedule')
                <p class="queue-note">{{ $message }}</p>
            @enderror

            @if ($clinic['user_queue'])
                <a class="button-primary queue-button" href="{{ route('antrian.show', $clinic['user_queue']) }}" wire:navigate>Lihat tiket antrean <span aria-hidden="true">→</span></a>
                <p class="queue-note">Anda sudah mengambil antrean untuk poli ini hari ini.</p>
            @else
                @if ($clinic['is_open'])
                    <form method="POST" action="{{ route('antrian.store', $poli) }}">
                        @csrf
                        <button class="button-primary queue-button" type="submit">Ambil nomor antrean <span aria-hidden="true">→</span></button>
                    </form>
                    <p class="queue-note">Nomor antrean tersimpan setelah tombol ditekan.</p>
                @else
                    <p class="queue-note">
                        {{ $clinic['is_full']
                            ? 'Kuota antrean hari ini sudah mencapai 15 pasien.'
                            : 'Pemesanan dibuka pukul 06.00–10.00 WIB, maksimal 15 pasien per poli per hari.' }}
                    </p>
                @endif
            @endif
        </aside>
    </div>

    <a class="back-link" href="{{ route('dashboard') }}" wire:navigate><span aria-hidden="true">←</span> Kembali ke pilihan poli</a>

</x-layouts::clinic>
