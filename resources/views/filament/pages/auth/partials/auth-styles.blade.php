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
        gap: 10px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: -0.01em;
        color: var(--auth-ink);
        text-decoration: none;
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
