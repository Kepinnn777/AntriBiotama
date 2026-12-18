<x-layouts::auth :title="__('Reset password')">
    <div class="auth-heading">
        <span class="eyebrow">BUAT KATA SANDI BARU</span>
        <h2>Reset kata sandi</h2>
        <p>Masukkan email akun dan kata sandi baru Anda.</p>
    </div>

    <x-auth-session-status class="auth-status" :status="session('status')" />

    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <label class="form-field">
            <span>Email</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="5" width="17" height="14" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="m5 7 7 5 7-5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <input name="email" value="{{ old('email', request('email')) }}" type="email" required autofocus autocomplete="email" placeholder="nama@email.com">
            </span>
            @error('email') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span>Kata sandi baru</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="password" type="password" required autocomplete="new-password" placeholder="Masukkan kata sandi baru">
            </span>
            @error('password') <small class="field-error">{{ $message }}</small> @enderror
        </label>

        <label class="form-field">
            <span>Ulangi kata sandi baru</span>
            <span class="input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.6"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                <input name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Masukkan ulang kata sandi">
            </span>
        </label>

        <button class="button-primary auth-submit" type="submit" data-test="reset-password-button">
            Simpan kata sandi baru
        </button>
    </form>

    <p class="auth-switch"><a href="{{ route('login') }}" wire:navigate>Kembali ke halaman masuk</a></p>
</x-layouts::auth>
