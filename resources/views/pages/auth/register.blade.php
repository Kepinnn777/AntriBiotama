<x-layouts::auth :title="__('Register')">
    <div class="auth-heading">
        <span class="eyebrow">MULAI LANGKAH SEHAT</span>
        <h2>Buat akun baru</h2>
        <p>Daftar sekali untuk menikmati layanan antrean Klinik Biotama.</p>
    </div>

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('register.store') }}" class="auth-form register-form">
        @csrf

        <label class="form-field">
            <span>Nama lengkap</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.6"/><path d="M4.5 20c.7-3.5 3.3-5.5 7.5-5.5s6.8 2 7.5 5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="name" value="{{ old('name') }}" type="text" required autofocus autocomplete="name" placeholder="Nama sesuai identitas">
            </span>
            @error('name') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span>Username</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.6"/><path d="M4.5 20c.7-3.5 3.3-5.5 7.5-5.5s6.8 2 7.5 5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="username" value="{{ old('username') }}" type="text" required autocomplete="username" placeholder="Buat username">
            </span>
            @error('username') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span>Email</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="m5 7 7 5 7-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input name="email" value="{{ old('email') }}" type="email" required autocomplete="email" placeholder="nama@email.com">
            </span>
            @error('email') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <div class="form-grid">
            <label class="form-field">
                <span>NIK</span>
                <span class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.6"/><circle cx="9" cy="11" r="2" stroke="currentColor" stroke-width="1.4"/><path d="M6.5 16c.3-1.4 1.1-2 2.5-2s2.2.6 2.5 2m2-5h4m-4 3h4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
                    <input name="nik" value="{{ old('nik') }}" type="text" inputmode="numeric" maxlength="16" required placeholder="16 digit NIK">
                </span>
                @error('nik') <small class="field-error">{{ $message }}</small> @enderror
            </label>

            <label class="form-field">
                <span>No. WhatsApp</span>
                <span class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 11.5a8 8 0 0 1-11.8 7L4 19.5l1.1-4A8 8 0 1 1 20 11.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 8.5c.5 2.2 2 3.7 4.2 4.4l1-1 1.8.8-.2 1.7c-3.6.8-7.5-3-6.8-6.7l1.7-.2.8 1.8-1 1" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <input name="phone" value="{{ old('phone') }}" type="tel" required autocomplete="tel" placeholder="08xxxxxxxxxx">
                </span>
                @error('phone') <small class="field-error">{{ $message }}</small> @enderror
            </label>
        </div>

        <label class="form-field">
            <span>Kata sandi</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="password" type="password" required autocomplete="new-password" placeholder="Buat kata sandi">
            </span>
            @error('password') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span>Ulangi kata sandi</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Masukkan ulang kata sandi">
            </span>
        </label>

        <button class="button-primary auth-submit" type="submit" data-test="register-user-button">
            Buat akun <span aria-hidden="true">→</span>
        </button>
    </form>

    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}" wire:navigate>Masuk</a></p>
</x-layouts::auth>
