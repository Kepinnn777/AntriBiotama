<x-layouts::clinic :title="__('Dashboard Admin')">
    <section class="welcome-banner staff-banner">
        <div class="welcome-copy">
            <span class="eyebrow eyebrow-light">DASHBOARD ADMIN</span>
            <h1>Kelola data klinik</h1>
            <p>Atur pengguna, data pasien, dan layanan poli dalam satu tempat.</p>
        </div>
    </section>

    <x-auth-session-status class="auth-status" :status="session('status')" />
    @if ($errors->any())
        <div class="flow-alert" role="alert">{{ $errors->first() }}</div>
    @endif

    <section id="manajemen-user" class="flow-panel">
        <div class="flow-panel-heading">
            <div><span class="eyebrow">AKSES SISTEM</span><h2>Kelola data user</h2></div>
            <span class="section-count">{{ $users->total() }} pengguna</span>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="data-search-form" role="search" aria-label="Cari data user">
            @if ($searches['patient_search'] !== '')
                <input type="hidden" name="patient_search" value="{{ $searches['patient_search'] }}">
            @endif
            @if ($searches['poli_search'] !== '')
                <input type="hidden" name="poli_search" value="{{ $searches['poli_search'] }}">
            @endif
            <label class="data-search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <input class="data-search-input" type="search" name="user_search" value="{{ $searches['user_search'] }}" maxlength="255" placeholder="Cari user..." aria-label="Cari user berdasarkan nama, username, email, atau role">
            </label>
            <button class="button-secondary" type="submit">Cari</button>
        </form>
        <div class="flow-table-wrap">
            <table class="flow-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Role &amp; penugasan</th></tr></thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong><small class="table-subtext">{{ $user->username }}</small></td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="inline-form role-form">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" aria-label="Role {{ $user->name }}">
                                        @foreach (['pasien' => 'Pasien', 'kepala_poli' => 'Kepala poli', 'admin' => 'Admin'] as $value => $label)
                                            <option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <select name="poli_id" aria-label="Poli {{ $user->name }}">
                                        <option value="">Pilih poli</option>
                                        @foreach ($allPolis as $poliOption)
                                            <option value="{{ $poliOption->id }}" @selected($user->polis->contains('id', $poliOption->id))>{{ $poliOption->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="button-secondary" type="submit">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="flow-empty">Data tidak ditemukan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="data-pagination">
            <span>Menampilkan {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} dari {{ $users->total() }} data</span>
            @if ($users->hasPages())
                <div class="data-pagination-links">{{ $users->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </section>

    <section id="data-pasien" class="flow-panel">
        <div class="flow-panel-heading">
            <div><span class="eyebrow">REGISTRASI PASIEN</span><h2>Kelola data pasien</h2></div>
            <span class="section-count">{{ $patients->total() }} pasien</span>
        </div>

        <form method="POST" action="{{ route('admin.pasien.store') }}" class="flow-form">
            @csrf
            <label class="form-field"><span>Nama lengkap</span><input name="name" value="{{ old('name') }}" required></label>
            <label class="form-field"><span>Username</span><input name="username" value="{{ old('username') }}" required></label>
            <label class="form-field"><span>Email</span><input name="email" type="email" value="{{ old('email') }}" required></label>
            <label class="form-field"><span>NIK</span><input name="nik" inputmode="numeric" maxlength="16" value="{{ old('nik') }}" required></label>
            <label class="form-field"><span>No. WhatsApp</span><input name="phone" type="tel" value="{{ old('phone') }}" required></label>
            <label class="form-field"><span>Kata sandi awal</span><input name="password" type="password" minlength="8" required></label>
            <button class="button-primary" type="submit">Tambah pasien <span aria-hidden="true">+</span></button>
        </form>

        <form method="GET" action="{{ route('dashboard') }}" class="data-search-form" role="search" aria-label="Cari data pasien">
            @if ($searches['user_search'] !== '')
                <input type="hidden" name="user_search" value="{{ $searches['user_search'] }}">
            @endif
            @if ($searches['poli_search'] !== '')
                <input type="hidden" name="poli_search" value="{{ $searches['poli_search'] }}">
            @endif
            <label class="data-search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <input class="data-search-input" type="search" name="patient_search" value="{{ $searches['patient_search'] }}" maxlength="255" placeholder="Cari pasien..." aria-label="Cari pasien berdasarkan nama, NIK, atau nomor WhatsApp">
            </label>
            <button class="button-secondary" type="submit">Cari</button>
        </form>

        <div class="flow-table-wrap">
            <table class="flow-table">
                <thead><tr><th>Nama pasien</th><th>NIK</th><th>Kontak</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($patients as $patient)
                        <tr>
                            <td><strong>{{ $patient->name }}</strong><small class="table-subtext">{{ $patient->email }}</small></td>
                            <td>{{ $patient->nik }}</td>
                            <td>{{ $patient->phone }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.pasien.destroy', $patient) }}" onsubmit="return confirm('Hapus data pasien ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button-danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="flow-empty">Data tidak ditemukan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="data-pagination">
            <span>Menampilkan {{ $patients->firstItem() ?? 0 }}–{{ $patients->lastItem() ?? 0 }} dari {{ $patients->total() }} data</span>
            @if ($patients->hasPages())
                <div class="data-pagination-links">{{ $patients->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </section>

    <section id="data-poli" class="flow-panel">
        <div class="flow-panel-heading">
            <div><span class="eyebrow">LAYANAN KLINIK</span><h2>Kelola data poli</h2></div>
            <span class="section-count">{{ $polis->total() }} poli</span>
        </div>

        <form method="POST" action="{{ route('admin.poli.store') }}" class="flow-form poli-form poli-creation-form">
            @csrf
            <section class="poli-form-section">
                <h3>Informasi Poli</h3>
                <div class="poli-form-fields">
                    <label class="form-field"><span>Nama poli</span><input name="name" value="{{ old('name') }}" required></label>
                    <label class="form-field"><span>Slug (opsional)</span><input name="slug" value="{{ old('slug') }}" placeholder="dibuat-dari-nama"></label>
                    <label class="form-field"><span>Deskripsi</span><input name="description" value="{{ old('description') }}"></label>
                </div>
            </section>

            <section class="poli-form-section">
                <h3>Informasi Dokter</h3>
                <div class="poli-form-fields">
                    <label class="form-field"><span>Nama dokter</span><input name="dokter[name]" value="{{ old('dokter.name') }}" required></label>
                    <label class="form-field"><span>Spesialisasi</span><input name="dokter[specialty]" value="{{ old('dokter.specialty') }}"></label>
                    <label class="form-field"><span>Nomor telepon (opsional)</span><input name="dokter[phone]" type="tel" value="{{ old('dokter.phone') }}"></label>
                </div>
            </section>

            <section class="poli-form-section poli-schedule-section">
                <h3>Jadwal Praktik</h3>
                <div class="poli-schedule-entry">
                    <label class="form-field"><span>Hari praktik</span><input type="text" name="jadwal[hari]" value="{{ old('jadwal.hari') }}" placeholder="Contoh: Senin-Jumat" required></label>
                    <label class="form-field"><span>Jam mulai</span><input type="time" name="jadwal[jam_mulai]" value="{{ old('jadwal.jam_mulai') }}" required></label>
                    <label class="form-field"><span>Jam selesai</span><input type="time" name="jadwal[jam_selesai]" value="{{ old('jadwal.jam_selesai') }}" required></label>
                </div>
            </section>

            <button class="button-primary poli-form-submit" type="submit">Tambah Poli <span aria-hidden="true">+</span></button>
        </form>

        <form method="GET" action="{{ route('dashboard') }}" class="data-search-form" role="search" aria-label="Cari data poli">
            @if ($searches['user_search'] !== '')
                <input type="hidden" name="user_search" value="{{ $searches['user_search'] }}">
            @endif
            @if ($searches['patient_search'] !== '')
                <input type="hidden" name="patient_search" value="{{ $searches['patient_search'] }}">
            @endif
            <label class="data-search-input-wrap">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                <input class="data-search-input" type="search" name="poli_search" value="{{ $searches['poli_search'] }}" maxlength="255" placeholder="Cari poli..." aria-label="Cari poli berdasarkan nama atau deskripsi">
            </label>
            <button class="button-secondary" type="submit">Cari</button>
        </form>

        <div class="flow-table-wrap">
            <table class="flow-table">
                <thead><tr><th>Nama poli</th><th>Slug</th><th>Riwayat antrean</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse ($polis as $poli)
                        <tr>
                            <td><strong>{{ $poli->name }}</strong></td>
                            <td>{{ $poli->slug }}</td>
                            <td>{{ $poli->antrians_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.poli.destroy', $poli) }}" onsubmit="return confirm('Hapus poli ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="button-danger" type="submit" @disabled($poli->antrians_count > 0)>Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="flow-empty">Data tidak ditemukan</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="data-pagination">
            <span>Menampilkan {{ $polis->firstItem() ?? 0 }}–{{ $polis->lastItem() ?? 0 }} dari {{ $polis->total() }} data</span>
            @if ($polis->hasPages())
                <div class="data-pagination-links">{{ $polis->onEachSide(1)->links() }}</div>
            @endif
        </div>
    </section>
</x-layouts::clinic>
