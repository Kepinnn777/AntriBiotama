@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="clinic-page">
        <div class="clinic-topbar">
            <div class="clinic-nav wrap">
                <a class="clinic-brand" href="{{ route('dashboard') }}" wire:navigate>
                    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M13 5h6v8h8v6h-8v8h-6v-8H5v-6h8V5Z" fill="currentColor"/></svg></span>
                    <x-clinic-brand-name />
                </a>
                <nav class="clinic-nav-links" aria-label="Navigasi utama">
                    <a href="{{ route('dashboard') }}" wire:navigate @class(['active' => request()->routeIs('dashboard')])>Beranda</a>
                    @if (auth()->user()->role === 'admin')
                        <a href="{{ route('dashboard') }}#manajemen-user">Data user</a>
                        <a href="{{ route('dashboard') }}#data-poli">Data poli</a>
                    @elseif (auth()->user()->role === 'kepala_poli')
                        <a href="{{ route('dashboard') }}#antrean-hari-ini">Kelola antrean</a>
                    @else
                        <a href="{{ route('dashboard') }}#pilihan-poli" wire:navigate>Pilih poli</a>
                    @endif
                </nav>
                <div class="nav-account">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'P', 0, 1)) }}</span>
                    <span class="nav-user">{{ auth()->user()->name ?? 'Pasien' }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout-button" aria-label="Keluar" title="Keluar">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m9-9h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <main class="wrap clinic-content">
            {{ $slot }}
        </main>
        <footer class="clinic-footer wrap">
            <a class="clinic-brand footer-brand" href="{{ route('dashboard') }}" wire:navigate>
                <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M13 5h6v8h8v6h-8v8h-6v-8H5v-6h8V5Z" fill="currentColor"/></svg></span>
                <x-clinic-brand-name />
            </a>
            <span>© {{ date('Y') }} Klinik Biotama. Melayani dengan sepenuh hati.</span>
        </footer>
        @fluxScripts
    </body>
</html>
