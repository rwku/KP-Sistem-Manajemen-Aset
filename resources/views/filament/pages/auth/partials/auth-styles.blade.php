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

    .sma-auth-left {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 36px 48px;
        background: var(--auth-bg);
    }

    .sma-auth-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }

    .sma-portal-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        font-size: 12.5px;
        font-weight: 500;
        color: var(--auth-body);
        background: var(--auth-panel);
        border: 1px solid var(--auth-border);
        border-radius: 7px;
        text-decoration: none;
        transition: border-color 0.15s ease, color 0.15s ease, background 0.15s ease;
    }

    .sma-portal-back:hover {
        color: var(--auth-ink);
        border-color: var(--auth-ink);
    }

    .sma-wordmark {
        display: inline-flex;
        align-items: center;
        gap: 11px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: -0.01em;
        color: var(--auth-ink);
        text-decoration: none;
    }

    .sma-wordmark-logo {
        width: 38px;
        height: 38px;
        object-fit: contain;
        flex-shrink: 0;
        filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.08));
    }

    .sma-wordmark-text {
        display: flex;
        flex-direction: column;
        line-height: 1.25;
    }

    .sma-wordmark-title {
        font-size: 14px;
        font-weight: 600;
        color: var(--auth-ink);
    }

    .sma-wordmark-sub {
        font-size: 11.5px;
        font-weight: 400;
        color: var(--auth-muted);
    }

    .sma-form-wrap {
        width: 100%;
        max-width: 388px;
        margin: auto;
        padding: 32px 0;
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
        margin: 0 0 24px 0;
    }

    .sma-form-slot .fi-input-wrp {
        border-radius: 8px !important;
        box-shadow: none !important;
    }

    .sma-form-slot .fi-fo-field-wrp-error-message {
        margin-top: 6px !important;
        padding: 7px 10px !important;
        border-radius: 6px !important;
        background: #fef2f2 !important;
        border: 1px solid #fecaca !important;
        color: #b91c1c !important;
        font-size: 12.5px !important;
        line-height: 1.45 !important;
        font-weight: 500 !important;
    }

    .dark .sma-form-slot .fi-fo-field-wrp-error-message {
        background: rgba(127, 29, 29, 0.28) !important;
        border-color: rgba(248, 113, 113, 0.35) !important;
        color: #fca5a5 !important;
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

    .sma-alt-action {
        margin-top: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        font-size: 13px;
        color: var(--auth-muted);
    }

    .sma-link {
        color: var(--auth-ink);
        font-weight: 500;
        text-decoration: underline;
        text-underline-offset: 3px;
        background: transparent;
        border: none;
        padding: 0;
        cursor: pointer;
        font-size: inherit;
    }

    .sma-link:hover {
        color: var(--auth-accent);
    }

    .sma-help-note {
        margin-top: 22px;
        padding-top: 16px;
        border-top: 1px solid var(--auth-border-soft);
        font-size: 12.5px;
        line-height: 1.55;
        color: var(--auth-muted);
    }

    .sma-colophon {
        font-size: 12px;
        color: var(--auth-muted);
    }

    .sma-auth-right {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 44px 52px;
        background-color: #0b1428;
        background-image: url("{{ asset('images/kampus-unsada.jpg') }}");
        background-size: cover;
        background-position: center 42%;
        background-repeat: no-repeat;
        border-left: 1px solid var(--auth-border);
        overflow: hidden;
        color: #f8fafc;
    }

    .sma-auth-right::before {
        content: '';
        position: absolute;
        inset: 0;
        background: linear-gradient(
            180deg,
            rgba(8, 15, 32, 0.72) 0%,
            rgba(10, 20, 44, 0.34) 38%,
            rgba(8, 15, 32, 0.78) 72%,
            rgba(7, 12, 26, 0.92) 100%
        );
        pointer-events: none;
    }

    .sma-auth-right > * {
        position: relative;
        z-index: 1;
    }

    .sma-inst-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        width: fit-content;
        padding: 8px 14px 8px 10px;
        border-radius: 999px;
        background: rgba(8, 15, 32, 0.56);
        border: 1px solid rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }

    .sma-inst-logo {
        width: 30px;
        height: 30px;
        object-fit: contain;
        flex-shrink: 0;
    }

    .sma-inst-kicker {
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: #f1f5f9;
    }

    .sma-ledger-body {
        max-width: 460px;
        margin-top: auto;
        margin-bottom: 24px;
        padding: 26px 28px;
        border-radius: 14px;
        background: rgba(8, 15, 32, 0.54);
        border: 1px solid rgba(255, 255, 255, 0.16);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .sma-ledger-lead {
        font-size: 20px;
        font-weight: 500;
        letter-spacing: -0.02em;
        line-height: 1.42;
        color: #ffffff;
        margin: 0 0 24px 0;
    }

    .sma-spec-list {
        margin: 0;
        padding: 0;
        border-top: 1px solid rgba(255, 255, 255, 0.16);
    }

    .sma-spec-row {
        display: grid;
        grid-template-columns: 124px 1fr;
        gap: 14px;
        padding: 12px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.14);
        font-size: 13px;
        line-height: 1.5;
    }

    .sma-spec-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }

    .sma-spec-term {
        color: #cbd5e1;
        font-weight: 400;
        margin: 0;
    }

    .sma-spec-val {
        color: #f8fafc;
        font-weight: 500;
        margin: 0;
    }

    .sma-right-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        font-size: 12px;
        color: rgba(241, 245, 249, 0.82);
        font-variant-numeric: tabular-nums;
    }

    @media (max-width: 900px) {
        .sma-auth {
            grid-template-columns: 1fr;
            background-image: linear-gradient(
                180deg,
                rgba(8, 15, 32, 0.68) 0%,
                rgba(8, 15, 32, 0.82) 100%
            ), url("{{ asset('images/kampus-unsada.jpg') }}");
            background-size: cover;
            background-position: center;
            padding: 20px 16px;
        }

        .sma-auth-right {
            display: none;
        }

        .sma-auth-left {
            padding: 28px 24px;
            border-radius: 14px;
            max-width: 460px;
            width: 100%;
            margin: auto;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }

        .dark .sma-auth-left {
            background: rgba(9, 9, 11, 0.94);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    }
</style>
