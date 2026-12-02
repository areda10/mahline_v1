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
</style>
