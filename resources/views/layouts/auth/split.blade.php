@props(['title' => null])

<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="clinic-auth">
        <div class="auth-shell">
            <aside class="auth-visual">
                <a class="clinic-brand clinic-brand-light" href="{{ route('home') }}" wire:navigate>
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 32 32" fill="none"><path d="M13 5h6v8h8v6h-8v8h-6v-8H5v-6h8V5Z" fill="currentColor"/></svg>
                    </span>
                    <x-clinic-brand-name />
                </a>

                <div class="auth-visual-copy">
                    <span class="eyebrow eyebrow-light">Klinik Biotama</span>
                    <h1>Sehat lebih mudah,<br>mulai dari sini.</h1>
                    <p>Daftar antrean klinik dengan praktis. Pilih poli, kenali dokter, dan datang sesuai giliran Anda.</p>
                    <div class="auth-visual-note">
                        <span class="note-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 19 6v5.2c0 4.3-2.9 7.3-7 9.3-4.1-2-7-5-7-9.3V6l7-2.5Z" stroke="currentColor" stroke-width="1.7"/><path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span><strong>Perawatan yang lebih teratur</strong><small>Informasi antrean dalam satu tempat</small></span>
                    </div>
                </div>

                <div class="auth-art" aria-hidden="true">
                    <span class="art-orbit orbit-one"></span>
                    <span class="art-orbit orbit-two"></span>
                    <span class="art-cross">+</span>
                    <span class="art-heart">
                        <svg viewBox="0 0 120 120" fill="none"><path d="M60 102S17 77 17 45c0-14 10-24 24-24 9 0 16 5 19 13 4-8 11-13 20-13 14 0 24 10 24 24 0 32-44 57-44 57Z" fill="currentColor" opacity=".2"/><path d="M15 61h26l10-22 17 43 11-21h27" stroke="currentColor" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span class="art-pill">✦ <span>Lebih dekat dengan sehat</span></span>
                </div>
                <div class="auth-visual-footer">Melayani dengan sepenuh hati <span>·</span> Klinik Biotama</div>
            </aside>

            <main class="auth-main">
                <div class="auth-mobile-brand">
                    <a class="clinic-brand" href="{{ route('home') }}" wire:navigate>
                        <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M13 5h6v8h8v6h-8v8h-6v-8H5v-6h8V5Z" fill="currentColor"/></svg></span>
                        <x-clinic-brand-name />
                    </a>
                </div>
                <div class="auth-card">
                    {{ $slot }}
                </div>
                <p class="auth-legal">Dengan melanjutkan, Anda menyetujui kebijakan privasi Klinik Biotama.</p>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist
        @fluxScripts
    </body>
</html>
