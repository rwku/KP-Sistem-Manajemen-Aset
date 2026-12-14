<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        {{-- Left Column: Reset Password Form --}}
        <main class="sma-auth-left" aria-label="Formulir Atur Ulang Kata Sandi">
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
                <h1 class="sma-form-title">Atur Ulang Kata Sandi</h1>
                <p class="sma-form-desc">
                    Buat kata sandi baru minimal 8 karakter untuk mengamankan kembali akun Anda.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
                </div>

                <div class="sma-alt-action">
                    <a href="{{ filament()->getRequestPasswordResetUrl() }}" class="sma-link">Minta tautan baru</a>
                    <a href="{{ filament()->getLoginUrl() }}" class="sma-link">Kembali ke Masuk</a>
                </div>

                <p class="sma-help-note">
                    Setelah kata sandi disimpan, Anda akan diarahkan kembali ke halaman masuk untuk login dengan kata sandi baru.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: Security Tips --}}
        <aside class="sma-auth-right" aria-label="Ketentuan Kata Sandi">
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
                    Gunakan kata sandi yang kuat dan berbeda dari akun lain demi keamanan data inventaris.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Panjang</dt>
                        <dd class="sma-spec-val">Minimal 8 karakter dengan kombinasi huruf dan angka</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Token</dt>
                        <dd class="sma-spec-val">Token reset langsung hangus otomatis setelah digunakan</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Sesi</dt>
                        <dd class="sma-spec-val">Token pengingat sesi sebelumnya akan dirotasi otomatis</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Keamanan Akun</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
