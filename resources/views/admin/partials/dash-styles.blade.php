<style>
    :root {
        --bg: #f1f2f4;
        --surface: #fff;
        --border: #e3e5e8;
        --text-primary: #202223;
        --text-secondary: #6d7175;
        --text-hint: #8c9196;
        --accent: #303d89;
        --accent-light: #f0f1fc;
        --green: #007a5e;
        --green-bg: #e3f1ec;
        --red: #b22222;
        --red-bg: #fce8e8;
        --amber: #916a00;
        --amber-bg: #fff5cc;
        --blue: #0069d9;
        --blue-bg: #e8f2ff;
        --radius-sm: 8px;
        --radius-md: 12px;
        --shadow-card: 0 1px 3px rgba(0, 0, 0, .08), 0 0 0 1px var(--border);
        --font: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    }

    .list-page {
        background: var(--bg);
        padding: 24px 28px;
        min-height: 100vh;
        font-family: var(--font);
        color: var(--text-primary);
    }

    .list-page * {
        box-sizing: border-box;
    }

    .list-page-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .list-page-header h1 {
        font-size: 20px;
        font-weight: 650;
        margin: 0;
    }

    .crumb {
        font-size: 12.5px;
        color: var(--text-hint);
        margin-top: 3px;
    }

    .crumb a {
        color: var(--accent);
        text-decoration: none;
    }

    .crumb a:hover {
        text-decoration: underline;
    }

    .crumb span {
        margin: 0 5px;
    }

    .btn-secondary-dash,
    .btn-primary-dash,
    .btn-danger-dash {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border-radius: var(--radius-sm);
        padding: 8px 16px;
        font-size: 13px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none !important;
        font-family: var(--font);
        white-space: nowrap;
        transition: opacity .15s, background .15s;
    }

    .btn-secondary-dash {
        background: var(--surface);
        color: var(--text-primary) !important;
        border: 1px solid var(--border);
    }

    .btn-secondary-dash:hover {
        background: var(--bg);
    }

    .btn-primary-dash {
        background: var(--accent);
        color: #fff !important;
        border: 1px solid var(--accent);
    }

    .btn-danger-dash {
        background: var(--red);
        color: #fff !important;
        border: 1px solid var(--red);
    }

    .btn-primary-dash:hover,
    .btn-danger-dash:hover {
        opacity: .88;
    }

    .btn-primary-dash[disabled] {
        opacity: .6;
        cursor: not-allowed;
    }

    .list-card,
    .form-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-card);
        overflow: hidden;
        margin-bottom: 20px;
    }

    .form-card-head {
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        font-size: 14px;
        font-weight: 650;
        background: #fafafa;
    }

    .form-card-body {
        padding: 20px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table thead tr {
        background: #fafafa;
        border-bottom: 1px solid var(--border);
    }

    .data-table thead th {
        padding: 10px 16px;
        font-size: 11px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--text-secondary);
        white-space: nowrap;
        text-align: left;
    }

    .data-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .12s;
    }

    .data-table tbody tr:last-child {
        border-bottom: none;
    }

    .data-table tbody tr:hover {
        background: #fafbfc;
    }

    .data-table td {
        padding: 13px 16px;
        font-size: 13px;
        vertical-align: middle;
    }

    .muted {
        color: var(--text-hint);
        font-size: 12px;
    }

    .pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pill-on {
        background: var(--green-bg);
        color: var(--green);
    }

    .pill-off {
        background: var(--bg);
        color: var(--text-hint);
        border: 1px solid var(--border);
    }

    .pill-warn {
        background: var(--amber-bg);
        color: var(--amber);
    }

    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: var(--radius-sm);
        border: 1px solid var(--border);
        background: var(--surface);
        color: var(--text-secondary);
        cursor: pointer;
        text-decoration: none;
        transition: all .15s;
        font-size: 12px;
    }

    .action-btn:hover {
        background: var(--bg);
        color: var(--text-primary);
    }

    .action-btn.edit:hover {
        background: var(--blue-bg);
        color: var(--blue);
        border-color: rgba(0, 105, 217, .25);
    }

    .action-btn.danger:hover {
        background: var(--red-bg);
        color: var(--red);
        border-color: #f5c0c0;
    }

    .thumb {
        width: 54px;
        height: 40px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid var(--border);
        background: var(--bg);
    }

    .icon-prev {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--accent-light);
        color: var(--accent);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }

    .field {
        margin-bottom: 16px;
    }

    .field label.lbl {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-secondary);
        margin-bottom: 6px;
    }

    .field input[type=text],
    .field textarea {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: var(--radius-sm);
        padding: 9px 12px;
        font-size: 13px;
        font-family: var(--font);
        background: #fff;
        color: var(--text-primary);
    }

    .field textarea {
        min-height: 90px;
        resize: vertical;
    }

    .field input:focus,
    .field textarea:focus {
        outline: none;
        border-color: var(--accent);
    }

    .field .hint {
        font-size: 11.5px;
        color: var(--text-hint);
        margin-top: 4px;
    }

    .cur-img {
        max-width: 220px;
        max-height: 140px;
        border-radius: 8px;
        border: 1px solid var(--border);
        display: block;
        margin-bottom: 8px;
    }

    .check-line {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        cursor: pointer;
        margin: 6px 0;
    }

    .check-line input {
        width: 16px;
        height: 16px;
        accent-color: var(--accent);
    }

    /* modal (self-contained, no framework needed) */
    .dm-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .45);
        z-index: 2000;
        overflow-y: auto;
        padding: 30px 14px;
    }

    .dm-overlay.open {
        display: block;
    }

    .dm-box {
        background: #fff;
        border-radius: var(--radius-md);
        max-width: 560px;
        margin: 0 auto;
        box-shadow: 0 10px 40px rgba(0, 0, 0, .25);
        font-family: var(--font);
    }

    .dm-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
    }

    .dm-head h5 {
        margin: 0;
        font-size: 15px;
        font-weight: 650;
    }

    .dm-x {
        border: 0;
        background: none;
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        color: var(--text-secondary);
    }

    .dm-body {
        padding: 20px;
    }

    .dm-foot {
        padding: 14px 20px;
        border-top: 1px solid var(--border);
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    @media(max-width:768px) {
        .list-page {
            padding: 16px;
        }
    }
</style>