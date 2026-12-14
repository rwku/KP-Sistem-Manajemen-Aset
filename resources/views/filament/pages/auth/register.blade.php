<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        {{-- Left Column: Registration Form --}}
        <main class="sma-auth-left" aria-label="Formulir Pendaftaran Akun">
            <header>
                <a href="{{ filament()->getLoginUrl() }}" class="sma-wordmark">
                    <img
                        src="{{ asset('images/logo-unsada.png') }}"
                        alt="Logo Universitas Darma Persada"
                        class="sma-wordmark-logo"
                    >
                    <span class="sma-wordmark-text">
                        <span class="sma-wordmark-title">Sistem Manajemen Aset</span>
                        <span class="sma-wordmark-sub">UPT-IJK &middot; Universitas Darma Persada</span>
                    </span>
                </a>
            </header>

            <section class="sma-form-wrap">
                <h1 class="sma-form-title">Daftar Akun</h1>
                <p class="sma-form-desc">
                    Buat akun baru lalu verifikasi email menggunakan kode OTP 6 digit untuk mengaktifkan akses.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
                </div>

                <div class="sma-alt-action">
                    <span>
                        Sudah memiliki akun?
                        <a href="{{ filament()->getLoginUrl() }}" class="sma-link">Masuk ke sistem</a>
                    </span>
                    <a href="{{ route('filament.admin.auth.verify-otp') }}" class="sma-link">Verifikasi OTP</a>
                </div>

                <p class="sma-help-note">
                    Setelah verifikasi OTP berhasil, akun aktif dengan peran default <strong>Viewer</strong>. Super Admin dapat menyesuaikan peran &amp; satker Anda kapan saja.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: Registration Flow Summary --}}
        <aside class="sma-auth-right" aria-label="Alur Pendaftaran Akun">
            <div class="sma-inst-brand">
                <img
                    src="{{ asset('images/logo-unsada.png') }}"
                    alt="Logo Universitas Darma Persada"
                    class="sma-inst-logo"
                >
                <div class="sma-inst-kicker">Universitas Darma Persada &middot; UPT-IJK</div>
            </div>

            <div class="sma-ledger-body">
                <p class="sma-ledger-lead">
                    Pendaftaran terverifikasi dengan kode OTP satu kali kirim melalui email.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Langkah 1</dt>
                        <dd class="sma-spec-val">Isi nama lengkap, username, email, satker, dan kata sandi</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Langkah 2</dt>
                        <dd class="sma-spec-val">Masukkan 6 digit kode OTP yang dikirim ke alamat email Anda</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Langkah 3</dt>
                        <dd class="sma-spec-val">Akun langsung aktif dengan peran Viewer pada satker pilihan</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Pendaftaran &amp; Verifikasi OTP</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
