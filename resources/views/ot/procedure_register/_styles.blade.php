<style>
    .ot-sheet-wrap { overflow-x: auto; }
    .ot-register { color: #111; }
    .ot-register-head {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        gap: 12px;
        margin-bottom: 8px;
    }
    .ot-register-brand { display: flex; align-items: center; gap: 10px; }
    .ot-register-brand img { height: 54px; width: auto; }
    .ot-register-brand h1 { margin: 0; font-size: 20px; letter-spacing: .04em; font-weight: 700; }
    .ot-register-brand h2 { margin: 0; font-size: 14px; font-weight: 700; }
    .ot-register-month { font-size: 13px; font-weight: 700; }
    .ot-sheet { width: 100%; border-collapse: collapse; min-width: 1600px; }
    .ot-sheet th, .ot-sheet td {
        border: 1px solid #222;
        padding: 3px 4px;
        font-size: 11px;
        vertical-align: top;
        text-align: center;
    }
    .ot-sheet th { background: #f3f3f3; font-weight: 700; }
    .ot-sheet td.left, .ot-sheet th.left { text-align: left; }
    .ot-sheet .c-sr { width: 28px; }
    .ot-sheet .c-when { width: 78px; }
    .ot-sheet .c-mr { width: 70px; }
    .ot-sheet .c-age, .ot-sheet .c-dur { width: 36px; }
    .ot-sheet .c-sex, .ot-sheet .c-hpe { width: 58px; }
    .ot-sheet .c-an { width: 78px; }
    .ot-sheet .mini { font-size: 9px; color: #444; }
    .ot-sheet .tick, .ot-sheet .code {
        display: inline-block;
        min-width: 16px;
        margin: 0 1px;
        padding: 0 2px;
        border: 1px solid #777;
        line-height: 1.3;
    }
    .ot-sheet .tick.on, .ot-sheet .code.on {
        background: #111;
        color: #fff;
        border-color: #111;
        font-weight: 700;
    }
    .ot-sheet .empty { text-align: left; padding: 12px; }
    .ot-sheet form { display: inline; }
    .ot-sheet .c-act { width: 72px; white-space: nowrap; }
    .ot-sheet .ot-icon-btn {
        padding: 2px 6px;
        line-height: 1;
    }
    .ot-sheet .ot-icon-btn i { font-size: 16px; vertical-align: middle; }
    .ot-print-page { margin: 8px; }
    .ot-print-page .ot-register-brand h1 { font-size: 28px; }
    .ot-print-page .ot-register-brand h2 { font-size: 20px; }
    .ot-print-page .ot-register-month { font-size: 16px; }
    .ot-print-page .ot-sheet th,
    .ot-print-page .ot-sheet td {
        font-size: 15px;
        padding: 5px 6px;
    }
    .ot-print-page .ot-sheet .mini { font-size: 13px; }
    @media print {
        .no-print { display: none !important; }
        .ot-sheet { min-width: 0; }
        .ot-register-brand h1 { font-size: 22px; }
        .ot-register-brand h2 { font-size: 16px; }
        .ot-register-month { font-size: 14px; }
        .ot-sheet th, .ot-sheet td { font-size: 13px; padding: 4px 5px; }
        .ot-sheet .mini { font-size: 11px; }
        @page { size: A3 landscape; margin: 8mm; }
    }
</style>
