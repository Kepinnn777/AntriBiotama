<x-layouts::clinic :title="__('Tiket Antrean')">
    <div class="poli-breadcrumb"><a href="{{ route('dashboard') }}" wire:navigate>Beranda</a><span>/</span><span>Tiket antrean</span></div>
    <x-auth-session-status class="auth-status" :status="session('status')" />

    <section class="ticket-card {{ $antrian->status === 'selesai' ? 'ticket-completed' : '' }}"
        data-ticket-status="{{ $antrian->status }}" data-status-url="{{ route('antrian.status', $antrian) }}">
        @if ($antrian->status === 'dibatalkan')
            <div class="ticket-check ticket-cancelled" aria-hidden="true">×</div>
            <span class="eyebrow">ANTREAN DIBATALKAN</span>
            <h1>Antrean dibatalkan</h1>
            <p>Nomor ini hangus dan tidak dapat digunakan kembali.</p>
        @elseif ($antrian->status === 'selesai')
            <div class="ticket-check" aria-hidden="true">✓</div>
            <span class="eyebrow">ANTREAN SELESAI</span>
            <h1>Antrean telah selesai</h1>
            <p>Tiket ini tidak dapat dicetak atau diunduh kembali.</p>
        @else
            <div class="ticket-check" aria-hidden="true">✓</div>
            <span class="eyebrow">PENDAFTARAN BERHASIL</span>
            <h1>Tiket antrean Anda</h1>
            <p>Simpan tiket ini dan tunjukkan kepada petugas saat tiba di klinik.</p>
        @endif

        <div class="ticket-number">
            <small>NOMOR ANTREAN</small>
            <strong>{{ strtoupper(substr($antrian->poli->slug, 0, 1)) }}-{{ str_pad((string) $antrian->nomor, 2, '0', STR_PAD_LEFT) }}</strong>
        </div>

        <dl class="ticket-details">
            <div><dt>Nama pasien</dt><dd>{{ $antrian->nama_pasien }}</dd></div>
            <div><dt>Poli tujuan</dt><dd>{{ $antrian->poli->name }}</dd></div>
            <div><dt>Tanggal kunjungan</dt><dd>{{ $antrian->tanggal->format('d-m-Y') }}</dd></div>
            <div><dt>Status</dt><dd><span class="status-pill status-{{ $antrian->status }}">{{ ucfirst($antrian->status) }}</span></dd></div>
        </dl>

        @error('queue')
            <p class="queue-note" role="alert">{{ $message }}</p>
        @enderror

        <div class="ticket-actions">
            @if (in_array($antrian->status, ['menunggu', 'dipanggil'], true))
                <button class="button-primary" type="button" onclick="window.print()">Cetak tiket</button>
                <a class="button-secondary" href="{{ route('antrian.download', $antrian) }}">Unduh tiket</a>
            @endif
            @if ($antrian->status === 'menunggu')
                <form method="POST" action="{{ route('antrian.cancel', $antrian) }}" onsubmit="return confirm('Batalkan antrean ini? Nomornya akan hangus dan tidak dapat digunakan kembali.')">
                    @csrf
                    <button class="button-danger" type="submit">Batalkan antrean</button>
                </form>
            @endif
        </div>
        <a class="back-link" href="{{ route('dashboard') }}" wire:navigate>Kembali ke beranda</a>
    </section>
    @if ($antrian->status === 'selesai')
        <p class="ticket-completed-print-message">Tiket antrean telah selesai dan tidak dapat dicetak.</p>
    @endif
    @if (in_array($antrian->status, ['menunggu', 'dipanggil'], true))
        <script>
            (() => {
                const ticket = document.querySelector('[data-ticket-status]');
                if (!ticket) return;

                if (window.ticketStatusPoller) {
                    window.clearInterval(window.ticketStatusPoller);
                }

                let checkingStatus = false;
                window.ticketStatusPoller = window.setInterval(async () => {
                    if (!ticket.isConnected) {
                        window.clearInterval(window.ticketStatusPoller);
                        window.ticketStatusPoller = null;
                        return;
                    }

                    if (checkingStatus || document.visibilityState === 'hidden') return;
                    checkingStatus = true;

                    try {
                        const response = await fetch(ticket.dataset.statusUrl, {
                            headers: { Accept: 'application/json' },
                            cache: 'no-store',
                        });

                        if (!response.ok) {
                            throw new Error(`Pemeriksaan status tiket gagal: ${response.status}`);
                        }

                        const { status } = await response.json();
                        if (status !== ticket.dataset.ticketStatus) {
                            window.location.reload();
                        }
                    } catch (error) {
                        console.error('Gagal memeriksa status tiket antrean.', error);
                    } finally {
                        checkingStatus = false;
                    }
                }, 5000);
            })();
        </script>
    @endif
</x-layouts::clinic>
