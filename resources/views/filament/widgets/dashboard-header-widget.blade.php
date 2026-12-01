<x-filament-widgets::widget>
    <div class="sma-dash-bar">
        <style>
            .sma-dash-bar {
                --db-bg: #ffffff;
                --db-border: #e4e4e7;
                --db-ink: #09090b;
                --db-muted: #71717a;
                --db-chip-bg: #f4f4f5;
                --db-chip-ink: #27272a;
                --db-btn-bg: #18181b;
                --db-btn-ink: #fafafa;
                --db-btn-sec-bg: #ffffff;
                --db-btn-sec-ink: #18181b;

                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                padding: 18px 22px;
                border-radius: 12px;
                background: var(--db-bg);
                border: 1px solid var(--db-border);
            }

            .dark .sma-dash-bar {
                --db-bg: #18181b;
                --db-border: rgba(255, 255, 255, 0.1);
                --db-ink: #f4f4f5;
                --db-muted: #a1a1aa;
                --db-chip-bg: rgba(255, 255, 255, 0.08);
                --db-chip-ink: #e4e4e7;
                --db-btn-bg: #f4f4f5;
                --db-btn-ink: #09090b;
                --db-btn-sec-bg: rgba(255, 255, 255, 0.05);
                --db-btn-sec-ink: #e4e4e7;
            }

            .sma-dash-identity {
                display: flex;
                flex-direction: column;
                gap: 6px;
            }

            .sma-dash-top-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 10px;
            }

            .sma-dash-name {
                font-size: 16px;
                font-weight: 600;
                letter-spacing: -0.015em;
                color: var(--db-ink);
                margin: 0;
                line-height: 1.3;
            }

            .sma-dash-chip {
                display: inline-flex;
                align-items: center;
                padding: 2px 9px;
                border-radius: 6px;
                font-size: 11.5px;
                font-weight: 500;
                background: var(--db-chip-bg);
                color: var(--db-chip-ink);
                border: 1px solid var(--db-border);
            }

            .sma-dash-meta {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
                font-size: 12.5px;
                color: var(--db-muted);
            }

            .sma-dash-actions {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }

            .sma-dash-btn {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 8px 14px;
                border-radius: 8px;
                font-size: 13px;
                font-weight: 500;
                text-decoration: none;
                line-height: 1.2;
                transition: opacity 0.15s ease;
                border: 1px solid var(--db-border);
                background: var(--db-btn-sec-bg);
                color: var(--db-btn-sec-ink);
            }

            .sma-dash-btn:hover {
                opacity: 0.85;
            }

            .sma-dash-btn-primary {
                background: var(--db-btn-bg);
                color: var(--db-btn-ink);
                border-color: transparent;
            }
        </style>

        <div class="sma-dash-identity">
            <div class="sma-dash-top-row">
                <h2 class="sma-dash-name">{{ $userName }}</h2>
                @forelse($assignments as $badge)
                    <span class="sma-dash-chip">{{ $badge }}</span>
                @empty
                    <span class="sma-dash-chip">Akses Standar</span>
                @endforelse
            </div>
            <div class="sma-dash-meta">
                <span>Cakupan: <strong style="color: var(--db-ink); font-weight: 500;">{{ $scopeLabel }}</strong></span>
                <span>&middot;</span>
                <span>{{ $tanggalHariIni }}</span>
            </div>
        </div>

        <div class="sma-dash-actions">
            @if($canCreateAsset)
                <a href="{{ $createAssetUrl }}" class="sma-dash-btn sma-dash-btn-primary">
                    + Tambah Aset
                </a>
            @endif

            @if($canExport)
                <a href="{{ $exportPdfUrl }}" target="_blank" class="sma-dash-btn">
                    Unduh Rekap PDF
                </a>
            @endif

            <a href="{{ $assetsUrl }}" class="sma-dash-btn">
                Daftar Aset
            </a>
        </div>
    </div>
</x-filament-widgets::widget>
