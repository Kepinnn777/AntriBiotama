<x-layouts::auth :title="__('Forgot password')">
    <div class="auth-heading">
        <span class="eyebrow">PULIHKAN AKSES</span>
        <h2>Lupa kata sandi?</h2>
        <p>Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat kata sandi baru.</p>
    </div>

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf

        <label class="form-field">
            <span>Email</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="m5 7 7 5 7-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input name="email" value="{{ old('email') }}" type="email" required autofocus autocomplete="email" placeholder="nama@email.com">
            </span>
            @error('email') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <button class="button-primary auth-submit" type="submit" data-test="email-password-reset-link-button">
            Kirim tautan reset
        </button>
    </form>

    <p class="auth-switch">Sudah ingat kata sandi? <a href="{{ route('login') }}" wire:navigate>Kembali ke masuk</a></p>
</x-layouts::auth>
