<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        {{-- Left Column: Request Password Reset Form --}}
        <main class="sma-auth-left" aria-label="Formulir Lupa Kata Sandi">
            <header class="sma-auth-header">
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
                <h1 class="sma-form-title">Lupa Kata Sandi</h1>
                <p class="sma-form-desc">
                    Masukkan alamat email akun Anda yang terdaftar. Kami akan mengirimkan tautan aman untuk mengatur ulang kata sandi.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
                </div>

                <div class="sma-alt-action">
                    <span>
                        Sudah ingat kata sandi?
                        <a href="{{ filament()->getLoginUrl() }}" class="sma-link">Kembali ke Masuk</a>
                    </span>
                </div>

                <p class="sma-help-note">
                    Belum menerima email dalam beberapa menit? Periksa folder <strong>Spam</strong> atau hubungi administrator UPT-IJK jika akun Anda nonaktif.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: Password Recovery Guide --}}
        <aside class="sma-auth-right" aria-label="Panduan Pemulihan Akses">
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
                    Pemulihan akses akun terlindungi dengan tautan bertanda tangan digital dan masa berlaku terbatas.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Langkah 1</dt>
                        <dd class="sma-spec-val">Masukkan alamat email akun aktif yang terdaftar di sistem</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Langkah 2</dt>
                        <dd class="sma-spec-val">Buka email dari Sistem Manajemen Aset dan klik tombol reset</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Masa Berlaku</dt>
                        <dd class="sma-spec-val">Tautan berlaku selama 60 menit dan hanya dapat dipakai satu kali</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Pemulihan Kata Sandi</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
