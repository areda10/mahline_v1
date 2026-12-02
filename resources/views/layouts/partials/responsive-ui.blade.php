<style>
    /* Shared MAHLINE interaction and responsive safeguards for every workspace. */
    html { max-width: 100%; overflow-x: clip; }
    body { min-width: 320px; }
    img, video, iframe, canvas, svg { max-width: 100%; }
    .card, .page-header, .actions, .form-grid, .form-row, .field, .form-field,
    .table-wrap, main, .container, .user-main, .carrier-main { min-width: 0; }
    .table-wrap {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        -webkit-overflow-scrolling: touch;
    }
    .table-wrap table { min-width: 600px; }
    .card :where(input, select, textarea) { box-sizing: border-box; max-width: 100%; min-width: 0; }
    :where(button, .button, input[type="submit"], input[type="button"]) { touch-action: manipulation; }
    :where(a, button, input, select, textarea):focus-visible {
        outline: 3px solid rgb(201 166 107 / 75%);
        outline-offset: 2px;
    }
    :where(.button, button) { overflow-wrap: anywhere; }
    .muted { line-height: 1.5; }
    @media (max-width: 680px) {
        .page-header { align-items: flex-start; }
        .actions { align-items: stretch; }
        .actions > .button, .actions > a.button, .actions > form { max-width: 100%; }
        .actions > form > button { min-height: 44px; }
        .form-grid, .form-row { grid-template-columns: minmax(0, 1fr); }
        .card { overflow-wrap: anywhere; }
        .table-wrap { margin-inline: -1px; }
        .table-wrap table { min-width: 560px; }
        :where(button, .button, input[type="submit"]) { min-height: 44px; }
        input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]),
        select, textarea { font-size: 16px; }
    }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { scroll-behavior: auto !important; animation-duration: .01ms !important; transition-duration: .01ms !important; }
    }

    /* Consistent, user-friendly controls across domain screens. */
    :where(.card, .shop-card, .dashboard-card, .panel, .form-section) {
        min-width: 0;
    }
    :where(input, select, textarea, button) {
        font-family: inherit;
    }
    :where(input, select, textarea) {
        border-radius: 8px;
        max-width: 100%;
    }
    :where(input, select, textarea):not([type="checkbox"]):not([type="radio"]) {
        min-height: 42px;
    }
    :where(button, .button, .shop-button, a[role="button"]) {
        min-height: 42px;
        line-height: 1.35;
    }
    :where(.alert, [role="alert"], [role="status"]) {
        overflow-wrap: anywhere;
    }
    :where(.error, .invalid-feedback, .field-error) {
        display: block;
        margin-top: 5px;
        line-height: 1.45;
    }
    :where(table) {
        font-variant-numeric: tabular-nums;
    }
    :where(th) {
        white-space: normal;
        line-height: 1.4;
    }
    :where(td) {
        overflow-wrap: anywhere;
    }
    :where(.empty, .empty-state) {
        padding: clamp(20px, 4vw, 36px);
        text-align: center;
    }
    :where(.pagination, .pagination nav) {
        max-width: 100%;
        flex-wrap: wrap;
        gap: 10px;
    }
    [dir="rtl"] :where(th, td) {
        text-align: right;
    }
    @media (max-width: 680px) {
        :where(.card, .shop-card, .panel, .form-section) {
            border-radius: 12px;
        }
        :where(.page-header h1, h1) {
            overflow-wrap: anywhere;
        }
        :where(.pagination nav) {
            justify-content: center;
        }
    }
</style>
