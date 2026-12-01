<x-filament-panels::page.simple>
    <div class="sma-auth">
        <style>
            .fi-simple-layout {
                background: #ffffff !important;
                min-height: 100vh !important;
            }

            .dark .fi-simple-layout {
                background: #09090b !important;
            }

            .fi-simple-main-ctn {
                padding: 0 !important;
                margin: 0 !important;
                min-height: 100vh !important;
                width: 100% !important;
                align-items: stretch !important;
                justify-content: stretch !important;
            }

            .fi-simple-main {
                max-width: none !important;
                width: 100% !important;
                min-height: 100vh !important;
                padding: 0 !important;
                margin: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
                --tw-ring-shadow: 0 0 #0000 !important;
                border: none !important;
                border-radius: 0 !important;
                overflow: visible !important;
            }

            .fi-simple-page,
            .fi-simple-page-content {
                min-height: 100vh !important;
                gap: 0 !important;
            }

            .sma-auth {
                --auth-bg: #ffffff;
                --auth-panel: #f7f7f8;
                --auth-border: #e4e4e7;
                --auth-border-soft: #ededf0;
                --auth-ink: #09090b;
                --auth-body: #3f3f46;
                --auth-muted: #71717a;
                --auth-btn-bg: #18181b;
                --auth-btn-hover: #27272a;
                --auth-btn-ink: #fafafa;
                --auth-accent: #2563eb;

                display: grid;
                grid-template-columns: 1.15fr 1fr;
                min-height: 100vh;
                width: 100%;
                background: var(--auth-bg);
                color: var(--auth-ink);
            }

            .dark .sma-auth {
                --auth-bg: #09090b;
                --auth-panel: #111114;
                --auth-border: #222226;
                --auth-border-soft: #1b1b1f;
                --auth-ink: #f4f4f5;
                --auth-body: #d4d4d8;
                --auth-muted: #8b8b94;
                --auth-btn-bg: #f4f4f5;
                --auth-btn-hover: #e4e4e7;
                --auth-btn-ink: #09090b;
                --auth-accent: #3b82f6;
            }

            /* Left: Flat Form Column */
            .sma-auth-left {
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 36px 48px;
                background: var(--auth-bg);
            }

            .sma-wordmark {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                font-size: 14px;
                font-weight: 600;
                letter-spacing: -0.01em;
                color: var(--auth-ink);
            }

            .sma-wordmark-mark {
                width: 22px;
                height: 22px;
                border-radius: 5px;
                border: 1.5px solid var(--auth-ink);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            .sma-form-wrap {
                width: 100%;
                max-width: 368px;
                margin: auto;
                padding: 40px 0;
            }

            .sma-form-title {
                font-size: 24px;
                font-weight: 600;
                letter-spacing: -0.025em;
                line-height: 1.2;
                color: var(--auth-ink);
                margin: 0 0 8px 0;
            }

            .sma-form-desc {
                font-size: 14px;
                line-height: 1.55;
                color: var(--auth-muted);
                margin: 0 0 28px 0;
            }

            /* Clean flat Filament overrides inside login */
            .sma-form-slot .fi-input-wrp {
                border-radius: 8px !important;
                box-shadow: none !important;
            }

            .sma-form-slot .fi-btn.fi-color-primary {
                border-radius: 8px !important;
                padding-top: 10px !important;
                padding-bottom: 10px !important;
                font-size: 14px !important;
                font-weight: 500 !important;
                background-color: var(--auth-btn-bg) !important;
                color: var(--auth-btn-ink) !important;
                box-shadow: none !important;
                border: 1px solid transparent !important;
                transition: background-color 0.15s ease !important;
            }

            .sma-form-slot .fi-btn.fi-color-primary:hover {
                background-color: var(--auth-btn-hover) !important;
            }

            .sma-help-note {
                margin-top: 24px;
                padding-top: 18px;
                border-top: 1px solid var(--auth-border-soft);
                font-size: 12.5px;
                line-height: 1.55;
                color: var(--auth-muted);
            }

            .sma-colophon {
                font-size: 12px;
                color: var(--auth-muted);
            }

            /* Right: Quiet Architectural Ledger Panel */
            .sma-auth-right {
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 48px 56px;
                background: var(--auth-panel);
                border-left: 1px solid var(--auth-border);
            }

            .sma-inst-kicker {
                font-size: 11.5px;
                font-weight: 500;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: var(--auth-muted);
            }

            .sma-ledger-body {
                max-width: 440px;
                margin: auto 0;
                padding: 32px 0;
            }

            .sma-ledger-lead {
                font-size: 22px;
                font-weight: 500;
                letter-spacing: -0.02em;
                line-height: 1.4;
                color: var(--auth-ink);
                margin: 0 0 36px 0;
            }

            .sma-spec-list {
                margin: 0;
                padding: 0;
                border-top: 1px solid var(--auth-border);
            }

            .sma-spec-row {
                display: grid;
                grid-template-columns: 132px 1fr;
                gap: 16px;
                padding: 14px 0;
                border-bottom: 1px solid var(--auth-border);
                font-size: 13px;
                line-height: 1.5;
            }

            .sma-spec-term {
                color: var(--auth-muted);
                font-weight: 400;
                margin: 0;
            }

            .sma-spec-val {
                color: var(--auth-body);
                font-weight: 500;
                margin: 0;
            }

            .sma-right-foot {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                font-size: 12px;
                color: var(--auth-muted);
                font-variant-numeric: tabular-nums;
            }

            @media (max-width: 900px) {
                .sma-auth {
                    grid-template-columns: 1fr;
                }

                .sma-auth-right {
                    display: none;
                }

                .sma-auth-left {
                    padding: 28px 24px;
                }
            }
        </style>

        {{-- Left Column: Login Form --}}
        <main class="sma-auth-left" aria-label="Formulir Masuk">
            <header>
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
            </header>

            <section class="sma-form-wrap">
                <h1 class="sma-form-title">Masuk</h1>
                <p class="sma-form-desc">
                    Gunakan username atau email yang terdaftar pada satuan kerja Anda.
                </p>

                <div class="sma-form-slot">
                    {{ $this->content }}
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
                    Pencatatan inventaris, peminjaman, pemeliharaan, dan penyusutan nilai buku lintas satuan kerja.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Satuan Kerja</dt>
                        <dd class="sma-spec-val">Rektorat, UPT-IJK, Keuangan, Umum, Fakultas</dd>
                    </div>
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
