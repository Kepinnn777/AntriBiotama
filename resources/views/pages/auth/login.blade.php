<x-layouts::auth :title="__('Log in')">
    <div class="auth-heading">
        <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
        <h2>Masuk ke akun Anda</h2>
        <p>Kelola kunjungan dan antrean klinik Anda dengan mudah.</p>
    </div>

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <label class="form-field">
            <span>Username atau email</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="m5 7 7 5 7-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input name="email" value="{{ old('email') }}" type="text" required autofocus autocomplete="username" placeholder="Masukkan username atau email">
            </span>
            @error('email') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span class="field-label-row">
                <span>Kata sandi</span>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" wire:navigate>Lupa kata sandi?</a>
                @endif
            </span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="password" type="password" required autocomplete="current-password" placeholder="Masukkan kata sandi">
            </span>
            @error('password') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="remember-row"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ingat saya</span></label>

        <button class="button-primary auth-submit" type="submit" data-test="login-button">
            Masuk
        </button>
    </form>

    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}" wire:navigate>Daftar sekarang</a></p>
    <div class="auth-help"><span aria-hidden="true">✦</span> Data kesehatan Anda dijaga dengan aman</div>
</x-layouts::auth>
