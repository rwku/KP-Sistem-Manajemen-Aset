@php
    use Illuminate\Support\Facades\Storage;

    /** @var \App\Models\Asset $asset */
    $asset = $getRecord();
    $path = trim((string) ($asset->dokumen_pembelian ?? ''));
    $hasPath = $path !== '';
    $fileExists = $hasPath && ! str_contains($path, '..') && Storage::disk('public')->exists($path);

    $extension = $hasPath ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
    $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    $isPdf = $extension === 'pdf';
    $filename = $hasPath ? basename($path) : null;

    $fileSizeLabel = null;
    if ($fileExists) {
        $bytes = (int) Storage::disk('public')->size($path);
        $fileSizeLabel = $bytes >= 1048576
            ? number_format($bytes / 1048576, 2, ',', '.').' MB'
            : max(1, (int) round($bytes / 1024)).' KB';
    }

    $viewUrl = $fileExists ? route('admin.assets.purchase-document.view', $asset) : null;
    $downloadUrl = $fileExists ? route('admin.assets.purchase-document.download', $asset) : null;
@endphp

<div class="doc-root" style="width: 100%; box-sizing: border-box;">
    <style>
        .doc-root {
            --doc-bg: #f8fafc;
            --doc-surface: #ffffff;
            --doc-border: #e2e8f0;
            --doc-border-dashed: #cbd5e1;
            --doc-ink: #0f172a;
            --doc-muted: #64748b;
            --doc-btn-bg: #ffffff;
            --doc-btn-hover: #f1f5f9;
            --doc-btn-border: #cbd5e1;
            --doc-primary-bg: #2563eb;
            --doc-primary-hover: #1d4ed8;
            --doc-pdf-bg: #fef2f2;
            --doc-pdf-ink: #dc2626;
            --doc-pdf-border: #fecaca;
            --doc-img-bg: #eff6ff;
            --doc-img-ink: #2563eb;
            --doc-img-border: #bfdbfe;
            --doc-warn-bg: #fffbeb;
            --doc-warn-ink: #b45309;
            --doc-warn-border: #fde68a;
        }

        .dark .doc-root {
            --doc-bg: rgba(255, 255, 255, 0.03);
            --doc-surface: rgba(255, 255, 255, 0.05);
            --doc-border: rgba(255, 255, 255, 0.1);
            --doc-border-dashed: rgba(255, 255, 255, 0.16);
            --doc-ink: #f8fafc;
            --doc-muted: #94a3b8;
            --doc-btn-bg: rgba(255, 255, 255, 0.06);
            --doc-btn-hover: rgba(255, 255, 255, 0.12);
            --doc-btn-border: rgba(255, 255, 255, 0.16);
            --doc-primary-bg: #3b82f6;
            --doc-primary-hover: #2563eb;
            --doc-pdf-bg: rgba(220, 38, 38, 0.15);
            --doc-pdf-ink: #f87171;
            --doc-pdf-border: rgba(248, 113, 113, 0.3);
            --doc-img-bg: rgba(59, 130, 246, 0.15);
            --doc-img-ink: #60a5fa;
            --doc-img-border: rgba(96, 165, 250, 0.3);
            --doc-warn-bg: rgba(217, 119, 6, 0.15);
            --doc-warn-ink: #fbbf24;
            --doc-warn-border: rgba(251, 191, 36, 0.3);
        }

        .doc-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--doc-ink);
            margin-bottom: 8px;
        }

        .doc-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 14px 16px;
            border-radius: 12px;
            background: var(--doc-bg);
            border: 1px solid var(--doc-border);
        }

        .doc-card-empty {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            background: var(--doc-bg);
            border: 1px dashed var(--doc-border-dashed);
            color: var(--doc-muted);
            font-size: 0.875rem;
        }

        .doc-card-warn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 12px;
            background: var(--doc-warn-bg);
            border: 1px solid var(--doc-warn-border);
            color: var(--doc-warn-ink);
            font-size: 0.875rem;
        }

        .doc-main {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1 1 260px;
        }

        .doc-thumb-link {
            display: block;
            width: 72px;
            height: 72px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--doc-border);
            background: var(--doc-surface);
            flex-shrink: 0;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }

        .doc-thumb-link:hover {
            transform: scale(1.03);
            border-color: var(--doc-primary-bg);
        }

        .doc-thumb-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .doc-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .doc-icon-pdf {
            background: var(--doc-pdf-bg);
            color: var(--doc-pdf-ink);
            border: 1px solid var(--doc-pdf-border);
        }

        .doc-icon-file {
            background: var(--doc-img-bg);
            color: var(--doc-img-ink);
            border: 1px solid var(--doc-img-border);
        }

        .doc-meta {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .doc-name {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--doc-ink);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            max-width: 380px;
        }

        .doc-sub {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            font-size: 0.78rem;
            color: var(--doc-muted);
        }

        .doc-badge {
            display: inline-flex;
            align-items: center;
            padding: 1px 8px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }

        .doc-badge-pdf {
            background: var(--doc-pdf-bg);
            color: var(--doc-pdf-ink);
            border: 1px solid var(--doc-pdf-border);
        }

        .doc-badge-img {
            background: var(--doc-img-bg);
            color: var(--doc-img-ink);
            border: 1px solid var(--doc-img-border);
        }

        .doc-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .doc-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 13px;
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 500;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            white-space: nowrap;
        }

        .doc-btn-primary {
            background: var(--doc-primary-bg);
            color: #ffffff;
            border: 1px solid transparent;
        }

        .doc-btn-primary:hover {
            background: var(--doc-primary-hover);
        }

        .doc-btn-secondary {
            background: var(--doc-btn-bg);
            color: var(--doc-ink);
            border: 1px solid var(--doc-btn-border);
        }

        .doc-btn-secondary:hover {
            background: var(--doc-btn-hover);
        }
    </style>

    <div class="doc-label">Dokumen Pembelian</div>

    @if (! $hasPath)
        <div class="doc-card-empty">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
            </svg>
            <span>Belum ada dokumen pembelian yang diunggah.</span>
        </div>
    @elseif (! $fileExists)
        <div class="doc-card-warn">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <span>Berkas dokumen pembelian (<strong>{{ $filename }}</strong>) tidak ditemukan di penyimpanan server. Silakan unggah ulang melalui menu Edit.</span>
        </div>
    @else
        <div class="doc-card">
            <div class="doc-main">
                @if ($isImage)
                    <a
                        href="{{ $viewUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="doc-thumb-link"
                        title="Klik untuk melihat gambar ukuran penuh"
                    >
                        <img
                            src="{{ $viewUrl }}"
                            alt="Pratinjau Dokumen Pembelian {{ $asset->nama_aset }}"
                            class="doc-thumb-img"
                        >
                    </a>
                @elseif ($isPdf)
                    <div class="doc-icon-box doc-icon-pdf" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>
                @else
                    <div class="doc-icon-box doc-icon-file" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </div>
                @endif

                <div class="doc-meta">
                    <div class="doc-name" title="{{ $filename }}">{{ $filename }}</div>
                    <div class="doc-sub">
                        @if ($isPdf)
                            <span class="doc-badge doc-badge-pdf">PDF</span>
                        @elseif ($isImage)
                            <span class="doc-badge doc-badge-img">Gambar ({{ strtoupper($extension) }})</span>
                        @else
                            <span class="doc-badge doc-badge-img">{{ strtoupper($extension ?: 'FILE') }}</span>
                        @endif

                        @if ($fileSizeLabel)
                            <span>&middot; {{ $fileSizeLabel }}</span>
                        @endif
                        <span>&middot; Akses terproteksi RBAC</span>
                    </div>
                </div>
            </div>

            <div class="doc-actions">
                <a
                    href="{{ $viewUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="doc-btn doc-btn-primary"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span>{{ $isPdf ? 'Lihat PDF' : 'Lihat Penuh' }}</span>
                </a>

                <a
                    href="{{ $downloadUrl }}"
                    class="doc-btn doc-btn-secondary"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh</span>
                </a>
            </div>
        </div>
    @endif
</div>
