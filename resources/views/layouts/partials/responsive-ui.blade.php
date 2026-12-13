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


    /* =========================================================
       MAHLINE — Responsive system for all role workspaces
       Desktop >= 1024px | Tablet 681-1023px | Mobile <= 680px
       ========================================================= */
    :root {
        --mahline-content-gutter: clamp(12px, 2.4vw, 28px);
        --mahline-card-padding: clamp(14px, 2vw, 22px);
    }
    html, body { width: 100%; max-width: 100%; }
    body { overflow-wrap: break-word; }
    main, .container, .user-main, .carrier-main {
        width: min(100% - (var(--mahline-content-gutter) * 2), 1320px);
        margin-inline: auto;
    }
    :where(.card, .panel, .dashboard-card, .shop-card, .form-section, .stat-card) {
        min-width: 0;
        max-width: 100%;
        padding: var(--mahline-card-padding);
    }
    :where(.dashboard-grid, .dashboard-cards, .stats-grid, .summary-grid, .quick-grid) {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
        gap: clamp(10px, 1.6vw, 18px);
    }
    :where(.page-header, .section-header, .card-header) {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        min-width: 0;
    }
    :where(.actions, .form-actions, .toolbar, .filters-actions) {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        min-width: 0;
    }
    :where(.actions, .form-actions, .toolbar) > * { min-width: 0; max-width: 100%; }
    :where(.field, .form-field, .form-group, .form-grid > *, .form-row > *) { min-width: 0; }
    :where(.form-grid, .form-row, .filters-grid, .filter-grid) {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    :where(pre, code, .reference, .identifier, .url, .breakable) {
        overflow-wrap: anywhere;
        word-break: break-word;
    }
    :where(img, video, iframe, canvas) { max-width: 100%; }
    :where(.table-responsive, .table-wrap, .overflow-x-auto) {
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-inline: contain;
        -webkit-overflow-scrolling: touch;
    }
    :where(.table-responsive, .table-wrap, .overflow-x-auto) > table {
        width: 100%;
        min-width: 640px;
        border-collapse: collapse;
    }
    :where(.table-responsive, .table-wrap, .overflow-x-auto) :is(th, td) {
        overflow-wrap: anywhere;
        vertical-align: top;
    }
    :where(.pagination, .pagination nav) {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    :where(.pagination a, .pagination button) { min-height: 40px; }
    :where(.modal, dialog, .dropdown-menu, .popover) { max-width: min(96vw, 720px); }
    :where(input, select, textarea, button) { max-width: 100%; }
    :where(input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]), select, textarea) {
        width: 100%;
        min-width: 0;
    }

    @media (min-width: 681px) and (max-width: 1023px) {
        :where(.container, .user-main, .carrier-main, main) {
            width: calc(100% - 32px);
        }
        :where(.nav, .user-nav, .carrier-nav) { gap: 6px 10px; }
        :where(.form-grid, .form-row, .filters-grid, .filter-grid) {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 680px) {
        :where(.container, .user-main, .carrier-main, main) {
            width: calc(100% - 24px);
            margin-block: 16px 30px;
            padding-inline: 0;
        }
        :where(.card, .panel, .dashboard-card, .shop-card, .form-section) {
            padding: 14px;
            border-radius: 12px;
        }
        :where(.page-header, .section-header, .card-header) {
            flex-direction: column;
            align-items: stretch;
        }
        :where(.page-header .actions, .section-header .actions) { width: 100%; }
        :where(.actions, .form-actions, .toolbar, .filters-actions) {
            align-items: stretch;
        }
        :where(.actions, .form-actions, .toolbar, .filters-actions) > :is(a, button, .button, form) {
            flex: 1 1 auto;
        }
        :where(.actions, .form-actions, .toolbar) form button { width: 100%; }
        :where(.form-grid, .form-row, .filters-grid, .filter-grid) {
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        :where(.dashboard-grid, .dashboard-cards, .stats-grid, .summary-grid, .quick-grid) {
            grid-template-columns: minmax(0, 1fr);
        }
        :where(.table-responsive, .table-wrap, .overflow-x-auto) {
            margin-inline: 0;
        }
        :where(.table-responsive, .table-wrap, .overflow-x-auto) > table {
            min-width: 600px;
        }
        :where(.nav, .user-nav, .carrier-nav) {
            max-width: 100%;
        }
        :where(.pagination, .pagination nav) { justify-content: center; }
        :where(.pagination nav > *) { flex: 0 1 auto; }
        :where(h1) { font-size: clamp(22px, 6vw, 28px); line-height: 1.25; }
        :where(h2) { font-size: clamp(18px, 5vw, 22px); line-height: 1.3; }
        :where(button, .button, a[role="button"], input[type="submit"]) {
            min-height: 44px;
        }
    }
    @media (max-width: 380px) {
        :where(.container, .user-main, .carrier-main, main) {
            width: calc(100% - 20px);
        }
        :where(.card, .panel, .dashboard-card, .shop-card, .form-section) {
            padding: 12px;
        }
        :where(.actions, .form-actions, .toolbar) > :is(a, button, .button) {
            flex-basis: 100%;
            width: 100%;
        }
    }


    /* Shared action-control overflow protection across role and domain screens. */
    :where(a.button, .button, .shop-button, a[role="button"], button,
           input[type="submit"], input[type="button"], input[type="reset"]) {
        box-sizing: border-box;
        min-inline-size: 0;
        max-inline-size: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: normal;
    }
    :where(.card, .panel, .dashboard-card, .shop-card, .form-section,
           .table-wrap, .table-responsive, .invoice-table, .order-row,
           .suborder, .mission-stat, .address-card) {
        min-inline-size: 0;
        max-inline-size: 100%;
    }
    :where(.actions, .form-actions, .form-buttons, .toolbar, .filters-actions,
           .card-actions, .button-group, .invoice-filter-actions)
        > :where(a, button, .button, .shop-button, form) {
        min-inline-size: 0;
        max-inline-size: 100%;
        flex-shrink: 1;
    }
    :where(.actions, .form-actions, .form-buttons, .toolbar, .filters-actions,
           .card-actions, .button-group, .invoice-filter-actions) form {
        min-inline-size: 0;
        max-inline-size: 100%;
    }
    :where(.actions, .form-actions, .form-buttons, .toolbar, .filters-actions,
           .card-actions, .button-group, .invoice-filter-actions) form :where(button, .button) {
        max-inline-size: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
    }


    /* =========================================================
       Shared data-table readability and row-action presentation
       Applies to role workspaces: Root, Admin, User, Customer,
       Delivery and data tables in the public storefront.
       ========================================================= */
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table,
    table.data-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        color: #263a31;
        background: #fff;
        font-size: 14px;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table thead th,
    table.data-table thead th {
        padding: 13px 15px;
        border-bottom: 2px solid #cbdcd2;
        background: #edf4f0;
        color: #244b3d;
        font-size: 12px;
        font-weight: 750;
        letter-spacing: .025em;
        text-align: start;
        vertical-align: middle;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table tbody td,
    table.data-table tbody td {
        padding: 13px 15px;
        border-bottom: 1px solid #dce6df;
        background-clip: padding-box;
        vertical-align: middle;
        line-height: 1.45;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table tbody tr:nth-child(even) td,
    table.data-table tbody tr:nth-child(even) td {
        background-color: #f6f9f7;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table tbody tr:hover td,
    table.data-table tbody tr:hover td {
        background-color: #eaf3ed;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table tbody tr:last-child td,
    table.data-table tbody tr:last-child td {
        border-bottom-color: #cbdcd2;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table td :where(.button, .button-small, .button-secondary, .button-danger),
    table.data-table td :where(.button, .button-small, .button-secondary, .button-danger) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 38px;
        max-width: 100%;
        padding: 8px 12px;
        border: 1px solid #176b57;
        border-radius: 8px;
        background: #176b57;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        line-height: 1.35;
        text-align: center;
        text-decoration: none;
        white-space: normal;
        overflow-wrap: anywhere;
        box-sizing: border-box;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table td :where(.button-secondary, .secondary, .btn-secondary),
    table.data-table td :where(.button-secondary, .secondary, .btn-secondary) {
        border-color: #cbdcd2;
        background: #f0f5f2;
        color: #244b3d;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table td :where(.button-danger, .danger, .btn-danger),
    table.data-table td :where(.button-danger, .danger, .btn-danger) {
        border-color: #a83232;
        background: #a83232;
        color: #fff;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table td :where(.button, .button-small, .button-secondary, .button-danger):hover,
    table.data-table td :where(.button, .button-small, .button-secondary, .button-danger):hover {
        filter: brightness(.94);
        text-decoration: none;
    }
    @media (max-width: 680px) {
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table thead th,
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table tbody td,
        table.data-table thead th,
        table.data-table tbody td {
            padding: 11px 12px;
        }
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) table td :where(.button, .button-small, .button-secondary, .button-danger),
        table.data-table td :where(.button, .button-small, .button-secondary, .button-danger) {
            min-height: 42px;
        }
    }



    /* =========================================================
       MAHLINE — Premium data tables across every workspace
       Keep the table markup, links, filters and permissions intact.
       ========================================================= */
    :root {
        --mahline-table-ink: #24352f;
        --mahline-table-muted: #687a72;
        --mahline-table-line: #e2eae5;
        --mahline-table-head: #edf4f0;
        --mahline-table-head-ink: #244b3d;
        --mahline-table-row: #fff;
        --mahline-table-row-alt: #f8faf9;
        --mahline-table-hover: #edf6f0;
        --mahline-table-accent: #176b57;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) {
        border: 1px solid var(--mahline-table-line);
        border-radius: 12px;
        background: var(--mahline-table-row);
        box-shadow: 0 3px 12px rgb(24 55 42 / 4%);
        scrollbar-color: #b8c9bf #f2f6f3;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table,
    table.data-table {
        width: 100%;
        min-width: 640px;
        margin: 0;
        border: 0;
        border-collapse: separate;
        border-spacing: 0;
        color: var(--mahline-table-ink);
        background: var(--mahline-table-row);
        font-size: 13px;
        line-height: 1.45;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table :is(th, td),
    table.data-table :is(th, td) {
        padding: 13px 15px;
        border: 0;
        border-bottom: 1px solid var(--mahline-table-line);
        text-align: start;
        vertical-align: middle;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table thead th,
    table.data-table thead th {
        position: relative;
        background: var(--mahline-table-head);
        color: var(--mahline-table-head-ink);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .045em;
        text-transform: uppercase;
        white-space: normal;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table tbody tr,
    table.data-table tbody tr {
        transition: background-color .15s ease;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table tbody tr:nth-child(even) td,
    table.data-table tbody tr:nth-child(even) td {
        background: var(--mahline-table-row-alt);
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table tbody tr:hover td,
    table.data-table tbody tr:hover td {
        background: var(--mahline-table-hover);
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table tbody tr:last-child td,
    table.data-table tbody tr:last-child td {
        border-bottom: 0;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table td :is(a:not(.button), .link),
    table.data-table td :is(a:not(.button), .link) {
        color: var(--mahline-table-accent);
        font-weight: 650;
        text-decoration-thickness: 1px;
        text-underline-offset: 3px;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table td :is(.button, .btn, button),
    table.data-table td :is(.button, .btn, button) {
        min-height: 36px;
        padding: 7px 11px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        white-space: normal;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table td :is(form, .inline-form),
    table.data-table td :is(form, .inline-form) {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        max-width: 100%;
        margin: 2px 4px 2px 0;
    }
    :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table td :is(.badge, .status-badge),
    table.data-table td :is(.badge, .status-badge) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 25px;
        padding: 4px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 750;
        white-space: nowrap;
    }
    /* Alokop executive tables use a restrained blue accent. */
    body.super-admin-theme {
        --mahline-table-head: #edf2fb;
        --mahline-table-head-ink: #29466f;
        --mahline-table-hover: #f0f5fd;
        --mahline-table-accent: #315f9b;
        --mahline-table-line: #e2e8f1;
    }
    /* HashMicro staff tables follow the blue user workspace. */
    .user-shell {
        --mahline-table-head: #edf4fc;
        --mahline-table-head-ink: #244f83;
        --mahline-table-hover: #f1f6fd;
        --mahline-table-accent: #245b9e;
        --mahline-table-line: #e5eaf0;
        --mahline-table-ink: #172b45;
    }
    @media (max-width: 680px) {
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) {
            border-radius: 10px;
        }
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table :is(th, td),
        table.data-table :is(th, td) {
            padding: 11px 12px;
        }
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table td :is(.button, .btn, button),
        table.data-table td :is(.button, .btn, button) {
            min-height: 40px;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        :where(.table-wrap, .table-responsive, .table-container, .table-scroll) > table tbody tr {
            transition: none;
        }
    }

    /* =========================================================
       V1 shared polish: visible form boundaries, dependable
       actions, and a gentle spring at the natural page end.
       ========================================================= */
    :root {
        --mahline-field-border: #b9cbc0;
        --mahline-field-focus: #176b57;
        --mahline-field-surface: #fff;
        --mahline-field-shadow: 0 1px 2px rgb(21 61 52 / 5%);
    }
    :where(input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]),
           select, textarea, .form-control) {
        border: 1px solid var(--mahline-field-border) !important;
        border-radius: 8px;
        background-color: var(--mahline-field-surface);
        box-shadow: var(--mahline-field-shadow);
        color: #20332d;
        transition: border-color .16s ease, box-shadow .16s ease, background-color .16s ease;
    }
    :where(input, select, textarea, .form-control)::placeholder {
        color: #82918a;
        opacity: 1;
    }
    :where(input, select, textarea, .form-control):hover:not(:disabled):not([readonly]) {
        border-color: #8fa99a !important;
    }
    :where(input, select, textarea, .form-control):focus,
    :where(input, select, textarea, .form-control):focus-visible {
        border-color: var(--mahline-field-focus) !important;
        outline: 0;
        box-shadow: 0 0 0 3px rgb(23 107 87 / 13%);
    }
    :where(input, select, textarea, .form-control):disabled,
    :where(input, select, textarea, .form-control)[readonly] {
        background-color: #f1f5f2;
        color: #64736b;
        cursor: not-allowed;
    }
    :where(label, .form-label, legend) {
        color: #30483c;
        font-weight: 650;
        line-height: 1.45;
    }
    :where(fieldset, .form-section, .form-panel) {
        min-width: 0;
        border-color: #d5e1d9;
    }
    :where(.button, .btn, button, a[role="button"], input[type="submit"], input[type="button"]) {
        border-radius: 8px;
        font-weight: 650;
        transition: transform .14s ease, box-shadow .14s ease, filter .14s ease;
    }
    :where(.button, .btn, button, a[role="button"], input[type="submit"], input[type="button"]):not(:disabled):not([aria-disabled="true"]):hover {
        filter: brightness(.97);
    }
    :where(.button, .btn, button, a[role="button"], input[type="submit"], input[type="button"]):not(:disabled):not([aria-disabled="true"]):active {
        transform: translateY(1px);
    }
    :where(.button, .btn, button, a[role="button"], input[type="submit"], input[type="button"]):disabled,
    :where(.button, .btn, button, a[role="button"], input[type="submit"], input[type="button"])[aria-disabled="true"] {
        opacity: .58;
        cursor: not-allowed;
    }
    :where(.form-actions, .form-buttons, .actions, .button-group) {
        row-gap: 10px;
    }
    :where(.form-actions, .form-buttons, .actions, .button-group) :where(a, button, .button, .btn) {
        flex-shrink: 1;
    }
    :where(.form-check, .checkbox-row, .radio-row) {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        min-width: 0;
    }
    :where(input[type="checkbox"], input[type="radio"]) {
        accent-color: #176b57;
        flex: 0 0 auto;
        margin-top: .2em;
    }
    :where(.footer, footer, .page-footer) {
        position: relative;
        transform-origin: 50% 100%;
        animation: mahline-page-end-spring .72s cubic-bezier(.22,.8,.25,1) both;
    }
    @keyframes mahline-page-end-spring {
        0% { transform: translateY(12px) scaleY(.985); opacity: .65; }
        58% { transform: translateY(-3px) scaleY(1.008); opacity: 1; }
        78% { transform: translateY(1px) scaleY(.998); }
        100% { transform: translateY(0) scaleY(1); opacity: 1; }
    }
    html { overscroll-behavior-y: auto; }
    body { overscroll-behavior-y: auto; }
    @media (max-width: 680px) {
        :where(.form-actions, .form-buttons, .actions, .button-group) {
            gap: 8px;
        }
        :where(.form-actions, .form-buttons, .actions, .button-group) :where(a, button, .button, .btn) {
            min-width: 0;
            max-width: 100%;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        :where(.footer, footer, .page-footer) { animation: none !important; }
        :where(input, select, textarea, .form-control, .button, .btn, button) { transition: none !important; }
    }

    /* Fallback for legacy views whose tables do not use a wrapper class. */
    table:not(.table-unstyled) {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        color: var(--mahline-table-ink, #24352f);
        background: #fff;
        font-size: 13px;
        line-height: 1.45;
    }
    table:not(.table-unstyled) thead th {
        padding: 13px 15px;
        border: 0;
        border-bottom: 1px solid var(--mahline-table-line, #dce6df);
        background: var(--mahline-table-head, #edf4f0);
        color: var(--mahline-table-head-ink, #244b3d);
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .04em;
        text-align: start;
        vertical-align: middle;
    }
    table:not(.table-unstyled) tbody td {
        padding: 13px 15px;
        border: 0;
        border-bottom: 1px solid var(--mahline-table-line, #e2eae5);
        vertical-align: middle;
        line-height: 1.45;
    }
    table:not(.table-unstyled) tbody tr:nth-child(even) td {
        background: var(--mahline-table-row-alt, #f8faf9);
    }
    table:not(.table-unstyled) tbody tr:hover td {
        background: var(--mahline-table-hover, #edf6f0);
    }
    table:not(.table-unstyled) tbody tr:last-child td { border-bottom: 0; }
    @media (max-width: 680px) {
        table:not(.table-unstyled) {
            display: block;
            max-width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        table:not(.table-unstyled) :is(th, td) {
            padding: 11px 12px;
        }
    }


    /* =========================================================
       MAHLINE — Shared typography and control scale
       One visual scale for every role and every screen size.
       ========================================================= */
    :root {
        --mahline-font-body: 14px;
        --mahline-font-small: 12px;
        --mahline-font-label: 13px;
        --mahline-font-button: 14px;
        --mahline-font-table: 13px;
        --mahline-control-height: 42px;
        --mahline-control-height-touch: 46px;
        --mahline-button-radius: 8px;
    }

    body {
        font-size: var(--mahline-font-body);
        line-height: 1.5;
        -webkit-text-size-adjust: 100%;
    }

    body :is(h1) {
        font-size: clamp(24px, 2.2vw, 32px);
        line-height: 1.22;
        font-weight: 750;
    }

    body :is(h2) {
        font-size: clamp(19px, 1.7vw, 23px);
        line-height: 1.3;
        font-weight: 700;
    }

    body :is(h3) {
        font-size: clamp(16px, 1.3vw, 19px);
        line-height: 1.35;
        font-weight: 700;
    }

    body :is(label, .form-label, legend) {
        font-size: var(--mahline-font-label);
        line-height: 1.45;
    }

    body :is(small, .small, .muted, .help-text, .form-text, .field-hint) {
        line-height: 1.45;
    }

    body :is(input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]), select, textarea, .form-control) {
        min-height: var(--mahline-control-height);
        font-size: 14px;
        line-height: 1.4;
    }

    body :is(a.button, .button, .btn, .shop-button, a[role="button"], button, input[type="submit"], input[type="button"], input[type="reset"], .user-logout, .role-logout) {
        min-height: 42px;
        padding-block: 9px;
        font-size: var(--mahline-font-button);
        line-height: 1.35;
        font-weight: 650;
        border-radius: var(--mahline-button-radius);
    }

    body :is(.button-small, .btn-sm) {
        min-height: 36px;
        padding-block: 7px;
        font-size: 13px;
    }

    body :is(.badge, .status-badge, .pill) {
        font-size: var(--mahline-font-small);
        line-height: 1.35;
    }

    body :is(table, .table-wrap table, .table-responsive table, table.data-table) {
        font-size: var(--mahline-font-table);
        line-height: 1.45;
    }

    body :is(th) {
        font-size: 12px;
        line-height: 1.4;
    }

    body :is(td) {
        font-size: var(--mahline-font-table);
        line-height: 1.45;
    }

    @media (min-width: 681px) and (max-width: 1023px) {
        :root {
            --mahline-font-body: 14px;
            --mahline-control-height: 44px;
        }
        body :is(.button, .btn, button, a[role="button"]) {
            min-height: 44px;
        }
    }

    @media (max-width: 680px) {
        :root {
            --mahline-font-body: 14px;
            --mahline-font-button: 14px;
            --mahline-font-table: 14px;
            --mahline-control-height: var(--mahline-control-height-touch);
        }

        body :is(h1) {
            font-size: clamp(22px, 6vw, 28px);
        }

        body :is(h2) {
            font-size: clamp(18px, 5vw, 21px);
        }

        body :is(h3) {
            font-size: 17px;
        }

        body :is(input:not([type="checkbox"]):not([type="radio"]):not([type="submit"]):not([type="button"]):not([type="reset"]), select, textarea, .form-control) {
            min-height: 46px;
            font-size: 16px;
        }

        body :is(a.button, .button, .btn, .shop-button, a[role="button"], button, input[type="submit"], input[type="button"], input[type="reset"], .user-logout, .role-logout) {
            min-height: 44px;
            padding: 10px 13px;
            font-size: 14px;
        }

        body :is(.button-small, .btn-sm) {
            min-height: 44px;
            font-size: 14px;
        }

        body :is(th) {
            font-size: 12px;
        }
    }

    @media (max-width: 380px) {
        body :is(a.button, .button, .btn, .shop-button, a[role="button"], button, input[type="submit"], input[type="button"], .user-logout, .role-logout) {
            padding-inline: 10px;
        }
    }

</style>