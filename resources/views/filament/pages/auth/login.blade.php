<x-filament-panels::page.simple>
    <div class="sma-login-root">
        <style>
            .fi-simple-layout {
                background-color: #f1f5f9 !important;
                background-image:
                    radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.08) 0%, transparent 45%),
                    radial-gradient(circle at 85% 85%, rgba(14, 165, 233, 0.07) 0%, transparent 45%),
                    radial-gradient(rgba(15, 23, 42, 0.06) 1px, transparent 1px) !important;
                background-size: 100% 100%, 100% 100%, 24px 24px !important;
                min-height: 100vh !important;
            }

            .dark .fi-simple-layout {
                background-color: #060b16 !important;
                background-image:
                    radial-gradient(circle at 15% 15%, rgba(37, 99, 235, 0.16) 0%, transparent 45%),
                    radial-gradient(circle at 85% 85%, rgba(14, 165, 233, 0.12) 0%, transparent 45%),
                    radial-gradient(rgba(148, 163, 184, 0.08) 1px, transparent 1px) !important;
                background-size: 100% 100%, 100% 100%, 24px 24px !important;
            }

            .fi-simple-main-ctn {
                padding: 24px 16px !important;
                align-items: center !important;
                justify-content: center !important;
            }

            .fi-simple-main {
                max-width: 940px !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 auto !important;
                background: transparent !important;
                box-shadow: none !important;
                --tw-ring-shadow: 0 0 #0000 !important;
                border: none !important;
                overflow: visible !important;
            }

            .fi-simple-page-content {
                gap: 0 !important;
            }

            .sma-login-card {
                display: grid;
                grid-template-columns: 1.08fr 1fr;
                width: 100%;
                border-radius: 20px;
                overflow: hidden;
                background: #ffffff;
                border: 1px solid rgba(15, 23, 42, 0.08);
                box-shadow:
                    0 24px 60px -16px rgba(15, 23, 42, 0.16),
                    0 4px 16px -4px rgba(15, 23, 42, 0.06);
            }

            .dark .sma-login-card {
                background: #0f172a;
                border: 1px solid rgba(255, 255, 255, 0.1);
                box-shadow:
                    0 28px 64px -16px rgba(0, 0, 0, 0.65),
                    0 0 0 1px rgba(255, 255, 255, 0.06);
            }

            /* Left Brand Showcase Panel */
            .sma-brand-panel {
                position: relative;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                padding: 44px 40px;
                color: #f8fafc;
                background:
                    radial-gradient(circle at 0% 0%, rgba(59, 130, 246, 0.28) 0%, transparent 55%),
                    radial-gradient(circle at 100% 100%, rgba(14, 165, 233, 0.2) 0%, transparent 50%),
                    linear-gradient(155deg, #0f172a 0%, #172554 62%, #0c192d 100%);
                overflow: hidden;
            }

            .sma-brand-grid {
                position: absolute;
                inset: 0;
                background-image:
                    linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                    linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
                background-size: 32px 32px;
                mask-image: radial-gradient(circle at 30% 30%, black 20%, transparent 80%);
                pointer-events: none;
            }

            .sma-brand-top {
                position: relative;
                z-index: 1;
            }

            .sma-logo-row {
                display: flex;
                align-items: center;
                gap: 14px;
                margin-bottom: 36px;
            }

            .sma-logo-mark {
                width: 44px;
                height: 44px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
                box-shadow:
                    0 8px 20px -4px rgba(37, 99, 235, 0.55),
                    inset 0 1px 0 rgba(255, 255, 255, 0.35);
                flex-shrink: 0;
            }

            .sma-logo-name {
                font-size: 16px;
                font-weight: 700;
                letter-spacing: -0.01em;
                color: #ffffff;
                line-height: 1.25;
            }

            .sma-logo-tag {
                font-size: 11.5px;
                font-weight: 500;
                color: #93c5fd;
                letter-spacing: 0.02em;
                margin-top: 2px;
            }

            .sma-brand-headline {
                font-size: 26px;
                font-weight: 700;
                line-height: 1.28;
                letter-spacing: -0.025em;
                color: #ffffff;
                margin: 0 0 14px 0;
            }

            .sma-brand-desc {
                font-size: 14px;
                line-height: 1.65;
                color: #cbd5e1;
                margin: 0 0 32px 0;
            }

            .sma-feature-list {
                display: flex;
                flex-direction: column;
                gap: 16px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .sma-feature-item {
                display: flex;
                align-items: flex-start;
                gap: 12px;
            }

            .sma-feature-icon {
                width: 32px;
                height: 32px;
                border-radius: 9px;
                background: rgba(255, 255, 255, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.12);
                display: flex;
                align-items: center;
                justify-content: center;
                color: #60a5fa;
                flex-shrink: 0;
                margin-top: 1px;
            }

            .sma-feature-title {
                font-size: 13.5px;
                font-weight: 600;
                color: #f8fafc;
                line-height: 1.35;
            }

            .sma-feature-sub {
                font-size: 12.5px;
                color: #94a3b8;
                line-height: 1.45;
                margin-top: 2px;
            }

            .sma-brand-footer {
                position: relative;
                z-index: 1;
                margin-top: 36px;
                padding-top: 18px;
                border-top: 1px solid rgba(255, 255, 255, 0.1);
                display: flex;
                align-items: center;
                justify-content: space-between;
                font-size: 12px;
                color: #94a3b8;
            }

            .sma-status-dot {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: #cbd5e1;
                font-weight: 500;
            }

            .sma-status-dot::before {
                content: '';
                width: 7px;
                height: 7px;
                border-radius: 9999px;
                background: #34d399;
                box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.22);
            }

            /* Right Form Panel */
            .sma-form-panel {
                display: flex;
                flex-direction: column;
                justify-content: center;
                padding: 48px 44px;
                background: #ffffff;
            }

            .dark .sma-form-panel {
                background: #0f172a;
            }

            .sma-mobile-brand {
                display: none;
                align-items: center;
                gap: 12px;
                margin-bottom: 24px;
            }

            .sma-form-header {
                margin-bottom: 28px;
            }

            .sma-eyebrow {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 10px;
                border-radius: 9999px;
                background: rgba(37, 99, 235, 0.08);
                color: #1d4ed8;
                font-size: 11.5px;
                font-weight: 600;
                letter-spacing: 0.02em;
                margin-bottom: 14px;
            }

            .dark .sma-eyebrow {
                background: rgba(59, 130, 246, 0.16);
                color: #93c5fd;
            }

            .sma-form-title {
                font-size: 24px;
                font-weight: 700;
                letter-spacing: -0.02em;
                color: #0f172a;
                margin: 0 0 6px 0;
                line-height: 1.25;
            }

            .dark .sma-form-title {
                color: #f8fafc;
            }

            .sma-form-subtitle {
                font-size: 14px;
                color: #64748b;
                line-height: 1.55;
                margin: 0;
            }

            .dark .sma-form-subtitle {
                color: #94a3b8;
            }

            /* Polish Filament Inputs & Primary Button inside Login Form */
            .sma-form-body .fi-input-wrp {
                border-radius: 10px !important;
                transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
            }

            .sma-form-body .fi-btn.fi-color-primary {
                border-radius: 10px !important;
                padding-top: 11px !important;
                padding-bottom: 11px !important;
                font-weight: 600 !important;
                font-size: 14px !important;
                box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.55) !important;
                transition: transform 0.15s ease, box-shadow 0.15s ease !important;
            }

            .sma-form-body .fi-btn.fi-color-primary:hover {
                transform: translateY(-1px);
                box-shadow: 0 12px 24px -6px rgba(37, 99, 235, 0.62) !important;
            }

            .sma-form-footer {
                margin-top: 26px;
                padding-top: 18px;
                border-top: 1px solid #f1f5f9;
                display: flex;
                align-items: center;
                gap: 8px;
                font-size: 12px;
                line-height: 1.5;
                color: #64748b;
            }

            .dark .sma-form-footer {
                border-top-color: rgba(255, 255, 255, 0.08);
                color: #94a3b8;
            }

            @media (max-width: 860px) {
                .sma-login-card {
                    grid-template-columns: 1fr;
                    max-width: 440px;
                    margin: 0 auto;
                }

                .sma-brand-panel {
                    display: none;
                }

                .sma-mobile-brand {
                    display: flex;
                }

                .sma-form-panel {
                    padding: 36px 28px;
                }
            }
        </style>

        <div class="sma-login-card">
            {{-- Left Brand Showcase --}}
            <aside class="sma-brand-panel" aria-label="Informasi Sistem Manajemen Aset">
                <div class="sma-brand-grid" aria-hidden="true"></div>

                <div class="sma-brand-top">
                    <div class="sma-logo-row">
                        <div class="sma-logo-mark" aria-hidden="true">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                                <path d="m3.3 7 8.7 5 8.7-5" />
                                <path d="M12 22V12" />
                            </svg>
                        </div>
                        <div>
                            <div class="sma-logo-name">Sistem Manajemen Aset</div>
                            <div class="sma-logo-tag">Asset &amp; Depreciation Control Panel</div>
                        </div>
                    </div>

                    <h2 class="sma-brand-headline">
                        Kelola inventaris, peminjaman, dan depresiasi dalam satu panel.
                    </h2>
                    <p class="sma-brand-desc">
                        Pantau kondisi fisik, riwayat perawatan, status penggunaan, serta nilai buku aset secara akurat dan terdokumentasi.
                    </p>

                    <ul class="sma-feature-list">
                        <li class="sma-feature-item">
                            <span class="sma-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="7" height="7" x="3" y="3" rx="1" />
                                    <rect width="7" height="7" x="14" y="3" rx="1" />
                                    <rect width="7" height="7" x="14" y="14" rx="1" />
                                    <rect width="7" height="7" x="3" y="14" rx="1" />
                                </svg>
                            </span>
                            <div>
                                <div class="sma-feature-title">Inventaris &amp; Peminjaman Terpusat</div>
                                <div class="sma-feature-sub">Lacak lokasi, kondisi fisik, dan penanggung jawab setiap unit aset.</div>
                            </div>
                        </li>
                        <li class="sma-feature-item">
                            <span class="sma-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 3v18h18" />
                                    <path d="m19 9-5 5-4-4-3 3" />
                                </svg>
                            </span>
                            <div>
                                <div class="sma-feature-title">Kalkulasi Depresiasi Otomatis &amp; Fleksibel</div>
                                <div class="sma-feature-sub">Jadwal penyusutan tahunan garis lurus yang dapat disesuaikan dengan kondisi lapangan.</div>
                            </div>
                        </li>
                        <li class="sma-feature-item">
                            <span class="sma-feature-icon" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                    <polyline points="14 2 14 8 20 8" />
                                    <line x1="16" x2="8" y1="13" y2="13" />
                                    <line x1="16" x2="8" y1="17" y2="17" />
                                </svg>
                            </span>
                            <div>
                                <div class="sma-feature-title">Log Maintenance &amp; Ekspor Laporan</div>
                                <div class="sma-feature-sub">Catat riwayat servis berkala serta unduh rekap aset ke format PDF &amp; Excel.</div>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="sma-brand-footer">
                    <span>&copy; {{ date('Y') }} Sistem Manajemen Aset</span>
                    <span class="sma-status-dot">Sistem Aktif</span>
                </div>
            </aside>

            {{-- Right Login Form --}}
            <section class="sma-form-panel" aria-label="Formulir Masuk">
                <div class="sma-mobile-brand">
                    <div class="sma-logo-mark" style="width: 38px; height: 38px; border-radius: 10px;" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                            <path d="m3.3 7 8.7 5 8.7-5" />
                            <path d="M12 22V12" />
                        </svg>
                    </div>
                    <div>
                        <div style="font-size: 15px; font-weight: 700; color: inherit; line-height: 1.2;">Sistem Manajemen Aset</div>
                        <div style="font-size: 11.5px; color: #64748b;">Portal Administrasi</div>
                    </div>
                </div>

                <div class="sma-form-header">
                    <div class="sma-eyebrow">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                            <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                        </svg>
                        Portal Akses Internal
                    </div>
                    <h1 class="sma-form-title">Selamat Datang Kembali</h1>
                    <p class="sma-form-subtitle">
                        Masuk dengan username atau email dan kata sandi terdaftar untuk mengelola data aset.
                    </p>
                </div>

                <div class="sma-form-body">
                    {{ $this->content }}
                </div>

                <div class="sma-form-footer">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; color: #3b82f6;" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    </svg>
                    <span>Akses terbatas untuk petugas berwenang. Hubungi administrator jika membutuhkan akun atau reset kata sandi.</span>
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page.simple>
