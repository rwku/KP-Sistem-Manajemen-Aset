@php
    use App\Models\Role;

    $currentUser = \Filament\Facades\Filament::auth()->user();
    $assignments = $this->assignments;
    $currentAssignmentId = $this->currentAssignmentId;
    $isPending = $this->isPendingSelection;
@endphp

<x-filament-panels::page.simple>
    <div class="sma-auth">
        @include('filament.pages.auth.partials.auth-styles')

        <style>
            .sma-role-list {
                display: flex;
                flex-direction: column;
                gap: 12px;
                margin-top: 6px;
            }

            .sma-role-card {
                width: 100%;
                text-align: left;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                padding: 15px 16px;
                border-radius: 10px;
                background: var(--auth-panel);
                border: 1.5px solid var(--auth-border);
                color: var(--auth-ink);
                cursor: pointer;
                transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.12s ease;
            }

            .sma-role-card:hover {
                border-color: var(--auth-accent);
                background: var(--auth-bg);
                transform: translateY(-1px);
            }

            .sma-role-card.is-current {
                border-color: var(--auth-accent);
                background: rgba(37, 99, 235, 0.06);
            }

            .dark .sma-role-card.is-current {
                background: rgba(59, 130, 246, 0.14);
            }

            .sma-role-info {
                display: flex;
                flex-direction: column;
                gap: 4px;
                min-width: 0;
            }

            .sma-role-head {
                display: flex;
                align-items: center;
                gap: 8px;
                flex-wrap: wrap;
            }

            .sma-role-name {
                font-size: 14.5px;
                font-weight: 600;
                color: var(--auth-ink);
            }

            .sma-role-badge {
                display: inline-flex;
                align-items: center;
                padding: 2px 8px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 600;
                background: rgba(37, 99, 235, 0.12);
                color: var(--auth-accent);
            }

            .sma-role-active-pill {
                display: inline-flex;
                align-items: center;
                padding: 2px 8px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 600;
                background: rgba(16, 185, 129, 0.14);
                color: #059669;
            }

            .dark .sma-role-active-pill {
                color: #34d399;
            }

            .sma-role-satker {
                font-size: 13px;
                color: var(--auth-body);
                line-height: 1.4;
            }

            .sma-role-scope {
                font-size: 11.5px;
                color: var(--auth-muted);
            }

            .sma-role-arrow {
                color: var(--auth-muted);
                flex-shrink: 0;
                transition: transform 0.15s ease, color 0.15s ease;
            }

            .sma-role-card:hover .sma-role-arrow {
                color: var(--auth-accent);
                transform: translateX(3px);
            }
        </style>

        {{-- Left Column: Role / Satker Switcher --}}
        <main class="sma-auth-left" aria-label="Pilih Jabatan Aktif">
            <header class="sma-auth-header">
                <div class="sma-wordmark">
                    <img
                        src="{{ asset('images/logo-unsada.png') }}"
                        alt="Logo Universitas Darma Persada"
                        class="sma-wordmark-logo"
                    >
                    <span class="sma-wordmark-text">
                        <span class="sma-wordmark-title">Sistem Manajemen Aset</span>
                        <span class="sma-wordmark-sub">UPT-IJK &middot; Universitas Darma Persada</span>
                    </span>
                </div>
            </header>

            <section class="sma-form-wrap" style="max-width: 440px;">
                <h1 class="sma-form-title">Pilih Jabatan Aktif</h1>
                <p class="sma-form-desc">
                    Halo, <strong>{{ $currentUser?->name }}</strong>. Akun Anda memiliki {{ $assignments->count() }} jabatan aktif. Pilih peran dan satuan kerja yang ingin digunakan pada sesi ini:
                </p>

                <div class="sma-role-list" role="list">
                    @foreach ($assignments as $assignment)
                        @php
                            $isCurrent = $currentAssignmentId === $assignment->id;
                            $scopeText = ($assignment->role?->scope_data === Role::SCOPE_SEMUA_SATKER)
                                ? 'Cakupan: Semua Satker (Lintas Unit)'
                                : 'Cakupan: Satker '.$assignment->satker?->kode_satker;
                        @endphp
                        <button
                            type="button"
                            role="listitem"
                            wire:click="selectAssignment({{ $assignment->id }})"
                            wire:loading.attr="disabled"
                            class="sma-role-card {{ $isCurrent ? 'is-current' : '' }}"
                        >
                            <span class="sma-role-info">
                                <span class="sma-role-head">
                                    <span class="sma-role-name">{{ $assignment->role?->name ?? 'Peran' }}</span>
                                    <span class="sma-role-badge">{{ $assignment->satker?->kode_satker ?? '-' }}</span>
                                    @if ($isCurrent)
                                        <span class="sma-role-active-pill">Sedang Aktif</span>
                                    @endif
                                </span>
                                <span class="sma-role-satker">{{ $assignment->satker?->nama_satker ?? '-' }}</span>
                                <span class="sma-role-scope">{{ $scopeText }}</span>
                            </span>

                            <span class="sma-role-arrow" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="sma-alt-action" style="margin-top: 22px;">
                    @if (! $isPending)
                        <a href="{{ \Filament\Facades\Filament::getUrl() }}" class="sma-link">&larr; Kembali ke Dasbor</a>
                    @else
                        <span></span>
                    @endif

                    <button type="button" wire:click="logout" class="sma-link">
                        Keluar / Ganti Akun
                    </button>
                </div>

                <p class="sma-help-note">
                    Hak akses menu, data aset, dan laporan akan mengikuti jabatan yang dipilih. Anda dapat berpindah jabatan kapan saja melalui menu <strong>Ganti Jabatan</strong> di pojok kanan atas.
                </p>
            </section>

            <footer class="sma-colophon">
                &copy; {{ date('Y') }} Universitas Darma Persada
            </footer>
        </main>

        {{-- Right Column: Kampus UNSADA Photo & Multi-Role Info --}}
        <aside class="sma-auth-right" aria-label="Informasi Rangkap Jabatan">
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
                    Pemisahan konteks jabatan menjaga kejelasan wewenang dan ruang lingkup data setiap unit kerja.
                </p>

                <dl class="sma-spec-list">
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Menu &amp; Aksi</dt>
                        <dd class="sma-spec-val">Otomatis menyesuaikan hak akses jabatan yang dipilih</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Ruang Lingkup</dt>
                        <dd class="sma-spec-val">Data aset &amp; laporan terfilter sesuai cakupan satker aktif</dd>
                    </div>
                    <div class="sma-spec-row">
                        <dt class="sma-spec-term">Fleksibel</dt>
                        <dd class="sma-spec-val">Dapat berganti jabatan sewaktu-waktu tanpa login ulang</dd>
                    </div>
                </dl>
            </div>

            <div class="sma-right-foot">
                <span>Konteks Jabatan Aktif</span>
                <span>v1.0</span>
            </div>
        </aside>
    </div>
</x-filament-panels::page.simple>
