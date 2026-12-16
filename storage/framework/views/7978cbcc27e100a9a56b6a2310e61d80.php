<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Monitoring Kebakaran Indonesia</title>
    <?php echo $__env->make('components.favicon', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <?php echo $__env->make('components.page-transition-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>
        :root {
            color-scheme: light;
            --dashboard-ink: #1d3029;
            --dashboard-muted: #64756d;
            --dashboard-green: #1d5945;
            --dashboard-border: #e2ebe5;
            --dashboard-surface: #fff;
            --dashboard-shadow: 0 8px 26px rgba(24, 55, 41, .055);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f3f6f3;
            color: var(--dashboard-ink);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* ============ HEADER (sama ukuran dengan halaman peta) ============ */
        .header {
            background: linear-gradient(115deg, #173b32 0%, #205844 58%, #28624d 100%);
            color: white;
            padding: 14px clamp(18px, 3vw, 42px);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 8px 24px rgba(16, 48, 37, .16);
            position: sticky;
            top: 0;
            z-index: 1000;
            gap: 18px;
            flex-wrap: wrap;
            border-bottom: 1px solid rgba(255,255,255,.12);
        }
        .header .brand h1 {
            font-size: 17px;
            font-weight: 700;
            letter-spacing: -.2px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .header .brand { min-width: 0; flex: 1 1 480px; display: flex; align-items: center; gap: 14px; }
        .header .brand-logos {
            display: flex;
            align-items: center;
            gap: 9px;
            flex: 0 0 auto;
            align-self: flex-start;
            width: max-content;
            max-width: 100%;
            padding: 6px 8px;
            border: 1px solid rgba(255,255,255,.48);
            border-radius: 10px;
            background: rgba(235, 243, 231, .94);
            box-shadow: 0 4px 12px rgba(8,30,24,.18);
        }
        .header .brand-logo { display: block; width: 212px; height: auto; object-fit: contain; }
        .header .brand .update-info {
            font-size: 11.5px;
            color: rgba(235, 246, 239, .78);
            min-width: 0;
            margin-top: 0;
            font-weight: 500;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            overflow-wrap: anywhere;
        }
        .header .brand .update-info > div { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .header .brand .update-info .dot-live {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 3px rgba(34,197,94,0.25);
            flex: 0 0 6px;
        }
        .header .brand .update-info strong { color: #fff; }

        .header .nav {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 4px;
            background: rgba(255,255,255,0.10);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 12px;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            flex: 0 0 auto;
        }
        .header .nav form { display: flex; }
        .header .nav a {
            color: rgba(255,255,255,.88);
            text-decoration: none;
            padding: 8px 13px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 12px;
            transition: background .18s, color .18s, transform .18s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        .header .nav button {
            border: 0;
            background: transparent;
            color: rgba(255,255,255,.88);
            padding: 8px 13px;
            border-radius: 9px;
            font: inherit;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            transition: background .18s, color .18s, transform .18s;
            white-space: nowrap;
        }
        .header .nav a:hover, .header .nav button:hover { background: rgba(255,255,255,.13); color: #fff; }
        .header .nav a:focus-visible, .header .nav button:focus-visible { outline: 2px solid #f0cc75; outline-offset: 2px; }
        .header .nav a.active {
            background: #f7faf6;
            color: #1d4939;
            box-shadow: 0 2px 8px rgba(0,0,0,.12);
        }

        /* ============ CONTAINER ============ */
        .container {
            max-width: 1560px;
            margin: 0 auto;
            padding: clamp(20px, 2.4vw, 34px);
            overflow-x: clip;
        }

        /* ============ SECTION TITLE ============ */
        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: #65766e;
            text-transform: uppercase;
            letter-spacing: .9px;
            margin-bottom: 14px;
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .section-title::before {
            content: '';
            width: 5px;
            height: 17px;
            background: linear-gradient(180deg, #4a9b70, #1d5945);
            border-radius: 4px;
        }
        .section-title:first-child { margin-top: 0; }

        /* ============ KARTU STATISTIK ============ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            border-radius: 16px;
            padding: 22px;
            box-shadow: var(--dashboard-shadow);
            border: 1px solid var(--dashboard-border);
            position: relative;
            overflow: hidden;
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(24,55,41,.095);
            border-color: #d3e2d7;
        }
        .card::before {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 4px;
            background: #3498db;
        }
        .card.total::before    { background: linear-gradient(180deg, #2e86de, #1c5fa8); }
        .card.hari-ini::before { background: linear-gradient(180deg, #10b981, #059669); }
        .card.minggu::before   { background: linear-gradient(180deg, #f59e0b, #d97706); }
        .card.bulan::before    { background: linear-gradient(180deg, #8b5cf6, #7c3aed); }

        .card .card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 8px;
            gap: 8px;
        }
        .card .label {
            font-size: 11.5px;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-weight: 700;
        }
        .card .icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .card .icon svg {
            width: 18px;
            height: 18px;
            stroke-width: 2.5;
        }
        .card.hari-ini .icon { background: #ecfdf5; color: #10b981; }
        .card.total .icon    { background: #eff6ff; color: #2e86de; }
        .card.minggu .icon   { background: #fffbeb; color: #f59e0b; }
        .card.bulan .icon    { background: #f5f3ff; color: #8b5cf6; }

        .card .value {
            font-size: clamp(30px, 2.2vw, 36px);
            font-weight: 800;
            margin-top: 4px;
            line-height: 1.1;
            color: #20372d;
            letter-spacing: -0.5px;
        }
        .card .sub {
            font-size: 12px;
            color: #75857d;
            margin-top: 6px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Kartu status (warna) */
        .card.status-card { padding: 18px 22px; }
        .card.status-card .value { font-size: 26px; }
        .card.status-terdeteksi::before { background: linear-gradient(180deg, #fbbf24, #f59e0b); }
        .card.status-indikasi::before   { background: linear-gradient(180deg, #fb923c, #ea580c); }
        .card.status-potensi::before    { background: linear-gradient(180deg, #f87171, #dc2626); }

        .card.status-terdeteksi .icon { background: #fef3c7; color: #f59e0b; }
        .card.status-indikasi .icon   { background: #ffedd5; color: #ea580c; }
        .card.status-potensi .icon    { background: #fee2e2; color: #dc2626; }

        /* ============ CHART SECTION ============ */
        .chart-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 18px;
            margin-bottom: 30px;
        }
        @media (max-width: 960px) {
            .chart-grid { grid-template-columns: 1fr; }
        }

        .chart-card {
            background: white;
            border-radius: 16px;
            padding: 22px 24px;
            box-shadow: var(--dashboard-shadow);
            border: 1px solid var(--dashboard-border);
            min-width: 0;
        }
        .chart-card .chart-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            gap: 12px;
            flex-wrap: wrap;
        }
        .chart-card h3 {
            font-size: 14px;
            color: #20372d;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .chart-card h3 svg {
            width: 16px;
            height: 16px;
            color: #2e7657;
            stroke-width: 2.5;
        }
        .chart-card .chart-sub {
            font-size: 12px;
            color: #75857d;
            font-weight: 500;
        }
        .chart-body {
            position: relative;
            height: 280px;
        }
        .chart-card canvas { max-height: 280px; }

        /* ============ TABEL ============ */
        .table-card {
            background: var(--dashboard-surface);
            border-radius: 16px;
            padding: 22px 24px;
            box-shadow: var(--dashboard-shadow);
            border: 1px solid var(--dashboard-border);
            overflow: hidden;
        }
        .table-card.filter-menu-open { overflow: visible; }
        .table-card .table-head {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(220px, 300px);
            align-items: center;
            margin-bottom: 18px;
            gap: 14px 18px;
        }
        .period-filter-form {
            display: grid;
            grid-column: 1 / -1;
            grid-template-columns: repeat(5, minmax(130px, 1fr)) minmax(142px, auto) minmax(142px, auto);
            align-items: center;
            gap: 12px;
            padding: 16px;
            border: 1px solid #e1ebe4;
            border-radius: 14px;
            background: linear-gradient(135deg, #f8fbf9 0%, #f1f7f3 100%);
        }
        .filter-field { display: grid; min-width: 0; gap: 6px; }
        .dashboard-filter-dropdown { position: relative; z-index: 1; min-width: 0; }
        .dashboard-filter-dropdown:focus-within { z-index: 20; }
        .dashboard-filter-native { display: none !important; }
        .dashboard-filter-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #d6e3da;
            border-radius: 11px;
            background: rgba(255,255,255,.94);
            color: #263d31;
            font: inherit;
            font-size: 12px;
            font-weight: 650;
            text-align: left;
            cursor: pointer;
            transition: border-color .16s, box-shadow .16s, background .16s;
        }
        .dashboard-filter-trigger:hover,
        .dashboard-filter-trigger[aria-expanded="true"] {
            border-color: #83b698;
            background: #fff;
        }
        .dashboard-filter-trigger:focus-visible {
            outline: none;
            border-color: #32815d;
            box-shadow: 0 0 0 3px rgba(69,132,94,.14);
        }
        .dashboard-filter-trigger-value { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dashboard-filter-trigger-icon,
        .dashboard-filter-search-icon {
            display: inline-flex;
            flex: 0 0 16px;
            width: 16px;
            height: 16px;
        }
        .dashboard-filter-trigger-icon { color: #71847a; }
        .dashboard-filter-trigger-icon svg,
        .dashboard-filter-search-icon svg,
        .dashboard-kph-label-icon svg {
            width: 100%;
            height: 100%;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .dashboard-filter-menu {
            position: absolute;
            z-index: 40;
            top: calc(100% + 7px);
            right: 0;
            left: 0;
            display: none;
            width: max-content;
            min-width: max(100%, 230px);
            max-width: calc(100vw - 32px);
            padding: 8px;
            border: 1px solid #dce8df;
            border-radius: 14px;
            background: rgba(255,255,255,.99);
            box-shadow: 0 18px 38px rgba(24,55,41,.18), 0 4px 10px rgba(24,55,41,.06);
        }
        .dashboard-filter-menu.is-open { display: block; animation: dashboard-filter-in .16s ease-out; }
        @keyframes dashboard-filter-in {
            from { opacity: 0; transform: translateY(-4px) scale(.99); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .dashboard-filter-search-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 39px;
            margin-bottom: 5px;
            padding: 0 10px;
            border: 1px solid #dce8df;
            border-radius: 10px;
            background: #f8faf8;
        }
        .dashboard-filter-search-wrap:focus-within {
            border-color: #83b698;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(69,132,94,.1);
        }
        .dashboard-filter-search-icon { color: #758b7e; }
        .dashboard-filter-search {
            width: 100%;
            min-width: 0;
            padding: 8px 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: #263d31;
            font: inherit;
            font-size: 12px;
        }
        .dashboard-filter-search::placeholder { color: #87958d; }
        .dashboard-filter-options {
            max-height: 230px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #c3d4c8 transparent;
        }
        .dashboard-filter-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            min-height: 39px;
            padding: 8px 10px;
            border: 0;
            border-radius: 9px;
            background: transparent;
            color: #263d31;
            font: inherit;
            font-size: 12px;
            text-align: left;
            cursor: pointer;
            transition: background .15s, color .15s;
        }
        .dashboard-filter-option:hover,
        .dashboard-filter-option:focus-visible {
            outline: none;
            background: #edf5ef;
            color: #075e49;
        }
        .dashboard-filter-option[aria-selected="true"] { background: #edf7f0; color: #075e49; font-weight: 750; }
        .dashboard-filter-option[aria-selected="true"]::after { content: '✓'; order: 2; color: #07805f; }
        .dashboard-filter-option-name { flex: 1 1 auto; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .dashboard-filter-empty { padding: 14px 10px; color: #64766d; font-size: 12px; text-align: center; }
        .dashboard-kph-label {
            display: flex;
            align-items: center;
            gap: 7px;
            color: #435d4d;
        }
        .dashboard-kph-label-icon { display: inline-flex; width: 15px; height: 15px; color: #32815d; }
        .filter-control-label {
            color: #64766d;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .045em;
            text-transform: uppercase;
        }
        .period-filter-control {
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 12px;
            border: 1px solid #d6e3da;
            border-radius: 11px;
            background: rgba(255, 255, 255, .94);
            color: #25372f;
            font: inherit;
            font-size: 12px;
            transition: border-color .18s, box-shadow .18s, background .18s, transform .18s;
        }
        select.period-filter-control {
            appearance: none;
            padding-right: 34px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2364766d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 11px center;
        }
        .period-filter-control:focus-visible, .hotspot-search-control:focus-visible {
            outline: none;
            border-color: #32815d;
            box-shadow: 0 0 0 3px rgba(69,132,94,.14);
        }
        .period-filter-control:hover:not(:focus-visible) {
            border-color: #a9c5b2;
            background-color: #fff;
        }
        .filter-date-range {
            display: flex;
            grid-column: 1 / span 2;
            gap: 10px;
        }
        .filter-date-range .filter-field { flex: 1 1 0; }
        #dashboardFilterForm:not([data-periode="custom"]) .filter-date-range { display: none; }
        #dashboardFilterForm[data-periode="custom"] .filter-date-range { grid-column: 1 / span 5; }
        .report-download-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            align-self: end;
            border: 1px solid #12634e;
            background: linear-gradient(135deg, #08614e, #08745c);
            color: #fff;
            cursor: pointer;
            font-weight: 750;
            white-space: nowrap;
            box-shadow: 0 4px 10px rgba(8, 97, 78, .12);
        }
        .report-download-button:hover {
            transform: translateY(-1px);
            border-color: #075640;
            background: linear-gradient(135deg, #075640, #08614e);
            box-shadow: 0 7px 15px rgba(8, 97, 78, .18);
        }
        .hotspot-search {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: wrap;
            grid-column: 1 / -1;
            min-width: 0;
        }
        .hotspot-search-control {
            width: min(100%, 720px);
            min-width: 0;
            min-height: 44px;
            padding: 10px 14px 10px 40px;
            border: 1px solid #d6e3da;
            border-radius: 11px;
            background-color: rgba(255, 255, 255, .94);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%2375867c' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: 13px center;
            color: #25372f;
            font: inherit;
            font-size: 12px;
            transition: border-color .18s, box-shadow .18s, background .18s;
        }
        .hotspot-search input { flex: 1 1 190px; }
        .hotspot-search-result {
            flex-basis: 100%;
            margin: 5px 0 0 2px;
            color: #64766d;
            font-size: 11px;
        }
        .period-filter-error {
            grid-column: 1 / -1;
            color: #b91c1c;
            font-size: 12px;
        }
        .filter-update-status {
            grid-column: 1 / -1;
            margin: -3px 0 0;
            color: #64766d;
            font-size: 11px;
        }
        .filter-update-status.error { color: #b91c1c; }
        .table-scope-note {
            margin: -1px 0 16px;
            padding: 11px 13px;
            border: 1px solid #e4ece6;
            border-radius: 10px;
            background: #f8faf8;
            color: #64766d;
            font-size: 11.5px;
            line-height: 1.65;
        }
        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .table-card h3 {
            font-size: 14px;
            color: #20372d;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .table-card h3 svg {
            width: 16px;
            height: 16px;
            color: #2e7657;
            stroke-width: 2.5;
        }

        .table-wrapper {
            max-height: min(60vh, 640px);
            overflow: auto;
            margin: 0;
            padding: 0;
            border: 1px solid #e3ebe5;
            border-radius: 12px;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
            scrollbar-color: #b8c8bc #f2f6f3;
            transition: opacity .18s ease;
        }
        .table-wrapper.is-updating { opacity: .48; pointer-events: none; }
        .table-wrapper.is-updated tbody { animation: table-refresh-in .24s ease-out; }
        @keyframes table-refresh-in {
            from { opacity: .55; }
            to { opacity: 1; }
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 1180px;
        }
        th, td {
            padding: 12px 13px;
            text-align: left;
            border-bottom: 1px solid #edf1ed;
            vertical-align: middle;
        }
        th {
            background: #f3f7f4;
            font-weight: 700;
            color: #5e7066;
            text-transform: uppercase;
            font-size: 10.5px;
            letter-spacing: 0.6px;
            white-space: nowrap;
            position: sticky;
            top: 0;
            z-index: 1;
            box-shadow: 0 1px 0 #e3ebe5;
        }
        tbody tr { transition: background .15s; }
        tbody tr:nth-child(even) { background: #fbfcfb; }
        tbody tr:hover { background: #f0f6f1; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr.hotspot-row { cursor: pointer; }
        tbody tr.hotspot-row:focus-visible {
            outline: 2px solid #43835f;
            outline-offset: -2px;
        }
        tbody td { color: #314239; }
        tbody td strong { color: #1e382c; }

        /* Badge status */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            text-transform: capitalize;
        }
        .badge .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            flex-shrink: 0;
        }
        .badge.terdeteksi         { background: #fef9c3; color: #854d0e; }
        .badge.terdeteksi .dot    { background: #f1c40f; }
        .badge.indikasi_kebakaran { background: #ffedd5; color: #9a3412; }
        .badge.indikasi_kebakaran .dot { background: #e67e22; }
        .badge.potensi_tinggi     { background: #fee2e2; color: #991b1b; }
        .badge.potensi_tinggi .dot { background: #e74c3c; }

        /* Koordinat monospace */
        .coord {
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 12px;
            color: #52665a;
            white-space: nowrap;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #75857d;
        }
        /* ============ RESPONSIVE ============ */
        @media (max-width: 960px) {
            .period-filter-form { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            #dashboardFilterForm[data-periode="custom"] { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            #dashboardFilterForm[data-periode="custom"] .filter-date-range { grid-column: 1 / -1; }
        }
        @media (max-width: 768px) {
            .container { padding: 16px; }
            .header { padding: 12px 16px; }
            .header .brand h1 { font-size: 14px; }
            .header .brand-logo { width: 180px; }
            .header .nav a, .header .nav button { padding: 6px 10px; font-size: 11.5px; }
            .card .value { font-size: 26px; }
            .card .icon { width: 32px; height: 32px; }
            .card .icon svg { width: 16px; height: 16px; }
            .table-card { padding: 18px; }
            .table-card .table-head { grid-template-columns: minmax(0, 1fr) minmax(180px, 260px); }
            .table-wrapper { max-height: 65vh; }
        }
        @media (max-width: 520px) {
            .container { padding: 12px; }
            .header { position: static; align-items: flex-start; }
            .header .brand, .header .nav { width: 100%; }
            .header .brand-logos { padding: 4px 6px; border-radius: 8px; }
            .header .brand-logo { width: 154px; }
            .header .brand { gap: 8px; }
            .header .brand .update-info { font-size: 9.5px; line-height: 1.4; }
            .header .nav { justify-content: space-between; flex-wrap: wrap; }
            .header .nav a, .header .nav button { padding: 7px 9px; font-size: 11px; }
            .stats-grid { grid-template-columns: minmax(0, 1fr); gap: 12px; margin-bottom: 20px; }
            .section-title { font-size: 11.5px; }
            .chart-card { padding: 16px; }
            .chart-body { height: 240px; }
            .table-card { padding: 14px; }
            .table-card .table-head { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            .period-filter-form { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding: 12px; }
            #dashboardFilterForm[data-periode="custom"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            #dashboardFilterForm[data-periode="custom"] .filter-date-range { grid-column: 1 / -1; }
            .filter-date-range { flex-direction: column; }
            .period-filter-control { min-height: 42px; padding: 9px; font-size: 11px; }
            .report-download-button { grid-column: span 1; }
            .hotspot-search-control { width: 100%; }
            .table-wrapper { max-height: 70vh; }
            .table-scope-note { font-size: 11px; }
        }
        <?php echo $__env->make('components.info-tip-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </style>
    <?php echo $__env->make('components.responsive-ui-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>
        @media (max-width: 520px) {
            .header {
                display: grid;
                grid-template-columns: minmax(0, 1fr) auto;
                align-items: center;
                gap: 6px 8px;
                padding: 8px 10px 9px;
            }

            .header .brand {
                display: contents;
            }

            .header .brand-logos {
                grid-column: 1;
                grid-row: 1;
                padding: 3px 5px;
            }

            .header .brand-logo {
                width: min(106px, 100%);
            }

            .header .brand .update-info {
                grid-column: 1 / -1;
                grid-row: 2;
                gap: 3px;
                font-size: 10px;
                line-height: 1.35;
            }

            .header .brand .update-info > div {
                align-items: baseline;
                gap: 3px 5px;
                overflow-wrap: anywhere;
            }

            .header .brand .update-info strong {
                font-size: 10px;
            }

            .header .nav {
                grid-column: 2;
                grid-row: 1;
                align-self: center;
                justify-content: flex-end;
                gap: 2px;
                width: auto;
                max-width: calc(100vw - 148px);
                flex-wrap: nowrap;
                margin-left: 0;
                padding: 2px;
            }

            .header .nav a,
            .header .nav button,
            .header .nav .perhutani-upload-trigger {
                min-height: 40px;
                padding: 6px 5px;
                font-size: 10px;
            }

            .header .nav .settings-nav-link {
                gap: 4px;
            }

            .header .nav .settings-nav-link svg {
                width: 14px;
                height: 14px;
            }

            .container {
                padding: 12px 12px 24px;
            }

            .section-title {
                margin-bottom: 11px;
                font-size: 12px;
                letter-spacing: .65px;
            }

            .stats-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
                margin-bottom: 20px;
            }

            .card {
                padding: 16px;
                border-radius: 15px;
            }

            .card .label {
                font-size: 11px;
            }

            .card .value {
                font-size: 28px;
            }

            .card .sub {
                align-items: flex-start;
                font-size: 12px;
                line-height: 1.5;
                overflow-wrap: anywhere;
            }

            .card.status-card {
                padding: 15px 16px;
            }

            .chart-card {
                padding: 15px;
                border-radius: 15px;
            }

            .chart-card .chart-head {
                align-items: flex-start;
                gap: 6px;
            }

            .chart-card h3 {
                font-size: 13px;
            }

            .chart-card .chart-sub {
                font-size: 11px;
            }

            .chart-body {
                height: 220px;
            }

            .table-card {
                padding: 12px;
                border-radius: 15px;
            }

            .table-card .table-head {
                grid-template-columns: minmax(0, 1fr);
                gap: 12px;
            }

            .period-filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 9px;
                padding: 11px;
            }

            #dashboardFilterForm[data-periode="custom"] {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            #dashboardFilterForm[data-periode="custom"] .filter-date-range {
                grid-column: 1 / -1;
            }

            .filter-date-range {
                flex-direction: column;
                gap: 9px;
            }

            .period-filter-control {
                min-height: 44px;
                padding: 9px 10px;
                font-size: 12px;
            }

            select.period-filter-control,
            input.period-filter-control,
            .hotspot-search-control,
            .dashboard-filter-search {
                font-size: 16px;
            }

            .report-download-button {
                grid-column: span 1;
                min-height: 44px;
                gap: 6px;
                padding: 8px;
                font-size: 12px;
            }

            .hotspot-search-control {
                width: 100%;
                min-height: 46px;
            }

            .table-wrapper {
                max-height: 70dvh;
                overscroll-behavior-x: contain;
                -webkit-overflow-scrolling: touch;
            }

            table {
                min-width: 1180px;
            }
        }

        @media (max-width: 380px) {
            .header .brand-logo {
                width: min(96px, 100%);
            }

            .header .nav {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                width: min(220px, calc(100vw - 140px));
                max-width: calc(100vw - 140px);
            }

            .header .nav > a,
            .header .nav > form {
                min-width: 0;
            }

            .header .nav button {
                width: 100%;
                min-width: 0;
                justify-content: center;
            }

            .header .nav:not(:has(.settings-nav-link)) > form {
                grid-column: 1 / -1;
                justify-self: center;
                width: 50%;
            }

            .header .nav a,
            .header .nav button,
            .header .nav .perhutani-upload-trigger {
                min-height: 38px;
                padding: 6px 7px;
                font-size: 11px;
            }

            .container {
                padding-right: 10px;
                padding-left: 10px;
            }

            .card {
                padding: 14px;
            }

            .table-card {
                padding: 10px;
            }
        }
    </style>
    <?php echo $__env->make('components.header-time-visibility', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>

<!-- ============ HEADER ============ -->
<div class="header">
    <div class="brand">
        <div class="brand-logos" aria-label="PAKAWAN bersama Perhutani">
            <img class="brand-logo" src="<?php echo e(asset('images/pakawan-perhutani-logo.png')); ?>" alt="PAKAWAN dan Perhutani, Pemantauan Kebakaran Wilayah Perhutani">
        </div>
        <div class="update-info">
            <div>
                <span class="dot-live"></span>
                Data satelit diperbarui (<?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal yang digunakan sebagai acuan waktu.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal yang digunakan sebagai acuan waktu.']); ?>WIB / UTC <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>):
                <strong id="dashboardFetchTimeWib"><?php echo e($updateTerakhir ? $updateTerakhir->format('d M Y, H:i') : '-'); ?> WIB</strong>
                <span> | </span>
                <strong id="dashboardFetchTimeUtc"><?php echo e($updateTerakhir ? $updateTerakhir->copy()->utc()->format('d M Y, H:i') : '-'); ?> UTC</strong>
            </div>
            <div>
                <span class="dot-live" style="background:#fbbf24; box-shadow:0 0 0 3px rgba(251,191,36,0.25);"></span>
                Deteksi hotspot terbaru (<?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal. Waktu deteksi merupakan waktu pengamatan yang dilaporkan sumber data.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal. Waktu deteksi merupakan waktu pengamatan yang dilaporkan sumber data.']); ?>WIB / UTC <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>):
                <strong id="dashboardDetectedTimeWib"><?php echo e($hotspotTerbaruSavedAt ? $hotspotTerbaruSavedAt->format('d M Y, H:i') : '-'); ?> WIB</strong>
                <span> | </span>
                <strong id="dashboardDetectedTimeUtc"><?php echo e($hotspotTerbaruSavedAt ? $hotspotTerbaruSavedAt->copy()->utc()->format('d M Y, H:i') : '-'); ?> UTC</strong>
            </div>
        </div>
    </div>
    <div class="nav">
        <a href="<?php echo e(rtrim(request()->getBaseUrl(), '/')); ?>/" id="mapNavigationLink">Peta</a>
        <a href="<?php echo e(rtrim(request()->getBaseUrl(), '/')); ?>/dashboard" class="active">Dashboard</a>
        <?php echo $__env->make('components.settings-nav-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="POST" action="<?php echo e(rtrim(request()->getBaseUrl(), '/')); ?>/logout">
            <?php echo csrf_field(); ?>
            <button type="submit">Keluar</button>
        </form>
    </div>
</div>

<div class="container">

    <!-- ============ RINGKASAN WAKTU ============ -->
    <div class="section-title">Ringkasan Waktu</div>
    <div class="stats-grid">

        <div class="card hari-ini">
            <div class="card-head">
                <div class="label">12 Jam Terakhir</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($hariIni)); ?></div>
            <div class="sub">Jumlah dalam 12 jam terakhir • Data diperbarui <?php echo e($updateTerakhirFormatted ?? 'Belum ada data'); ?></div>
        </div>

        <div class="card total">
            <div class="card-head">
                <div class="label">24 Jam Terakhir</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M12 2v6M12 22v-6M4.93 4.93l4.24 4.24M14.83 14.83l4.24 4.24M2 12h6M22 12h-6M4.93 19.07l4.24-4.24M14.83 9.17l4.24-4.24"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($totalHotspot)); ?></div>
            <div class="sub">Jumlah dalam 24 jam terakhir • Data diperbarui <?php echo e($updateTerakhirFormatted ?? 'Belum ada data'); ?></div>
        </div>

        <div class="card minggu">
            <div class="card-head">
                <div class="label">Minggu Ini</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M3 10h18M8 3v4M16 3v4"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($mingguIni)); ?></div>
            <div class="sub">Jumlah sejak awal minggu • Data diperbarui <?php echo e($updateTerakhirFormatted ?? 'Belum ada data'); ?></div>
        </div>

        <div class="card bulan">
            <div class="card-head">
                <div class="label">Bulan Ini</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M3 17l6-6 4 4 8-8"/>
                        <path d="M14 7h7v7"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($bulanIni)); ?></div>
            <div class="sub"><?php echo e(now()->translatedFormat('F Y')); ?></div>
        </div>
    </div>

    <!-- ============ RINGKASAN STATUS ============ -->
    <div class="section-title">Ringkasan Status 12 Jam Terakhir</div>
    <div class="stats-grid">
        <div class="card status-card status-terdeteksi">
            <div class="card-head">
                <div class="label">Terdeteksi</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <circle cx="11" cy="11" r="7"/>
                        <path d="M20 20l-3.5-3.5"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($jumlahTerdeteksi)); ?></div>
            <div class="sub"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']); ?>Confidence <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?> rendah</div>
        </div>

        <div class="card status-card status-indikasi">
            <div class="card-head">
                <div class="label">Indikasi Kebakaran</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M12 2c1 4-3 5-3 9a3 3 0 006 0c0-1-.5-2-1-3 3 1 5 4 5 7a7 7 0 11-14 0c0-5 5-8 7-13z"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($jumlahIndikasi)); ?></div>
            <div class="sub"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']); ?>Confidence <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?> sedang</div>
        </div>

        <div class="card status-card status-potensi">
            <div class="card-head">
                <div class="label">Potensi Tinggi</div>
                <div class="icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M12 9v4M12 17h.01"/>
                        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
            </div>
            <div class="value"><?php echo e(number_format($jumlahPotensiTinggi)); ?></div>
            <div class="sub"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan konfirmasi kebakaran di lapangan.']); ?>Confidence <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?> tinggi</div>
        </div>
    </div>

    <!-- ============ CHART ============ -->
    <div class="section-title">Visualisasi Data</div>
    <div class="chart-grid">
        <div class="chart-card">
            <div class="chart-head">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M3 17l6-6 4 4 8-8"/>
                        <path d="M14 7h7v7"/>
                    </svg>
                    Tren Hotspot 7 Hari Terakhir
                </h3>
                <span class="chart-sub">Jumlah per hari</span>
            </div>
            <div class="chart-body">
                <canvas id="chartTren"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <div class="chart-head">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path d="M3 20h18M7 20V10M12 20V4M17 20v-7"/>
                    </svg>
                    Top 10 Kabupaten
                </h3>
                <span class="chart-sub">Seluruh data tersimpan</span>
            </div>
            <div class="chart-body">
                <canvas id="chartKabupaten"></canvas>
            </div>
        </div>
    </div>

    <!-- ============ TABEL HOTSPOT TERBARU ============ -->
    <div class="section-title" id="hotspotSectionTitle">Data <?php echo e($periodeLabel); ?></div>
    <div class="table-card">
        <div class="table-head">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M4 6h16M4 12h16M4 18h10"/>
                </svg>
                <span id="hotspotTableTitle">Data <?php echo e($periodeLabel); ?></span>
            </h3>
            <form method="GET" action="<?php echo e(rtrim(request()->getBaseUrl(), '/')); ?>/dashboard" id="dashboardFilterForm" class="period-filter-form" data-periode="<?php echo e($selectedPeriode); ?>">
                <div class="filter-field">
                    <label class="filter-control-label" for="periodeSelect">Periode</label>
                    <select name="periode" id="periodeSelect" class="period-filter-control">
                        <option value="12" <?php echo e($selectedPeriode == '12' ? 'selected' : ''); ?>>12 Jam</option>
                        <option value="24" <?php echo e($selectedPeriode == '24' ? 'selected' : ''); ?>>24 Jam</option>
                        <option value="48" <?php echo e($selectedPeriode == '48' ? 'selected' : ''); ?>>48 Jam</option>
                        <option value="week" <?php echo e($selectedPeriode == 'week' ? 'selected' : ''); ?>>Minggu Ini</option>
                        <option value="month" <?php echo e($selectedPeriode == 'month' ? 'selected' : ''); ?>>Bulan Ini</option>
                        <option value="custom" <?php echo e($selectedPeriode == 'custom' ? 'selected' : ''); ?>>Pilih Tanggal Manual</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="filter-control-label" for="provinceSelect">Provinsi</label>
                    <select name="provinsi" id="provinceSelect" class="period-filter-control">
                        <option value="">Semua Provinsi</option>
                        <?php $__currentLoopData = $provinceOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $provinceKey => $provinceName): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($provinceKey); ?>" <?php echo e($selectedProvince === $provinceKey ? 'selected' : ''); ?>><?php echo e($provinceName); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="filter-control-label" for="kabupatenSelect">Kabupaten/Kota</label>
                    <select name="kabupaten" id="kabupatenSelect" class="period-filter-control">
                        <option value="">Semua Kabupaten</option>
                        <?php $__currentLoopData = $kabupatenOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kabupaten): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($kabupaten); ?>" <?php echo e($selectedKabupaten === $kabupaten ? 'selected' : ''); ?>><?php echo e($kabupaten); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="filter-control-label" for="areaSelect">Kawasan</label>
                    <select name="kawasan" id="areaSelect" class="period-filter-control">
                        <option value="" <?php echo e($selectedKawasan === '' ? 'selected' : ''); ?>>Semua kawasan</option>
                        <option value="perhutani" <?php echo e($selectedKawasan === 'perhutani' ? 'selected' : ''); ?>>Kawasan Perhutani</option>
                        <option value="non_perhutani" <?php echo e($selectedKawasan === 'non_perhutani' ? 'selected' : ''); ?>>Kawasan Non-Perhutani</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label class="filter-control-label dashboard-kph-label" id="kphFilterLabel" for="kphSelect">
                        <span class="dashboard-kph-label-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M3 20h18M5 20V8l7-4 7 4v12M9 20v-6h6v6"/>
                            </svg>
                        </span>
                        Kawasan KPH
                    </label>
                    <select name="kph" id="kphSelect" class="period-filter-control">
                        <option value="" <?php echo e($selectedKph === '' ? 'selected' : ''); ?>>Semua KPH</option>
                        <?php $__currentLoopData = $kphOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $kph): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($kph); ?>" <?php echo e($selectedKph === $kph ? 'selected' : ''); ?>><?php echo e($kph); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
                <div class="filter-date-range">
                    <div class="filter-field">
                        <label class="filter-control-label" for="fromDate">Dari tanggal</label>
                        <input type="date" name="from" id="fromDate" class="period-filter-control" value="<?php echo e($selectedFrom ?? ''); ?>">
                    </div>
                    <div class="filter-field">
                        <label class="filter-control-label" for="untilDate">Sampai tanggal</label>
                        <input type="date" name="until" id="untilDate" class="period-filter-control" value="<?php echo e($selectedUntil ?? ''); ?>">
                    </div>
                </div>
                <button type="submit" formaction="<?php echo e(route('dashboard.export', ['format' => 'pdf'])); ?>" class="period-filter-control report-download-button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h6"/></svg>
                    <span>Unduh PDF</span>
                </button>
                <button type="submit" formaction="<?php echo e(route('dashboard.export', ['format' => 'excel'])); ?>" class="period-filter-control report-download-button">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13l4 4m0-4-4 4m8-4v4"/></svg>
                    <span>Unduh Excel</span>
                </button>
            </form>
            <div class="hotspot-search" role="search" aria-label="Cari data hotspot">
                <label class="visually-hidden" for="hotspotSearchInput">Cari hotspot</label>
                <input id="hotspotSearchInput" class="hotspot-search-control" type="search" placeholder="Cari di semua kolom..." autocomplete="off">
                <output id="hotspotSearchResult" class="hotspot-search-result" aria-live="polite"></output>
            </div>
            <p id="dashboardFilterStatus" class="filter-update-status" role="status" aria-live="polite" hidden></p>
            <?php if($errors->any()): ?>
                <div class="period-filter-error" role="alert"><?php echo e($errors->first()); ?></div>
            <?php endif; ?>
            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const form = document.getElementById('dashboardFilterForm');
                    const periode = document.getElementById('periodeSelect');
                    const province = document.getElementById('provinceSelect');
                    const kabupaten = document.getElementById('kabupatenSelect');
                    const area = document.getElementById('areaSelect');
                    const fromDate = document.getElementById('fromDate');
                    const untilDate = document.getElementById('untilDate');

                    const kph = document.getElementById('kphSelect');
                    if (!form || !periode || !province || !kabupaten || !area || !kph || !fromDate || !untilDate) return;

                    const filterSyncers = new Map();
                    const normalizeFilterText = value => value.trim().toLocaleLowerCase('id-ID');
                    const syncFilterMenuOverflow = () => {
                        if (!form.querySelector('.dashboard-filter-menu.is-open')) {
                            form.closest('.table-card')?.classList.remove('filter-menu-open');
                        }
                    };
                    const createDashboardFilter = select => {
                        const label = form.querySelector(`label[for="${select.id}"]`);
                        if (!label) return;
                        const filterName = label.textContent.trim().replace(/\s+/g, ' ');
                        const searchName = select === kph ? 'nama KPH' : filterName.toLocaleLowerCase('id-ID');

                        const wrapper = document.createElement('div');
                        wrapper.className = 'dashboard-filter-dropdown';

                        const toggle = document.createElement('button');
                        toggle.type = 'button';
                        toggle.id = `${select.id}Trigger`;
                        toggle.className = 'dashboard-filter-trigger';
                        toggle.setAttribute('aria-haspopup', 'listbox');
                        toggle.setAttribute('aria-expanded', 'false');
                        toggle.setAttribute('aria-controls', `${select.id}Options`);

                        const value = document.createElement('span');
                        value.className = 'dashboard-filter-trigger-value';
                        value.id = `${select.id}Value`;
                        const toggleIcon = document.createElement('span');
                        toggleIcon.className = 'dashboard-filter-trigger-icon';
                        toggleIcon.setAttribute('aria-hidden', 'true');
                        toggleIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><path d="m7 10 5 5 5-5"/></svg>';
                        toggle.append(value, toggleIcon);

                        const menu = document.createElement('div');
                        menu.className = 'dashboard-filter-menu';
                        menu.setAttribute('aria-hidden', 'true');

                        const searchWrap = document.createElement('div');
                        searchWrap.className = 'dashboard-filter-search-wrap';
                        const searchIcon = document.createElement('span');
                        searchIcon.className = 'dashboard-filter-search-icon';
                        searchIcon.setAttribute('aria-hidden', 'true');
                        searchIcon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>';

                        const search = document.createElement('input');
                        search.type = 'search';
                        search.id = `${select.id}Search`;
                        search.className = 'dashboard-filter-search';
                        search.placeholder = `Cari ${searchName}...`;
                        search.autocomplete = 'off';
                        search.spellcheck = false;
                        search.setAttribute('aria-label', `Cari ${filterName}`);
                        searchWrap.append(searchIcon, search);

                        const optionsList = document.createElement('div');
                        optionsList.id = `${select.id}Options`;
                        optionsList.className = 'dashboard-filter-options';
                        optionsList.setAttribute('role', 'listbox');
                        optionsList.setAttribute('aria-label', `Pilihan ${filterName}`);
                        menu.append(searchWrap, optionsList);

                        select.before(wrapper);
                        select.classList.add('dashboard-filter-native');
                        select.setAttribute('aria-hidden', 'true');
                        select.tabIndex = -1;
                        wrapper.append(select, toggle, menu);
                        if (!label.id) label.id = `${select.id}Label`;
                        label.htmlFor = toggle.id;
                        toggle.setAttribute('aria-labelledby', `${label.id} ${value.id}`);

                        const close = () => {
                            menu.classList.remove('is-open');
                            menu.setAttribute('aria-hidden', 'true');
                            toggle.setAttribute('aria-expanded', 'false');
                            syncFilterMenuOverflow();
                        };

                        const renderOptions = query => {
                            const normalizedQuery = normalizeFilterText(query);
                            const matches = Array.from(select.options).filter(option => {
                                return normalizeFilterText(`${option.textContent} ${option.value}`).includes(normalizedQuery);
                            });

                            optionsList.replaceChildren();
                            if (matches.length === 0) {
                                const empty = document.createElement('div');
                                empty.className = 'dashboard-filter-empty';
                                empty.setAttribute('role', 'status');
                                empty.textContent = `Tidak ada pilihan ${filterName.toLocaleLowerCase('id-ID')} yang cocok.`;
                                optionsList.append(empty);
                                return;
                            }

                            matches.forEach(option => {
                                const button = document.createElement('button');
                                button.type = 'button';
                                button.className = 'dashboard-filter-option';
                                button.setAttribute('role', 'option');
                                button.setAttribute('aria-selected', String(option.selected));

                                const name = document.createElement('span');
                                name.className = 'dashboard-filter-option-name';
                                name.textContent = option.textContent.trim();
                                button.append(name);

                                button.addEventListener('mousedown', event => event.preventDefault());
                                button.addEventListener('click', () => {
                                    const changed = select.value !== option.value;
                                    select.value = option.value;
                                    sync();
                                    if (changed) select.dispatchEvent(new Event('change', { bubbles: true }));
                                    toggle.focus();
                                });
                                optionsList.append(button);
                            });
                        };

                        const sync = () => {
                            const selectedOption = select.options[select.selectedIndex];
                            value.textContent = selectedOption ? selectedOption.textContent.trim() : `Pilih ${filterName.toLocaleLowerCase('id-ID')}`;
                            toggle.title = value.textContent;
                            close();
                        };

                        const open = () => {
                            search.value = '';
                            renderOptions('');
                            menu.classList.add('is-open');
                            menu.setAttribute('aria-hidden', 'false');
                            toggle.setAttribute('aria-expanded', 'true');
                            form.closest('.table-card')?.classList.add('filter-menu-open');
                            search.focus();
                        };

                        toggle.addEventListener('click', () => {
                            if (menu.classList.contains('is-open')) close();
                            else open();
                        });
                        search.addEventListener('input', () => renderOptions(search.value));
                        search.addEventListener('keydown', event => {
                            if (event.key === 'Escape') {
                                event.preventDefault();
                                close();
                                toggle.focus();
                            } else if (event.key === 'ArrowDown') {
                                event.preventDefault();
                                optionsList.querySelector('.dashboard-filter-option')?.focus();
                            } else if (event.key === 'Enter') {
                                const firstOption = optionsList.querySelector('.dashboard-filter-option');
                                if (firstOption) {
                                    event.preventDefault();
                                    firstOption.click();
                                }
                            }
                        });
                        optionsList.addEventListener('keydown', event => {
                            const buttons = Array.from(optionsList.querySelectorAll('.dashboard-filter-option'));
                            const currentIndex = buttons.indexOf(document.activeElement);
                            if (event.key === 'ArrowDown' && currentIndex < buttons.length - 1) {
                                event.preventDefault();
                                buttons[currentIndex + 1].focus();
                            } else if (event.key === 'ArrowUp') {
                                event.preventDefault();
                                if (currentIndex <= 0) search.focus();
                                else buttons[currentIndex - 1].focus();
                            } else if (event.key === 'Escape') {
                                event.preventDefault();
                                close();
                                toggle.focus();
                            }
                        });
                        document.addEventListener('click', event => {
                            if (!wrapper.contains(event.target)) close();
                        });
                        select.addEventListener('change', sync);

                        filterSyncers.set(select.id, sync);
                        sync();
                    };
                    [periode, province, kabupaten, area, kph].forEach(createDashboardFilter);
                    window.syncDashboardFilterSearchers = () => filterSyncers.forEach(sync => sync());

                    const update = function () {
                        updateDashboardTable();
                    };

                    periode.addEventListener('change', update);
                    province.addEventListener('change', function () {
                        kabupaten.value = '';
                        filterSyncers.get(kabupaten.id)?.();
                        update();
                    });
                    kabupaten.addEventListener('change', update);
                    area.addEventListener('change', update);
                    kph.addEventListener('change', update);
                    fromDate.addEventListener('change', update);
                    untilDate.addEventListener('change', update);
                });
            </script>
        </div>
        <p class="table-scope-note">Filter periode, provinsi, kabupaten, kawasan, dan KPH hanya berlaku untuk tabel ini. Kawasan dibagi menjadi Kawasan Perhutani dan Kawasan Non-Perhutani berdasarkan batas Perhutani yang tersedia. Pilihan kabupaten menyesuaikan provinsi yang dipilih. Pengamatan berulang pada titik yang sama dikelompokkan; buka detail baris untuk melihat rekamannya. Ringkasan memakai rentang tetap yang ditampilkan pada setiap kartu, tren menampilkan 7 hari terakhir, dan peringkat kabupaten/kota memakai seluruh data tersimpan. Klik baris hotspot untuk melihat titik tersebut di peta.</p>
        <div class="table-wrapper" id="hotspotTableWrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Waktu observasi hotspot yang dilaporkan oleh penyedia data, ditampilkan dalam WIB.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Waktu observasi hotspot yang dilaporkan oleh penyedia data, ditampilkan dalam WIB.']); ?>Waktu deteksi <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Waktu aplikasi menerima dan menyimpan data hotspot. Dapat berbeda dari waktu deteksi.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Waktu aplikasi menerima dan menyimpan data hotspot. Dapat berbeda dari waktu deteksi.']); ?>Masuk sistem <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Posisi lokasi dalam lintang dan bujur.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Posisi lokasi dalam lintang dan bujur.']); ?>Koordinat <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th>Kecamatan</th>
                        <th>Kabupaten</th>
                        <th>Provinsi</th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Menunjukkan apakah titik berada di area Perhutani yang tercatat pada peta.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Menunjukkan apakah titik berada di area Perhutani yang tercatat pada peta.']); ?>Kawasan <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Kawasan Pemangkuan Hutan tempat titik Perhutani berada. Titik non-Perhutani ditampilkan dengan tanda -.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Kawasan Pemangkuan Hutan tempat titik Perhutani berada. Titik non-Perhutani ditampilkan dengan tanda -.']); ?>KPH <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'FIRMS NASA menyajikan deteksi MODIS (Moderate Resolution Imaging Spectroradiometer) dan VIIRS (Visible Infrared Imaging Radiometer Suite), termasuk sensor pada satelit NOAA-20 dan Suomi NPP. Himawari-9 menggunakan sensor AHI (Advanced Himawari Imager); data kebakarannya berasal dari produk L2 WLF JAXA P-Tree. Himawari mengamati wilayah lebih sering, tetapi publikasi datanya dapat tertunda. Deteksi satelit adalah indikasi panas dan tetap perlu diverifikasi di lapangan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'FIRMS NASA menyajikan deteksi MODIS (Moderate Resolution Imaging Spectroradiometer) dan VIIRS (Visible Infrared Imaging Radiometer Suite), termasuk sensor pada satelit NOAA-20 dan Suomi NPP. Himawari-9 menggunakan sensor AHI (Advanced Himawari Imager); data kebakarannya berasal dari produk L2 WLF JAXA P-Tree. Himawari mengamati wilayah lebih sering, tetapi publikasi datanya dapat tertunda. Deteksi satelit adalah indikasi panas dan tetap perlu diverifikasi di lapangan.']); ?>Satelit <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan kepastian bahwa api masih aktif.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keyakinan sumber terhadap deteksi panas; bukan kepastian bahwa api masih aktif.']); ?>Confidence <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Fire Radiative Power atau daya radiasi api; laju energi yang dipancarkan. Satuan yang ditampilkan adalah MW (megawatt).']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Fire Radiative Power atau daya radiasi api; laju energi yang dipancarkan. Satuan yang ditampilkan adalah MW (megawatt).']); ?>FRP <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                        <th><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Kategori indikasi yang dihitung aplikasi dari confidence dan FRP; tetap perlu verifikasi lapangan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Kategori indikasi yang dihitung aplikasi dari confidence dan FRP; tetap perlu verifikasi lapangan.']); ?>Status <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $hotspotTerbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $satelitLabel = $h->satelliteLabel();
                            $kawasanLabel = $h->areaLabel();
                            $provinsiLabel = $h->provinsi ?: \App\Services\HotspotService::provinceForKabupaten($h->kabupaten);
                            $systemEnteredAt = $h->fetched_at ?? $h->created_at;
                        ?>
                        <tr
                            class="hotspot-row"
                            data-map-url="<?php echo e(route('peta', ['hotspot' => $h->id])); ?>"
                            tabindex="0"
                            aria-label="Lihat hotspot #<?php echo e($h->id); ?> di peta"
                        >
                            <td><strong><?php echo e($index + 1); ?></strong></td>
                            <td>
                                <strong><?php echo e($h->detected_at->format('d M H:i')); ?></strong>
                                <?php if(($h->observation_count ?? 1) > 1): ?>
                                    <details style="margin-top: 4px;">
                                        <summary><?php echo e($h->observation_count); ?> <?php echo e($h->observation_period_label); ?></summary>
                                        <ul style="margin: 4px 0 0; padding-left: 16px;">
                                            <?php $__currentLoopData = $h->observation_history; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $observation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                <li><a href="<?php echo e(route('peta', ['hotspot' => $observation->id])); ?>">#<?php echo e($observation->id); ?> · <?php echo e($observation->detected_at->format('H:i:s')); ?></a> · FRP <?php echo e($observation->frp ?? '-'); ?> MW · <?php echo e(str_replace('_', ' ', $observation->status ?? 'terdeteksi')); ?></li>
                                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                        </ul>
                                    </details>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($systemEnteredAt ? $systemEnteredAt->copy()->setTimezone('Asia/Jakarta')->format('d M Y H:i:s').' WIB' : 'Tidak tercatat'); ?></td>
                            <td class="coord"><?php echo e(number_format($h->latitude, 4)); ?>, <?php echo e(number_format($h->longitude, 4)); ?></td>
                            <td><?php echo e($h->kecamatan ?? '-'); ?></td>
                            <td><strong><?php echo e($h->kabupaten ?? '-'); ?></strong></td>
                            <td><?php echo e($provinsiLabel ? (in_array($provinsiLabel, ['jawa_barat', 'banten'], true) ? \Illuminate\Support\Str::headline($provinsiLabel) : $provinsiLabel) : '-'); ?></td>
                            <td>
                                <?php if($h->is_perhutani): ?>
                                    <span class="badge success" style="background:#1abc9c; color:#fff;"><?php echo e($kawasanLabel); ?></span>
                                <?php else: ?>
                                    <span class="badge" style="background:#dfe6e9; color:#2d3436;"><?php echo e($kawasanLabel); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($h->is_perhutani ? ($h->kph ?: '-') : '-'); ?></td>
                            <td><?php echo e($satelitLabel); ?></td>
                            <td><?php echo e($h->confidence ?? '-'); ?>%</td>
                            <td><?php echo e($h->frp ?? '-'); ?><?php echo e($h->frp !== null ? ' MW' : ''); ?></td>
                            <td>
                                <span class="badge <?php echo e($h->status); ?>">
                                    <span class="dot"></span>
                                    <?php echo e(str_replace('_', ' ', $h->status)); ?>

                                </span>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="14">
                                <div class="empty-state">
                                    Tidak ada data hotspot untuk periode yang dipilih.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    // ============ CHART 1: Tren 7 hari ============
    let dashboardFilterRequest = null;
    const hotspotSnapshotUrl = <?php echo json_encode(route('api.hotspots.snapshot'), 15, 512) ?>;

    function formatDashboardTimestamp(value, timeZone, suffix) {
        if (!value) return `- ${suffix}`;

        const parts = new Intl.DateTimeFormat('id-ID', {
            timeZone,
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(new Date(value)).reduce((result, part) => {
            result[part.type] = part.value;
            return result;
        }, {});

        return `${parts.day} ${parts.month} ${parts.year}, ${parts.hour}:${parts.minute} ${suffix}`;
    }

    async function refreshDashboardTimestamps() {
        try {
            const response = await fetch(hotspotSnapshotUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
            });
            if (!response.ok) throw new Error(`Pembaruan waktu gagal (HTTP ${response.status}).`);

            const snapshot = await response.json();
            document.getElementById('dashboardFetchTimeWib').textContent =
                formatDashboardTimestamp(snapshot.fetch_updated_at, 'Asia/Jakarta', 'WIB');
            document.getElementById('dashboardFetchTimeUtc').textContent =
                formatDashboardTimestamp(snapshot.fetch_updated_at, 'UTC', 'UTC');
            document.getElementById('dashboardDetectedTimeWib').textContent =
                formatDashboardTimestamp(snapshot.updated_at, 'Asia/Jakarta', 'WIB');
            document.getElementById('dashboardDetectedTimeUtc').textContent =
                formatDashboardTimestamp(snapshot.updated_at, 'UTC', 'UTC');
        } catch (error) {
            console.error('Gagal memperbarui waktu data hotspot:', error);
        }
    }

    refreshDashboardTimestamps();
    window.setInterval(refreshDashboardTimestamps, 60 * 1000);

    async function updateDashboardTable(targetUrl = null, updateHistory = true) {
        const form = document.getElementById('dashboardFilterForm');
        const wrapper = document.getElementById('hotspotTableWrapper');
        const status = document.getElementById('dashboardFilterStatus');
        const currentBody = wrapper?.querySelector('tbody');
        if (!form || !wrapper || !currentBody || !status) return;

        dashboardFilterRequest?.abort();
        const requestController = new AbortController();
        dashboardFilterRequest = requestController;
        const requestUrl = targetUrl
            ? new URL(targetUrl, window.location.href)
            : new URL(form.action, window.location.href);

        if (!targetUrl) {
            requestUrl.search = new URLSearchParams(new FormData(form)).toString();
        }

        if (requestUrl.origin !== window.location.origin) {
            dashboardFilterRequest = null;
            status.hidden = false;
            status.classList.add('error');
            status.textContent = 'Pembaruan filter dibatalkan karena alamat tidak valid.';
            return;
        }

        wrapper.classList.remove('is-updated');
        wrapper.classList.add('is-updating');
        status.hidden = true;
        status.classList.remove('error');
        status.textContent = '';

        try {
            const response = await fetch(requestUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: requestController.signal,
            });
            if (!response.ok) throw new Error(`Permintaan filter gagal (HTTP ${response.status}).`);

            const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const responseForm = responseDocument.getElementById('dashboardFilterForm');
            const responseWrapper = responseDocument.getElementById('hotspotTableWrapper');
            const responseBody = responseWrapper?.querySelector('tbody');
            const responseTitle = responseDocument.getElementById('hotspotTableTitle');
            const responseSectionTitle = responseDocument.getElementById('hotspotSectionTitle');
            const responseKabupaten = responseDocument.getElementById('kabupatenSelect');
            const responseKph = responseDocument.getElementById('kphSelect');
            if (!responseForm || !responseBody || !responseTitle || !responseSectionTitle || !responseKabupaten || !responseKph) {
                throw new Error('Respons filter tidak lengkap. Silakan muat ulang halaman.');
            }

            const kabupaten = document.getElementById('kabupatenSelect');
            kabupaten.replaceChildren(...Array.from(responseKabupaten.children, option => option.cloneNode(true)));
            ['periodeSelect', 'provinceSelect', 'kabupatenSelect', 'areaSelect', 'kphSelect', 'fromDate', 'untilDate'].forEach(id => {
                const currentControl = document.getElementById(id);
                const responseControl = responseForm.querySelector(`#${id}`);
                if (currentControl && responseControl) currentControl.value = responseControl.value;
            });
            window.syncDashboardFilterSearchers?.();
            form.dataset.periode = responseForm.dataset.periode;
            currentBody.innerHTML = responseBody.innerHTML;
            document.getElementById('hotspotTableTitle').textContent = responseTitle.textContent;
            document.getElementById('hotspotSectionTitle').textContent = responseSectionTitle.textContent;
            filterHotspotTable();

            if (updateHistory) {
                window.history.pushState({}, '', requestUrl);
            }
            wrapper.classList.remove('is-updating');
            wrapper.classList.add('is-updated');
            window.setTimeout(() => wrapper.classList.remove('is-updated'), 260);
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error('Gagal memperbarui tabel hotspot:', error);
            status.hidden = false;
            status.classList.add('error');
            status.textContent = 'Filter belum dapat diperbarui. Periksa koneksi lalu coba lagi.';
        } finally {
            if (dashboardFilterRequest === requestController) {
                dashboardFilterRequest = null;
                wrapper.classList.remove('is-updating');
            }
        }
    }

    window.addEventListener('popstate', () => updateDashboardTable(window.location.href, false));

    const ctxTren = document.getElementById('chartTren').getContext('2d');
    const gradientTren = ctxTren.createLinearGradient(0, 0, 0, 260);
    gradientTren.addColorStop(0, 'rgba(231, 76, 60, 0.35)');
    gradientTren.addColorStop(1, 'rgba(231, 76, 60, 0.02)');

    new Chart(ctxTren, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chartTanggal, 15, 512) ?>,
            datasets: [{
                label: 'Jumlah Hotspot',
                data: <?php echo json_encode($chartTotal, 15, 512) ?>,
                borderColor: '#e74c3c',
                backgroundColor: gradientTren,
                borderWidth: 2.5,
                tension: 0.35,
                fill: true,
                pointBackgroundColor: '#fff',
                pointBorderColor: '#e74c3c',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    padding: 10,
                    cornerRadius: 8,
                    titleFont: { size: 12, weight: 'bold' },
                    bodyFont: { size: 12 },
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: '#94a3b8', font: { size: 11 } },
                    grid: { color: '#f1f5f9' }
                },
                x: {
                    ticks: { color: '#94a3b8', font: { size: 11 } },
                    grid: { display: false }
                }
            }
        }
    });

    // ============ CHART 2: Top 10 Kabupaten ============
    const ctxKab = document.getElementById('chartKabupaten').getContext('2d');
    new Chart(ctxKab, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($topKabupaten->pluck('kabupaten'), 15, 512) ?>,
            datasets: [{
                label: 'Jumlah Hotspot',
                data: <?php echo json_encode($topKabupaten->pluck('total'), 15, 512) ?>,
                backgroundColor: [
                    '#e74c3c', '#e67e22', '#f39c12', '#f1c40f', '#2ecc71',
                    '#1abc9c', '#3498db', '#9b59b6', '#34495e', '#95a5a6'
                ],
                borderRadius: 6,
                borderSkipped: false,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.95)',
                    padding: 10,
                    cornerRadius: 8,
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { precision: 0, color: '#94a3b8', font: { size: 11 } },
                    grid: { color: '#f1f5f9' }
                },
                y: {
                    ticks: { color: '#475569', font: { size: 11, weight: '600' } },
                    grid: { display: false }
                }
            }
        }
    });

    const hotspotSearchInput = document.getElementById('hotspotSearchInput');
    const hotspotSearchResult = document.getElementById('hotspotSearchResult');
    const hotspotTableBody = document.querySelector('.table-wrapper tbody');

    function filterHotspotTable() {
        if (!hotspotSearchInput || !hotspotTableBody) return;

        const query = hotspotSearchInput.value.trim().toLocaleLowerCase('id-ID');
        const rows = Array.from(hotspotTableBody.querySelectorAll('tr.hotspot-row'));
        let visibleCount = 0;

        rows.forEach(row => {
            const matches = !query || row.innerText.toLocaleLowerCase('id-ID').includes(query);

            row.hidden = !matches;
            if (matches) visibleCount++;
        });

        let emptyRow = document.getElementById('hotspotSearchEmptyRow');
        if (rows.length > 0 && visibleCount === 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.id = 'hotspotSearchEmptyRow';
                emptyRow.innerHTML = '<td colspan="14"><div class="empty-state">Tidak ada hotspot yang cocok dengan pencarian.</div></td>';
                hotspotTableBody.appendChild(emptyRow);
            }
            emptyRow.hidden = false;
        } else if (emptyRow) {
            emptyRow.hidden = true;
        }

        if (hotspotSearchResult) {
            hotspotSearchResult.textContent = query
                ? `Menampilkan ${visibleCount} dari ${rows.length} hotspot`
                : `${rows.length.toLocaleString('id-ID')} hotspot`;
        }
    }

    hotspotSearchInput?.addEventListener('input', filterHotspotTable);
    filterHotspotTable();

    hotspotTableBody?.addEventListener('click', function (event) {
        const row = event.target.closest('tr.hotspot-row');
        if (!row || event.target.closest('a, button, summary, input, select, textarea')) return;
        window.location.assign(row.dataset.mapUrl);
    });

    hotspotTableBody?.addEventListener('keydown', function (event) {
        const row = event.target.closest('tr.hotspot-row');
        if (event.key !== 'Enter' || !row) return;
        event.preventDefault();
        window.location.assign(row.dataset.mapUrl);
    });
</script>

</body>
</html><?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/dashboard.blade.php ENDPATH**/ ?>