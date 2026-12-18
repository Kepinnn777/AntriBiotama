<x-layouts::clinic :title="__('Beranda')">
    <section class="welcome-banner">
        <div class="welcome-copy">
            <span class="eyebrow eyebrow-light">LAYANAN KESEHATAN KELUARGA</span>
            <h1>Halo, {{ explode(' ', auth()->user()->name ?? 'Pasien')[0] }} </h1>
            <p>Sehat dimulai dari langkah kecil. Pilih poli dan atur kunjungan Anda hari ini.</p>
            <a class="banner-link" href="#pilihan-poli">Temukan poli <span aria-hidden="true">↓</span></a>
            @if ($todayQueue)
                <a class="banner-link" href="{{ route('antrian.show', $todayQueue) }}" wire:navigate>Lihat tiket antrean <span aria-hidden="true">→</span></a>
            @endif
        </div>
        <div class="welcome-art" aria-hidden="true">
            <span class="banner-circle circle-back"></span>
            <span class="banner-circle circle-front"></span>
            <span class="banner-plus">+</span>
            <span class="banner-heart">
                <svg viewBox="0 0 120 120" fill="none"><path d="M60 102S17 77 17 45c0-14 10-24 24-24 9 0 16 5 19 13 4-8 11-13 20-13 14 0 24 10 24 24 0 32-44 57-44 57Z" fill="currentColor" opacity=".14"/><path d="M13 61h25l11-22 18 43 12-21h28" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span class="banner-pill">✦ <span>Care that feels close</span></span>
        </div>
        <span class="banner-spark spark-one">✳</span>
        <span class="banner-spark spark-two">✦</span>
    </section>

    <section class="quick-info" aria-label="Informasi layanan">
        <div class="quick-info-icon">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17m-12 4h3m-3 3h7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
        </div>
        <div>
            @if ($todayQueue)
                <strong>Anda sudah memiliki antrean hari ini</strong>
                <span>{{ $todayQueue->poli->name }} · Nomor {{ strtoupper(substr($todayQueue->poli->slug, 0, 1)) }}-{{ str_pad((string) $todayQueue->nomor, 2, '0', STR_PAD_LEFT) }}</span>
            @else
                <strong>Jadwalkan kunjungan lebih awal</strong>
                <span>Ambil nomor antrean sebelum datang ke klinik.</span>
            @endif
        </div>
        <span class="quick-info-arrow" aria-hidden="true">↗</span>
    </section>

    <section id="pilihan-poli" class="poly-section">
        <div class="section-heading">
            <div><span class="eyebrow">LAYANAN KAMI</span><h2>Pilih poli tujuan</h2><p>Temukan layanan yang sesuai dengan kebutuhan Anda.</p></div>
            <span class="section-count">{{ str_pad((string) count($polyclinics), 2, '0', STR_PAD_LEFT) }} layanan tersedia</span>
        </div>
        <div class="poly-grid">
            @if (empty($polyclinics))
                <p class="flow-empty">Belum ada poli yang tersedia. Silakan hubungi admin klinik.</p>
            @endif
            @foreach ($polyclinics as $poly)
                <article class="poly-card">
                    <div class="poly-card-top">
                        <span class="poly-icon icon-{{ $poly['color'] }}" aria-hidden="true">
                            @if ($poly['icon'] === 'child')
                                <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="7.5" r="3.2" stroke="currentColor" stroke-width="1.7"/><path d="M5 20c.5-4 2.8-6 7-6s6.5 2 7 6M9 7.5h.01M15 7.5h.01M10 9.5c.6.5 1.4.5 2 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                            @elseif ($poly['icon'] === 'stethoscope')
                                <svg viewBox="0 0 24 24" fill="none"><path d="M6 4v5a4 4 0 0 0 8 0V4m-8 0H4m2 0h2m6 0h-2m2 0h2m-2 5v3a5 5 0 0 0 10 0v-1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="20" cy="9" r="2" stroke="currentColor" stroke-width="1.7"/><path d="M10 13v1a4 4 0 0 0 8 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                            @elseif ($poly['icon'] === 'tooth')
                                <svg viewBox="0 0 24 24" fill="none"><path d="M6.5 4.5c2-1.5 3.8.5 5.5.5s3.5-2 5.5-.5c2.4 1.8 1 5.5.2 8-.8 2.6-1.6 6-3.1 6-.9 0-1-4-2.6-4s-1.7 4-2.6 4c-1.5 0-2.3-3.4-3.1-6-1-2.8-2.2-6.2.2-8Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 4v16M4 12h16" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
                            @endif
                        </span>
                        <span class="availability {{ $poly['status'] !== 'Buka' ? 'availability-full' : '' }}"><i></i>{{ $poly['status'] }}</span>
                    </div>
                    <h3>{{ $poly['name'] }}</h3>
                    <p class="poly-desc">{{ $poly['description'] }}</p>
                    @forelse ($poly['doctors'] as $doctor)
                        <div class="doctor-line">
                            <span class="doctor-avatar">{{ strtoupper(substr($doctor['name'], 0, 1)) }}</span>
                            <span>
                                <small>{{ $doctor['specialty'] ?: 'Dokter' }}</small>
                                <strong>{{ $doctor['name'] }}</strong>
                                <span class="doctor-schedules">
                                    @forelse ($doctor['schedules'] as $schedule)
                                        <small>{{ $schedule['day'] }} · {{ str_replace(':', '.', $schedule['start']) }}–{{ str_replace(':', '.', $schedule['end']) }}</small>
                                    @empty
                                        <small>Jadwal praktik belum tersedia</small>
                                    @endforelse
                                </span>
                            </span>
                        </div>
                    @empty
                        <div class="doctor-line">
                            <span class="doctor-avatar" aria-hidden="true">+</span>
                            <span><small>Dokter</small><strong>Belum tersedia</strong><small>Belum ada dokter terdaftar.</small></span>
                        </div>
                    @endforelse
                    <a class="poly-link" href="{{ route('poli.show', ['slug' => $poly['slug']]) }}" wire:navigate>Detail &amp; ambil antrean <span aria-hidden="true">→</span></a>
                </article>
            @endforeach
        </div>
    </section>
</x-layouts::clinic>
