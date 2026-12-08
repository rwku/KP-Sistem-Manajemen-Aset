<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        {{-- Left Column: Verify OTP Form --}}
        <main class="sma-auth-left" aria-label="Formulir Verifikasi Kode OTP">
            <header>
                <a href="{{ filament()->getLoginUrl() }}" class="sma-wordmark">
                    <span class="sma-wordmark-mark" aria-hidden="true">
                        <svg width="12" height="12" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6">
                            <rect x="2" y="2" width="12" height="12" rx="1.5" />
                            <line x1="2" y1="6.5" x2="14" y2="6.5" />
                            <line x1="6.5" y1="6.5" x2="6.5" y2="14" />
                        </svg>
                    </span>
                    <span>Sistem Manajemen Aset</span>
                </a>
            </header>

            <section class="sma-form-wrap">
                <h1 class="sma-form-title">Verifikasi Kode OTP</h1>
                <p class="sma-form-desc">
                    Masukkan 6 digit kode verifikasi yang dikirim ke email Anda. Kode berlaku selama 10 menit.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
                </div>

                <div class="sma-alt-action">
                    <button type="button" wire:click="resendOtp" wire:loading.attr="disabled" class="sma-link">
                        <span wire:loading.remove wire:target="resendOtp">Kirim ulang kode OTP</span>
                        <span wire:loading wire:target="resendOtp">Mengirim kode...</span>
                    </button>

                    <a href="{{ filament()->getLoginUrl() }}" class="sma-link">Kembali ke Masuk</a>
                </div>

                <p class="sma-help-note">
                    Belum menerima email? Periksa folder spam atau klik <strong>Kirim ulang kode OTP</strong> setelah 60 detik.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: OTP Security Spec --}}
        <aside class="sma-auth-right" aria-label="Ketentuan Keamanan OTP">
            <div class="sma-inst-kicker">Universitas Darma Persada &middot; UPT-IJK</div>

            <div class="sma-ledger-body">
                <p class="sma-ledger-lead">
                    Verifikasi identitas menjaga integritas data inventaris antar satuan kerja.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Masa Berlaku</dt>
                        <dd class="sma-spec-val">10 menit sejak kode OTP diterbitkan</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Batas Coba</dt>
                        <dd class="sma-spec-val">Maksimal 5 kali percobaan per kode OTP</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Keamanan</dt>
                        <dd class="sma-spec-val">Kode disimpan dalam bentuk hash dan hanya berlaku satu kali</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Verifikasi Email (OTP)</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
