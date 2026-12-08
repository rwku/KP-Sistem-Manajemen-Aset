<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        {{-- Left Column: Login Form --}}
        <main class="sma-auth-left" aria-label="Formulir Masuk">
            <header class="sma-auth-header">
                <div class="sma-wordmark">
                    <span class="sma-wordmark-mark" aria-hidden="true">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                            <rect x="2" y="2" width="12" height="12" rx="1.5" />
                            <line x1="2" y1="6.5" x2="14" y2="6.5" />
                            <line x1="6.5" y1="6.5" x2="6.5" y2="14" />
                        </svg>
                    </span>
                    <span>Sistem Manajemen Aset</span>
                </div>

                @if (filled(config('app.portal_url')))
                    <a href="{{ config('app.portal_url') }}" class="sma-portal-back">
                        <span aria-hidden="true">&larr;</span>
                        <span>Portal UPT-IJK</span>
                    </a>
                @endif
            </header>

            <section class="sma-form-wrap">
                <h1 class="sma-form-title">Masuk</h1>
                <p class="sma-form-desc">
                    Gunakan username atau email yang terdaftar pada satuan kerja Anda.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
                </div>

                <div class="sma-alt-action">
                    @if (filament()->hasRegistration())
                        <span>
                            Belum memiliki akun?
                            <a href="{{ filament()->getRegistrationUrl() }}" class="sma-link">Daftar sekarang</a>
                        </span>
                    @endif
                    <a href="{{ route('filament.admin.auth.verify-otp') }}" class="sma-link">Verifikasi OTP</a>
                </div>

                <p class="sma-help-note">
                    Kendala akses, lupa kata sandi, atau akun nonaktif? Hubungi administrator UPT-IJK.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: Quiet Institutional Spec Sheet --}}
        <aside class="sma-auth-right" aria-label="Ringkasan Sistem">
            <div class="sma-inst-kicker">Universitas Darma Persada &middot; UPT-IJK</div>

            <div class="sma-ledger-body">
                <p class="sma-ledger-lead">
                    Pencatatan inventaris, peminjaman, pemeliharaan, dan penyusutan nilai buku.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Hak Akses</dt>
                        <dd class="sma-spec-val">Berbasis peran, jenjang jabatan &amp; cakupan unit</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Nilai Buku</dt>
                        <dd class="sma-spec-val">Garis lurus otomatis dengan penyesuaian lapangan</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Pelaporan</dt>
                        <dd class="sma-spec-val">Ekspor rekap aset format PDF &amp; Excel (.xlsx)</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Portal Inventaris Internal</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
