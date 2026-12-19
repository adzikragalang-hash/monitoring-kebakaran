<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Peta - Monitoring Kebakaran</title>
    @include('components.favicon')

    <script>
        (() => {
            const sockets = new Set();
            const NativeWebSocket = window.WebSocket;
            window.WebSocket = new Proxy(NativeWebSocket, {
                construct(target, args) {
                    const socket = Reflect.construct(target, args);
                    sockets.add(socket);
                    socket.addEventListener('close', () => sockets.delete(socket), { once: true });
                    return socket;
                }
            });
            window.closeMapWebSockets = () => sockets.forEach(socket => {
                if (socket.readyState < WebSocket.CLOSING) socket.close(1000, 'Navigating away');
            });
        })();
    </script>

    @vite('resources/js/app.js')

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @include('components.page-transition-styles')
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body { height: 100%; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #eef3f7;
            color: #1f2937;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* ============ HEADER ============ */
        .header {
            background: linear-gradient(110deg, rgba(15, 35, 48, 0.9), rgba(31, 59, 77, 0.72));
            color: white;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 6px 24px rgba(5, 20, 30, 0.12);
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            position: absolute;
            inset: 0 0 auto;
            z-index: 1300;
            flex-shrink: 0;
            gap: 18px;
        }
        .header .brand h1 {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.2px;
            line-height: 1.3;
        }
        .header .brand { min-width: 0; display: flex; align-items: center; gap: 12px; }
        .header .brand-logos {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 0 0 auto;
            align-self: flex-start;
            width: max-content;
            max-width: 100%;
            padding: 5px 7px;
            border: 1px solid rgba(255,255,255,.5);
            border-radius: 9px;
            background: rgba(235, 243, 231, .94);
            box-shadow: 0 4px 12px rgba(5,20,30,.18);
        }
        .header .brand-logo { display: block; width: 188px; height: auto; object-fit: contain; }
        .header .brand .update-info {
            font-size: 10px;
            color: rgba(226, 239, 247, 0.86);
            min-width: 0;
            margin-top: 0;
            font-weight: 500;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
            overflow-wrap: anywhere;
        }
        .header .brand .update-info .dot-live {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 3px rgba(34,197,94,0.25);
            animation: pulse-live 1.8s ease-in-out infinite;
        }
        @keyframes pulse-live {
            0%, 100% { box-shadow: 0 0 0 3px rgba(34,197,94,0.25); }
            50%      { box-shadow: 0 0 0 6px rgba(34,197,94,0.05); }
        }
        .header .brand .update-info strong { color: #fff; }
        .header .brand .update-info > div { display: flex; align-items: center; gap: 5px; flex-wrap: wrap; }
        .header .brand .update-info .dot-live { flex: 0 0 6px; }

        .header .nav {
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 4px;
            background: rgba(255,255,255,0.10);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
        }
        .header .nav form { display: flex; }
        .header .nav a {
            color: #ecf0f1;
            text-decoration: none;
            padding: 6px 13px;
            border-radius: 7px;
            font-weight: 700;
            font-size: 12px;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .header .nav button {
            border: 0;
            background: transparent;
            color: #ecf0f1;
            padding: 6px 13px;
            border-radius: 7px;
            font: inherit;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .header .coordinate-search-control {
            position: absolute;
            top: calc(100% + 8px);
            right: 20px;
            z-index: 1400;
        }
        .header .coordinate-search-toggle {
            position: static;
            display: grid;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            place-items: center;
            padding: 0;
            border: 1px solid rgba(255, 255, 255, 0.58);
            border-radius: 11px;
            background: rgba(255, 255, 255, 0.16);
            color: #fff;
            box-shadow: 0 5px 16px rgba(5, 20, 30, 0.18);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .header .coordinate-search-toggle:hover { background: rgba(255, 255, 255, 0.26); color: #fff; }
        .header .coordinate-search-toggle[hidden] { display: none; }
        .header .coordinate-search {
            top: 0;
            right: 0;
            width: min(440px, calc(100vw - 32px));
            height: 40px;
            gap: 5px;
            padding: 4px;
            border-color: rgba(255, 255, 255, 0.78);
            border-radius: 11px;
            background: rgba(248, 251, 255, 0.96);
            box-shadow: 0 8px 24px rgba(5, 20, 30, 0.24);
        }
        .header .coordinate-search-toggle:focus-visible,
        .header .coordinate-search button:focus-visible {
            outline: 3px solid rgba(125, 211, 252, 0.8);
            outline-offset: 2px;
        }
        .filter-layer-section {
            display: block;
            margin: 0 0 10px;
            padding: 11px;
            border: 1px solid rgba(203, 213, 225, 0.8);
            border-radius: 13px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.94), rgba(241, 247, 251, 0.88));
            box-shadow: 0 4px 14px rgba(15, 35, 48, 0.06);
        }
        .filter-layer-heading {
            display: flex;
            align-items: center;
            gap: 7px;
            margin-bottom: 9px;
        }
        .filter-layer-title {
            color: #475569;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
        }
        .filter-layer-icon {
            display: inline-flex;
            width: 19px;
            height: 19px;
            align-items: center;
            justify-content: center;
            flex: 0 0 19px;
            border-radius: 6px;
            background: #eaf3ff;
            color: #2874bd;
        }
        .filter-layer-icon svg {
            width: 12px;
            height: 12px;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
        .filter-layer-control { width: 100%; }
        .filter-layer-control .leaflet-control-layers {
            float: none;
            width: 100%;
            margin: 0 !important;
            border: 0;
            border-radius: 0;
            box-shadow: none;
            background: transparent;
        }
        .filter-layer-control .leaflet-control-layers-toggle {
            display: none !important;
        }
        .filter-layer-control .leaflet-control-layers-expanded {
            position: static;
            width: 100%;
            padding: 0;
            border: 0;
            background: transparent;
        }
        .filter-layer-control .leaflet-control-layers-list {
            display: block !important;
            background: transparent;
        }
        .filter-layer-control .leaflet-control-layers-separator {
            height: 1px;
            margin: 9px 0;
            border: 0;
            background: #dce5eb;
        }
        .filter-layer-control .leaflet-control-layers-base label {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 34px;
            margin: 0 0 5px;
            padding: 7px 9px;
            border: 1px solid #e0e8ee;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.82);
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            cursor: pointer;
            transition: background-color 0.18s, border-color 0.18s, box-shadow 0.18s;
        }
        .filter-layer-control .leaflet-control-layers-base label:hover {
            border-color: #b7d2e7;
            background: #f7fbff;
        }
        .filter-layer-control .leaflet-control-layers-base label:has(input:checked) {
            border-color: #6da9d8;
            background: #edf6ff;
            color: #164e7a;
            box-shadow: inset 3px 0 #3182c4;
        }
        .filter-layer-control .leaflet-control-layers-base input {
            flex: 0 0 auto;
            margin: 0;
            accent-color: #2477b8;
        }
        .filter-layer-control .leaflet-control-layers-base label:has(input:focus-visible),
        .filter-layer-control .leaflet-control-layers-overlays label:has(input:focus-visible) {
            outline: 3px solid rgba(37, 132, 198, 0.3);
            outline-offset: 2px;
        }
        .filter-layer-control .leaflet-control-layers-overlays label {
            display: flex;
            align-items: center;
            gap: 8px;
            min-height: 36px;
            margin: 0;
            padding: 8px 9px;
            border: 1px solid #d5e8dc;
            border-radius: 9px;
            background: rgba(241, 250, 244, 0.86);
            color: #315a3f;
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            cursor: pointer;
            transition: background-color 0.18s, border-color 0.18s, box-shadow 0.18s;
        }
        .filter-layer-control .leaflet-control-layers-overlays label:hover {
            border-color: #a9d2b6;
            background: #f0faf3;
        }
        .filter-layer-control .leaflet-control-layers-overlays label:has(input:checked) {
            border-color: #86c39a;
            background: #eaf7ee;
            box-shadow: inset 3px 0 #36a05b;
        }
        .filter-layer-control .leaflet-control-layers-overlays input {
            flex: 0 0 auto;
            margin: 0;
            accent-color: #27894a;
        }
        .header .nav a:hover { background: rgba(255,255,255,0.15); }
        .header .nav button:hover { background: rgba(255,255,255,0.15); }
        .header .nav a.active {
            background: rgba(255,255,255,0.96);
            color: #1e293b;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        /* ============================================================
           FILTER PANEL — compact version
           ============================================================ */
        .filter-panel {
            position: absolute;
            top: calc(var(--map-header-height, 82px) + 10px);
            left: 16px;
            right: auto;
            width: min(370px, calc(100% - 32px));
            max-height: calc(100% - var(--map-header-height, 82px) - 22px);
            overflow-y: auto;
            z-index: 1100;

            background: rgba(244, 249, 253, 0.76);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 16px;
            box-shadow: 0 18px 48px rgba(5, 20, 30, 0.24);
            padding: 12px 12px 0;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            scrollbar-width: thin;
            scrollbar-color: rgba(100, 116, 139, 0.35) transparent;

            transform-origin: top center;
            opacity: 1;
            transform: translateY(0) scaleY(1);
            transition:
                opacity 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.32s cubic-bezier(0.4, 0, 0.2, 1),
                visibility 0s linear 0s;
            will-change: opacity, transform;
        }
        .filter-panel.collapsed {
            opacity: 0;
            transform: translateY(-14px) scaleY(0.96);
            visibility: hidden;
            pointer-events: none;
            transition:
                opacity 0.24s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                visibility 0s linear 0.28s;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 8px;
            align-items: stretch;
            padding-bottom: 8px;
        }

        .filter-card {
            position: relative;
            z-index: 0;
            background: rgba(255, 255, 255, 0.68);
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 12px;
            padding: 9px 10px;
            box-shadow: 0 3px 12px rgba(16, 24, 40, 0.045);
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color 0.25s, box-shadow 0.25s;
        }
        .filter-card:has(.dropdown.open) { z-index: 10; }
        .filter-card:hover {
            border-color: #d4e4f0;
            box-shadow: 0 2px 6px rgba(16, 24, 40, 0.05);
        }
        .filter-card .card-label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 9.5px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .filter-card .card-label .ico {
            width: 16px; height: 16px;
            border-radius: 5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .filter-card .card-label .ico svg { width: 10px; height: 10px; stroke-width: 3; }
        .ico-blue   { background: #eff6ff; color: #2e86de; }
        .ico-emerald{ background: #ecfdf5; color: #10b981; }
        .ico-amber  { background: #fffbeb; color: #f59e0b; }
        .ico-rose   { background: #fff1f2; color: #e11d48; }
        .ico-indigo { background: #eef2ff; color: #4f46e5; }

        .filter-row-1 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            align-items: stretch;
            position: relative;
            z-index: 2;
        }
        .filter-row-1 > .filter-card-wide,
        .filter-row-1 > div:last-child { grid-column: 1 / -1; }
        .filter-row-1 > div:last-child { justify-content: flex-end !important; }
        .filter-row-2 {
            display: grid;
            grid-template-columns: 0.9fr 1.6fr;
            gap: 8px;
            margin-top: 8px;
            position: relative;
            z-index: 1;
        }

        /* Custom dropdown — compact */
        .dropdown { position: relative; width: 100%; user-select: none; }
        .dropdown-toggle {
            width: 100%;
            padding: 6px 28px 6px 10px;
            border: 1px solid #dbe6f0;
            border-radius: 8px;
            font-size: 12px;
            font-family: inherit;
            background: #f9fcff;
            color: #1e293b;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            outline: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            transition:
                border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                box-shadow 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                background 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }
        .dropdown-toggle:hover { background: #f1f7ff; border-color: #cbdff0; }
        .dropdown.open .dropdown-toggle {
            border-color: #4aa3ff;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(74, 163, 255, 0.14);
        }
        .dropdown-toggle::after {
            content: '';
            position: absolute;
            right: 10px; top: 50%;
            width: 10px; height: 10px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
            background-size: contain;
            background-repeat: no-repeat;
            transform: translateY(-50%) rotate(0deg);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), background-image 0.25s;
        }
        .dropdown.open .dropdown-toggle::after {
            transform: translateY(-50%) rotate(-180deg);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232e86de' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 5px);
            left: 0; right: 0;
            background: #ffffff;
            border: 1px solid #e0eaf3;
            border-radius: 13px;
            box-shadow: 0 16px 36px rgba(15, 23, 42, 0.18), 0 4px 10px rgba(15, 23, 42, 0.07);
            padding: 7px;
            z-index: 1500;
            max-height: 240px;
            overflow-y: auto;
            opacity: 0;
            transform: translateY(-8px) scale(0.98);
            transform-origin: top center;
            pointer-events: none;
            transition:
                opacity 0.22s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: opacity, transform;
        }
        .dropdown.open .dropdown-menu {
            opacity: 1;
            transform: translateY(0) scale(1);
            pointer-events: auto;
        }
        .dropdown-menu.portal-open {
            position: fixed;
            z-index: 2100;
            opacity: 1;
            transform: none;
            pointer-events: auto;
            transition: none;
        }
        .dropdown-item {
            padding: 9px 10px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            transition: background 0.15s ease, color 0.15s ease;
            white-space: nowrap;
        }
        .dropdown-item:hover {
            background: #f1f7ff;
            color: #1e40af;
        }
        .dropdown-item.selected {
            background: #e8f2ff;
            color: #1d4ed8;
            font-weight: 700;
        }
        .dropdown-item.selected::after {
            content: '✓';
            font-size: 12px;
            color: #2e86de;
            font-weight: 900;
        }
        .dropdown-menu::-webkit-scrollbar { width: 6px; }
        .dropdown-menu::-webkit-scrollbar-track { background: transparent; }
        .dropdown-menu::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        .dropdown-menu::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .dropdown-search-wrap {
            position: sticky;
            top: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            margin: -1px -1px 5px;
            padding: 1px 1px 6px;
            background: #fff;
        }
        .dropdown-search-wrap svg {
            position: absolute;
            left: 12px;
            width: 15px;
            height: 15px;
            color: #94a3b8;
            pointer-events: none;
        }
        .dropdown-search {
            width: 100%;
            padding: 9px 10px 9px 35px;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #f8fafc;
            color: #1e293b;
            font: inherit;
            font-size: 12px;
            outline: 0;
            user-select: text;
            transition: border-color 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
        }
        .dropdown-search::placeholder { color: #94a3b8; }
        .dropdown-search:focus {
            border-color: #60a5fa;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.16);
        }
        .dropdown-empty {
            padding: 12px 10px;
            color: #64748b;
            font-size: 11px;
            text-align: center;
        }
        .dropdown-empty[hidden] { display: none; }
        .filter-status { min-height: 0; color: #64748b; font-size: 10px; }
        .filter-status:empty { display: none; }
        .filter-card[hidden] { display: none; }

        .date-pair { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .date-pair input[type="date"] {
            width: 100%;
            padding: 6px 9px;
            border: 1px solid #dbe6f0;
            border-radius: 8px;
            font-size: 12px;
            font-family: inherit;
            background: #f9fcff;
            color: #1e293b;
            font-weight: 600;
            outline: none;
            transition: border-color 0.25s, box-shadow 0.25s, background 0.25s;
        }
        .date-pair input[type="date"]:focus {
            border-color: #4aa3ff;
            box-shadow: 0 0 0 3px rgba(74, 163, 255, 0.14);
            background: #ffffff;
        }

        .btn-reset {
            align-self: end;
            padding: 7px 13px;
            border: 1px solid #e6eef5;
            background: #ffffff;
            color: #475569;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            height: 32px;
            white-space: nowrap;
        }
        .btn-reset:hover {
            background: #f1f7ff;
            border-color: #cfe0ee;
            color: #2e86de;
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(46, 134, 222, 0.12);
        }
        .btn-reset:active { transform: translateY(0); }
        .btn-reset svg {
            width: 12px; height: 12px;
            stroke-width: 2.8;
            transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-reset:hover svg { transform: rotate(-180deg); }

        .chip-group { display: flex; gap: 5px; flex-wrap: wrap; align-items: center; }
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 999px;
            border: 1.5px solid #e2ecf4;
            background: #ffffff;
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            cursor: pointer;
            user-select: none;
            transition:
                border-color 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                background 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                color 0.25s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1),
                box-shadow 0.25s;
            white-space: nowrap;
        }
        .chip:hover { border-color: #cbd5e1; background: #f8fbfe; transform: translateY(-1px); }
        .chip:active { transform: translateY(0) scale(0.97); }
        .chip input[type="checkbox"] { display: none; }
        .chip .dot {
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #cbd5e1;
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            flex-shrink: 0;
        }
        .chip.checked {
            color: #1e293b;
            border-color: #94a3b8;
            background: #f8fafc;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.06);
        }
        .chip.status-terdeteksi.checked { border-color: #fbbf24; background: #fffbeb; color: #92400e; }
        .chip.status-terdeteksi.checked .dot { background: #f1c40f; box-shadow: 0 0 0 2.5px rgba(241,196,15,0.18); transform: scale(1.1); }
        .chip.status-indikasi.checked   { border-color: #fb923c; background: #fff7ed; color: #9a3412; }
        .chip.status-indikasi.checked .dot { background: #e67e22; box-shadow: 0 0 0 2.5px rgba(230,126,34,0.18); transform: scale(1.1); }
        .chip.status-potensi.checked    { border-color: #f87171; background: #fef2f2; color: #991b1b; }
        .chip.status-potensi.checked .dot { background: #e74c3c; box-shadow: 0 0 0 2.5px rgba(231,76,60,0.18); transform: scale(1.1); }

        .chip.sat-aqua.checked   { border-color: #3b82f6; background: #eff6ff; color: #1d4ed8; }
        .chip.sat-aqua.checked .dot { background: #3b82f6; }
        .chip.sat-suomi.checked  { border-color: #0ea5e9; background: #f0f9ff; color: #0369a1; }
        .chip.sat-suomi.checked .dot { background: #0ea5e9; }
        .chip.sat-noaa.checked   { border-color: #06b6d4; background: #ecfeff; color: #0e7490; }
        .chip.sat-noaa.checked .dot { background: #06b6d4; }
        .chip.sat-terra.checked  { border-color: #14b8a6; background: #f0fdfa; color: #0f766e; }
        .chip.sat-terra.checked .dot { background: #14b8a6; }

        /* Counter card — compact */
        .counter-card {
            background: rgba(15, 35, 48, 0.78);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 12px;
            padding: 9px 12px;
            color: white;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: wrap;
            gap: 5px 12px;
            min-width: 0;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 16px rgba(15, 35, 48, 0.14);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s;
        }
        .counter-card:hover {
            transform: none;
            box-shadow: 0 5px 16px rgba(15, 35, 48, 0.14);
        }
        .counter-card::before {
            content: ''; position: absolute;
            width: 90px; height: 90px;
            border-radius: 50%;
            background: rgba(255,255,255,0.10);
            top: -40px; right: -25px;
            filter: blur(15px);
        }
        .counter-card::after {
            content: ''; position: absolute;
            width: 60px; height: 60px;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
            bottom: -30px; left: -15px;
            filter: blur(12px);
        }
        .counter-card .counter-head {
            display: flex; justify-content: space-between; align-items: center;
            position: relative; z-index: 1;
        }
        .counter-card .counter-label {
            font-size: 9.5px; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.7px; opacity: 0.82;
        }
        .counter-card .counter-live {
            width: 6px; height: 6px;
            border-radius: 50%; background: #fff;
            animation: pulse-white 1.6s ease-in-out infinite;
        }
        @keyframes pulse-white {
            0%, 100% { box-shadow: 0 0 0 0 rgba(255,255,255,0.7); }
            50%      { box-shadow: 0 0 0 5px rgba(255,255,255,0); }
        }
        .counter-card .counter-value {
            font-size: 22px; font-weight: 800;
            letter-spacing: -0.8px; line-height: 1;
            position: relative; z-index: 1;
            display: flex; align-items: baseline; gap: 4px;
        }
        .counter-card .counter-value small {
            font-size: 11px; font-weight: 600;
            opacity: 0.85; letter-spacing: 0;
        }
        .counter-card .counter-sync {
            font-size: 10px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 5px;
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.22);
            backdrop-filter: blur(6px);
            padding: 2.5px 8px;
            border-radius: 999px;
            width: fit-content;
            position: relative; z-index: 1;
        }
        .counter-card .counter-sync::before {
            content: ''; width: 5px; height: 5px;
            border-radius: 50%; background: #4ade80;
            box-shadow: 0 0 0 2px rgba(74,222,128,0.3);
        }

        /* ============================================================
           BARIS BAWAH FILTER PANEL (tombol sembunyikan filter)
           ============================================================ */
        .filter-bottom-bar {
            border-top: 1px solid rgba(148, 163, 184, 0.2);
            padding: 8px 0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            background: transparent;
            margin: 0 -12px;
            padding-left: 12px;
            padding-right: 12px;
        }
        .btn-toggle-filter {
            border: 1px solid rgba(255, 255, 255, 0.58);
            background: rgba(255, 255, 255, 0.78);
            color: #263746;
            border-radius: 10px;
            padding: 8px 13px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.14);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
        }
        .btn-toggle-filter:hover {
            background: #f1f7ff;
            border-color: #cbdff0;
            color: #2e86de;
            transform: translateY(-1px);
            box-shadow: 0 3px 8px rgba(46, 134, 222, 0.12);
        }
        .btn-toggle-filter:active { transform: translateY(0); }
        .btn-toggle-filter .ico-filter {
            width: 12px; height: 12px;
            stroke-width: 2.5;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .btn-toggle-filter:hover .ico-filter { transform: rotate(-15deg) scale(1.1); }

        .floating-filter-btn {
            position: absolute;
            top: calc(100% + 12px);
            left: 16px;
            right: auto;
            z-index: 1200;
            border: 1px solid rgba(255, 255, 255, 0.64);
            background: rgba(255, 255, 255, 0.78);
            color: #263746;
            border-radius: 10px;
            padding: 9px 13px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.17);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: inherit;
            white-space: nowrap;
            opacity: 0;
            transform: translateY(-8px);
            pointer-events: none;
            transition:
                opacity 0.28s cubic-bezier(0.4, 0, 0.2, 1),
                transform 0.32s cubic-bezier(0.4, 0, 0.2, 1),
                background 0.2s,
                box-shadow 0.25s;
        }
        .floating-filter-btn.visible {
            opacity: 1;
            transform: translateY(0);
            pointer-events: auto;
        }
        .floating-filter-btn:hover {
            background: #f1f7ff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.16);
        }
        .floating-filter-btn:active { transform: translateY(0); }
        .floating-filter-btn .ico-filter {
            width: 12px; height: 12px;
            stroke-width: 2.5;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .floating-filter-btn:hover .ico-filter { transform: rotate(-15deg) scale(1.1); }
        .hotspot-focus-banner {
            position: absolute;
            top: 138px;
            left: 50%;
            z-index: 1200;
            display: flex;
            align-items: center;
            gap: 12px;
            max-width: min(560px, calc(100% - 32px));
            padding: 9px 12px;
            border: 1px solid rgba(255, 255, 255, 0.7);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.94);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.18);
            color: #263746;
            font-size: 11px;
            font-weight: 700;
            transform: translateX(-50%);
        }
        .hotspot-focus-banner[hidden] { display: none; }
        .hotspot-focus-banner a { color: #0369a1; white-space: nowrap; }
        .coordinate-search-toggle svg { width: 19px; height: 19px; }
        .coordinate-search {
            position: absolute;
            display: flex;
            gap: 6px;
            padding: 6px;
            border: 1px solid rgba(255, 255, 255, 0.72);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.9);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .coordinate-search[hidden] { display: none; }
        .coordinate-search input {
            flex: 1;
            min-width: 0;
            padding: 7px 10px;
            border: 1px solid #dbe6f0;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.9);
            color: #1e293b;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            outline: none;
            transition: border-color 0.18s, box-shadow 0.18s;
        }
        .coordinate-search input:focus {
            border-color: #4aa3ff;
            box-shadow: 0 0 0 3px rgba(74, 163, 255, 0.14);
        }
        .coordinate-search button {
            flex: 0 0 auto;
            min-height: 30px;
            padding: 0 12px;
            border: 0;
            border-radius: 8px;
            background: #0f766e;
            color: #fff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .coordinate-search button:hover { background: #115e59; }
        .coordinate-search .coordinate-search-close {
            display: grid;
            width: 32px;
            height: 30px;
            padding: 0;
            place-items: center;
            border-radius: 7px;
            background: transparent;
            color: #475569;
        }
        .coordinate-search .coordinate-search-close:hover { background: #e2e8f0; color: #1e293b; }
        .coordinate-search .coordinate-search-close svg { width: 17px; height: 17px; }
        .coordinate-search-status {
            position: absolute;
            top: calc(100% + 5px);
            left: 6px;
            max-width: 100%;
            padding: 5px 8px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.94);
            color: #334155;
            font-size: 11px;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.12);
        }
        .coordinate-search-status:empty { display: none; }
        .coordinate-search-status.error { color: #b91c1c; }
        .coordinate-search .sr-only {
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
        .coordinate-search-marker {
            filter: drop-shadow(0 2px 4px rgba(15, 23, 42, 0.45));
        }
        body.map-controls-idle .header,
        body.map-controls-idle #filterPanel {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        body.map-controls-idle .header { transform: translateY(-10px); }
        body.map-controls-idle #filterPanel { transform: translateY(-14px) scaleY(0.96); }
        @media (max-width: 480px) {
            .hotspot-focus-banner {
                top: 92px;
                left: 58px;
                right: 10px;
                max-width: none;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 6px 10px;
                transform: none;
                font-size: 10px;
            }
            .header .nav { gap: 1px; }
            .header .coordinate-search-control { right: 10px; }
            .header .coordinate-search { width: min(440px, calc(100vw - 20px)); }
            .floating-filter-btn { left: 10px; }
            .coordinate-search input { padding: 7px 8px; font-size: 11px; }
            .header .coordinate-search button { padding: 0 9px; font-size: 11px; }
            .header .coordinate-search .coordinate-search-close { width: 28px; padding: 0; }
        }
        @media (max-width: 520px) {
            body.map-controls-idle .header {
                display: none;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transform: translateY(-10px);
            }
            body.map-controls-idle #filterPanel {
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transform: translateY(-14px) scaleY(0.96);
            }
            body.map-controls-idle .floating-filter-btn {
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transform: translateY(-8px);
            }
            .dropdown-menu.portal-open {
                left: 10px !important;
                right: 10px !important;
                top: auto !important;
                width: auto !important;
                max-height: min(42dvh, 360px) !important;
                border: 1px solid #dbe7df;
                border-radius: 16px;
                padding: 8px;
                box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.24);
            }
            .dropdown-menu.portal-open .dropdown-search {
                min-height: 44px;
                font-size: 16px;
            }
            .dropdown-menu.portal-open .dropdown-item {
                min-height: 44px;
                padding: 10px 12px;
                font-size: 13px;
                white-space: normal;
            }
            body.dropdown-open::before {
                content: '';
                position: fixed;
                inset: 0;
                z-index: 2050;
                background: rgba(15, 23, 42, 0.18);
                pointer-events: auto;
            }
        }

        /* ============ MAP WRAPPER ============ */
        .map-wrapper {
            position: relative;
            flex: 1 1 auto;
            min-height: 0;
            overflow: hidden;
            width: 100%;
            height: 100%;
        }
        #map { height: 100%; width: 100%; filter: saturate(1.08) contrast(1.05); }
        @include('components.info-tip-styles')

        /* Leaflet */
        .leaflet-top.leaflet-left { top: 82px; left: auto; right: 14px; }
        .leaflet-top.leaflet-right { top: 82px; right: 14px; }
        .leaflet-bottom.leaflet-left {
            left: 14px;
            bottom: 14px;
            width: calc(100% - 28px);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }
        .leaflet-bottom.leaflet-right {
            right: 16px;
            bottom: 16px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }
        .leaflet-top .leaflet-control,
        .leaflet-bottom.leaflet-left .leaflet-control,
        .leaflet-bottom.leaflet-right .leaflet-control {
            float: none !important;
            clear: none !important;
            margin: 0 !important;
        }
        .leaflet-control-layers,
        .leaflet-control-zoom,
        .leaflet-control-scale {
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.18);
            border: 1px solid rgba(15, 23, 42, 0.08);
            border-radius: 10px;
            overflow: hidden;
        }
        .leaflet-control-scale {
            position: absolute;
            left: 50%;
            bottom: 0;
            margin-left: 0 !important;
            transform: translateX(-50%);
        }
        .leaflet-control-zoom {
            display: flex;
            margin-top: 0 !important;
        }
        .leaflet-control-zoom a {
            width: 36px !important;
            height: 36px !important;
            line-height: 34px !important;
            border: 0 !important;
            background: rgba(255,255,255,.96) !important;
            color: #1f2937 !important;
            font-size: 20px !important;
        }
        .leaflet-control-zoom a:first-child { border-right: 1px solid #e2e8f0 !important; }
        .leaflet-control-scale-line {
            border: 0;
            border-bottom: 2px solid rgba(100, 116, 139, 0.45);
            border-radius: 0 0 5px 5px;
            box-shadow: none;
            background: rgba(255, 255, 255, 0.9);
            color: #334155;
            font-size: 11px;
            font-weight: 400;
            line-height: 1.2;
            padding: 3px 8px 4px;
            text-align: center;
            text-shadow: none;
        }
        .leaflet-control-attribution {
            margin: 0 !important;
            border: 1px solid rgba(255, 255, 255, 0.72);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.88);
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.16);
            color: #334155;
            padding: 5px 10px;
            font-size: 10px;
            line-height: 1.2;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .leaflet-control-attribution a {
            color: #0369a1;
            text-decoration: none;
        }
        .leaflet-control-attribution a:hover { text-decoration: underline; }
        .hotspot-leaflet-popup .leaflet-popup-content-wrapper {
            border-radius: 14px;
            padding: 0;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.24);
        }
        .hotspot-leaflet-popup {
            cursor: grab;
            touch-action: none;
        }
        .hotspot-leaflet-popup:active { cursor: grabbing; }
        .hotspot-leaflet-popup .leaflet-popup-content {
            width: 300px !important;
            max-height: min(64vh, 480px);
            overflow: hidden;
            margin: 0;
        }
        .hotspot-leaflet-popup .leaflet-popup-close-button {
            top: 10px;
            right: 10px;
            color: #64748b;
        }
        .hotspot-popup {
            display: flex;
            flex-direction: column;
            max-height: min(64vh, 480px);
            overflow: hidden;
            color: #1e293b;
            font: 12px/1.45 'Segoe UI', system-ui, sans-serif;
        }
        .hotspot-popup-header {
            flex: 0 0 auto;
            padding: 12px 38px 10px 13px;
            background: linear-gradient(135deg, #eff6ff, #f8fafc);
            border-bottom: 1px solid #e2e8f0;
        }
        .hotspot-popup-title {
            display: flex;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 5px;
            color: #0f172a;
            font-size: 15px;
            font-weight: 800;
        }
        .hotspot-source-badge {
            display: inline-block;
            padding: 2px 7px;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            background: #fff;
            color: #1d4ed8;
            font-size: 10px;
            font-weight: 700;
        }
        .hotspot-popup-meta {
            display: grid;
            gap: 3px;
            color: #64748b;
            font-size: 11px;
            overflow-wrap: anywhere;
        }
        .hotspot-popup-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            touch-action: pan-y;
            padding: 11px 13px 13px;
        }
        .hotspot-popup-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 11px;
        }
        .hotspot-popup-metric {
            min-width: 0;
            padding: 9px 10px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
        }
        .hotspot-popup-label {
            display: block;
            margin-bottom: 2px;
            color: #64748b;
            font-size: 10.5px;
            font-weight: 600;
        }
        .hotspot-popup-value {
            display: block;
            color: #0f172a;
            font-size: 13px;
            font-weight: 750;
            overflow-wrap: anywhere;
        }
        .hotspot-popup-status {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 9px 11px;
            border-radius: 10px;
            font-weight: 750;
        }
        .hotspot-popup-status-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 11px;
        }
        .hotspot-popup-status-dot {
            width: 8px;
            height: 8px;
            flex: 0 0 8px;
            border-radius: 50%;
            background: currentColor;
        }
        .hotspot-popup-status-value {
            font-size: 12px;
            text-align: right;
            text-transform: capitalize;
        }
        .hotspot-popup-status.terdeteksi { background: #fffbeb; color: #92400e; }
        .hotspot-popup-status.indikasi_kebakaran { background: #fff7ed; color: #9a3412; }
        .hotspot-popup-status.potensi_tinggi { background: #fef2f2; color: #991b1b; }
        .hotspot-popup-location {
            display: grid;
            gap: 6px;
            margin-top: 10px;
            color: #475569;
            font-size: 11.5px;
            overflow-wrap: anywhere;
        }
        .hotspot-popup-location-row {
            display: grid;
            grid-template-columns: 66px minmax(0, 1fr);
            gap: 8px;
            align-items: start;
        }
        .hotspot-popup-location-label {
            color: #64748b;
            font-weight: 600;
        }
        .hotspot-popup-location-value {
            color: #1e293b;
            font-weight: 650;
        }
        .hotspot-popup-criteria {
            color: #64748b;
            font-size: 11px;
        }
        .hotspot-popup-criteria-content { margin-top: 8px; }
        .hotspot-popup-disclosure {
            min-width: 0;
            margin-top: 10px;
            border: 1px solid #dbeafe;
            border-radius: 9px;
            background: #f8fbff;
            color: #475569;
            font-size: 11px;
            overflow: hidden;
        }
        .hotspot-popup-disclosure summary {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 8px 9px;
            color: #0369a1;
            cursor: pointer;
            font-weight: 750;
            list-style: none;
        }
        .hotspot-popup-disclosure summary::-webkit-details-marker { display: none; }
        .hotspot-popup-disclosure summary::before {
            content: '';
            width: 0;
            height: 0;
            border-top: 4px solid transparent;
            border-bottom: 4px solid transparent;
            border-left: 5px solid currentColor;
            transition: transform 0.15s ease;
        }
        .hotspot-popup-disclosure[open] summary::before { transform: rotate(90deg); }
        .hotspot-popup-disclosure[open] summary {
            border-bottom: 1px solid #dbeafe;
        }
        .hotspot-popup-details-content {
            padding: 0 9px 9px;
        }
        .hotspot-popup-detail-row {
            display: grid;
            grid-template-columns: minmax(82px, 0.8fr) minmax(0, 1.2fr);
            gap: 8px;
            padding: 6px 0;
            border-bottom: 1px solid #e2e8f0;
            overflow-wrap: anywhere;
        }
        .hotspot-popup-detail-row strong { color: #334155; }
        .hotspot-popup-detail-row small {
            grid-column: 1 / -1;
            color: #64748b;
            font-size: 10px;
            line-height: 1.45;
        }
        .hotspot-popup-public-note {
            margin: 8px 0;
            padding: 8px 9px;
            border-left: 3px solid #e0a334;
            border-radius: 4px;
            background: #fffbeb;
            color: #624b1d;
            font-size: 10px;
            line-height: 1.5;
        }
        .hotspot-popup-public-note strong { display: block; margin-bottom: 2px; }
        .hotspot-popup-criteria-group + .hotspot-popup-criteria-group { margin-top: 9px; }
        .hotspot-popup-criteria-group strong {
            display: block;
            margin-bottom: 3px;
            color: #334155;
            font-size: 10.5px;
        }
        .hotspot-popup-criteria-group ul {
            margin: 0;
            padding-left: 17px;
        }
        .hotspot-popup-criteria-group li { padding: 1px 0; }
        .hotspot-popup-criteria-note {
            margin: 8px 0 0;
            padding: 7px 8px;
            border-radius: 7px;
            background: #f1f5f9;
            color: #475569;
        }
        .hotspot-popup-link {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 10px;
            min-height: 36px;
            padding: 7px 11px;
            border: 1px solid #bae6fd;
            border-radius: 9px;
            background: #f0f9ff;
            color: #0369a1;
            font-weight: 750;
            text-decoration: none;
        }
        .hotspot-popup-link:hover {
            border-color: #7dd3fc;
            background: #e0f2fe;
        }
        @media (max-width: 480px) {
            .hotspot-leaflet-popup .leaflet-popup-content {
                width: min(300px, calc(100vw - 72px)) !important;
                max-height: min(64dvh, 480px);
            }
            .hotspot-popup { max-height: min(64dvh, 480px); }
        }
        .kabupaten-boundary-line {
            filter: drop-shadow(0 0 1px rgba(15, 23, 42, 0.4));
        }

        .legend {
            background: rgba(255,255,255,0.97);
            padding: 10px 12px;
            border-radius: 9px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.16);
            font-size: 11.5px;
            line-height: 1.7;
            border: 1px solid rgba(0,0,0,0.06);
        }
        .legend b { display: block; margin-bottom: 3px; font-size: 11px; color: #2c3e50; letter-spacing: 0.3px; }
        .legend .status-legend-icon {
            display: inline-block;
            width: 13px;
            height: 17px;
            margin-right: 5px;
            vertical-align: middle;
            filter: drop-shadow(0 1px 1px rgba(0,0,0,0.35));
        }
        .legend .boundary-legend-line {
            display: inline-block;
            width: 13px;
            margin: 0 7px 3px 0;
            border-top: 2px solid #64748b;
            vertical-align: middle;
        }

        .loading {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255,255,255,0.97);
            display: none;
            align-items: center;
            gap: 9px;
            padding: 11px 16px;
            border: 1px solid rgba(249, 115, 22, 0.2);
            border-radius: 12px;
            font-size: 13px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.18);
            z-index: 2000;
            color: #213a4a;
            font-weight: 600;
        }
        .loading.active { display: flex; }
        .loading-fire {
            width: 24px;
            height: 29px;
            flex: 0 0 auto;
            overflow: visible;
            transform-origin: 50% 90%;
            animation: loading-fire-flicker 850ms ease-in-out infinite alternate;
            filter: drop-shadow(0 2px 3px rgba(234, 88, 12, 0.28));
        }
        .loading-fire-glow {
            animation: loading-fire-glow 850ms ease-in-out infinite alternate;
        }
        @keyframes loading-fire-flicker {
            from { transform: scale(0.94) rotate(-3deg); }
            to { transform: scale(1.04) rotate(3deg); }
        }
        @keyframes loading-fire-glow {
            from { opacity: 0.45; }
            to { opacity: 0.9; }
        }
        @media (prefers-reduced-motion: reduce) {
            .loading-fire,
            .loading-fire-glow { animation: none; }
        }

        /* Keep map overlays readable while allowing the map to show through. */
        .filter-panel {
            background: rgba(244, 249, 253, 0.76);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .filter-card,
        .dropdown-toggle,
        .dropdown-menu {
            background-color: rgba(255, 255, 255, 0.76);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .chip {
            background-color: rgba(255, 255, 255, 0.68);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }
        .chip.status-terdeteksi.checked { background-color: rgba(255, 251, 235, 0.82); }
        .chip.status-indikasi.checked { background-color: rgba(255, 247, 237, 0.82); }
        .chip.status-potensi.checked { background-color: rgba(254, 242, 242, 0.82); }
        .chip.sat-aqua.checked { background-color: rgba(239, 246, 255, 0.82); }
        .chip.sat-suomi.checked { background-color: rgba(240, 249, 255, 0.82); }
        .chip.sat-noaa.checked { background-color: rgba(236, 254, 255, 0.82); }
        .chip.sat-terra.checked { background-color: rgba(240, 253, 250, 0.82); }
        .counter-card {
            background: rgba(15, 35, 48, 0.8);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .filter-bottom-bar { background: rgba(248, 251, 255, 0.76); }
        .btn-toggle-filter,
        .floating-filter-btn {
            background-color: rgba(255, 255, 255, 0.76);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .leaflet-control-layers,
        .leaflet-control-zoom,
        .leaflet-control-scale,
        .leaflet-bar a,
        .leaflet-control-layers-toggle {
            background-color: rgba(255, 255, 255, 0.74);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .leaflet-control-layers-list {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .leaflet-control-layers-expanded {
            color: #263746;
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.2);
        }
        .leaflet-control-attribution,
        .legend,
        .loading {
            background-color: rgba(255, 255, 255, 0.74);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .filter-panel {
            width: min(360px, calc(100% - 32px));
            padding: 10px 10px 0;
            max-height: calc(100% - var(--map-header-height, 82px) - 22px);
            overflow-x: hidden;
            overflow-y: auto;
            background: rgba(247, 250, 248, 0.94);
            border-color: rgba(255, 255, 255, 0.9);
            box-shadow: 0 22px 54px rgba(8, 24, 34, 0.3);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }
        .filter-layer-section {
            margin-bottom: 6px;
            padding: 8px;
        }
        .filter-layer-heading { margin-bottom: 5px; }
        .filter-layer-title { font-size: 9px; }
        .filter-layer-control .leaflet-control-layers label {
            min-height: 28px;
            padding: 5px 7px;
            font-size: 10px;
        }
        .filter-grid { gap: 6px; }
        .filter-row-1,
        .filter-row-2 { gap: 6px; }
        .filter-card {
            gap: 4px;
            padding: 8px;
            border: 1px solid rgba(218, 230, 223, 0.95);
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 4px 14px rgba(25, 55, 39, 0.055);
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
        .filter-card:hover {
            border-color: #c5dccd;
            box-shadow: 0 6px 18px rgba(25, 55, 39, 0.09);
        }
        .filter-card:has(.dropdown.open) {
            border-color: #75b58b;
            box-shadow: 0 0 0 3px rgba(43, 125, 73, 0.09), 0 8px 20px rgba(25, 55, 39, 0.1);
        }
        .filter-step {
            border-left: 3px solid #d5e7db;
            padding-left: 8px;
        }
        .filter-step:has(.dropdown[data-value]:not([data-value=""])) {
            border-left-color: #2e8b57;
        }
        .filter-card .card-label {
            gap: 6px;
            color: #53675c;
            font-size: 8.5px;
            letter-spacing: 0.6px;
        }
        .filter-card .card-label .ico {
            width: 18px;
            height: 18px;
            border-radius: 7px;
        }
        .filter-card .card-label .ico svg { width: 11px; height: 11px; }
        .filter-step .card-label::after {
            display: inline-flex;
            width: 18px;
            height: 18px;
            align-items: center;
            justify-content: center;
            margin-left: auto;
            border: 1px solid #e0ebe3;
            border-radius: 7px;
            background: #f5f9f6;
            color: #62806d;
            content: attr(data-step);
            font-size: 8px;
            font-weight: 800;
            letter-spacing: 0;
        }
        .dropdown-toggle {
            min-height: 36px;
            padding: 6px 30px 6px 8px;
            border-color: #d7e3db;
            border-radius: 10px;
            background: #fff;
            color: #263d31;
            font-size: 11px;
            font-weight: 650;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.025);
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
        .dropdown-toggle > span:first-child {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dropdown-toggle:hover {
            border-color: #b6d2bf;
            background: #fbfdfb;
        }
        .dropdown[data-value]:not([data-value=""]) .dropdown-toggle {
            border-color: #9dc9aa;
            background: #f3faf5;
            color: #175c38;
        }
        .dropdown.open .dropdown-toggle {
            border-color: #479266;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(71, 146, 102, 0.14);
        }
        .dropdown-menu {
            border-color: #dce8df;
            border-radius: 13px;
            background: #fff;
            padding: 8px;
            box-shadow: 0 18px 42px rgba(20, 42, 29, 0.2), 0 4px 12px rgba(20, 42, 29, 0.08);
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
        }
        .dropdown-item {
            min-height: 32px;
            padding: 7px 9px;
            border-radius: 9px;
            color: #34493c;
            font-size: 11px;
        }
        .dropdown-menu-kph .dropdown-item {
            min-width: 0;
            gap: 6px;
            padding: 6px 8px;
            font-size: 9px;
        }
        .dropdown-menu-kph .dropdown-item > span:first-child {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .dropdown-menu-kph .dropdown-item > span:last-child {
            flex: 0 0 auto;
            font-size: 8.5px;
            white-space: nowrap;
        }
        .dropdown-item:hover { background: #f1f8f3; color: #175c38; }
        .dropdown-item.selected {
            background: #eaf5ed;
            color: #17613a;
        }
        .dropdown-item.selected::after { color: #27824b; }
        .dropdown-search-wrap {
            margin: -1px -1px 7px;
            padding: 1px 1px 7px;
            background: #fff;
        }
        .dropdown-search {
            min-height: 34px;
            border-color: #dce7df;
            border-radius: 10px;
            background: #f7faf8;
            font-size: 11px;
        }
        .dropdown-search:focus {
            border-color: #6ea783;
            box-shadow: 0 0 0 3px rgba(71, 146, 102, 0.13);
        }
        .filter-status {
            color: #75867b;
            font-size: 9px;
            line-height: 1.4;
        }
        #perhutaniLoadStatus {
            display: block;
            min-height: 12px;
            color: #718277;
            font-size: 9px;
            line-height: 1.4;
        }
        .filter-row-1 > .filter-card-wide { grid-column: auto; }
        .filter-row-1 > #customDateGroup { grid-column: 1 / -1; }
        #dropdownKabupaten .dropdown-toggle > span:first-child { white-space: normal; }
        .filter-card[hidden] { display: none; }
        .filter-bottom-bar {
            margin: 0 -10px;
            padding: 5px 10px;
        }
        .btn-toggle-filter {
            padding: 6px 10px;
            font-size: 10px;
        }
        .chip-group { gap: 3px; }
        .chip {
            gap: 4px;
            padding: 3px 7px;
            font-size: 9px;
        }
        .counter-card {
            gap: 4px 8px;
            padding: 7px 9px;
        }
        .counter-card .counter-label { font-size: 8px; }
        .counter-card .counter-value { font-size: 18px; }
        .counter-card .counter-value small,
        .counter-card .counter-sync { font-size: 8.5px; }
        .counter-card .counter-sync { padding: 2px 6px; }

        /* Responsive */
        @media (max-width: 1100px) {
            .filter-row-1 { grid-template-columns: 1fr 1fr; }
            .filter-row-2 { grid-template-columns: 1fr; }
            .counter-card { min-width: unset; }
            .filter-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .header { padding: 10px 14px; flex-wrap: wrap; }
            .header .brand { flex: 1 1 100%; }
            .header .nav { margin-left: auto; }
            .header .brand h1 { font-size: 14px; }
            .header .nav a, .header .nav button { padding: 6px 10px; font-size: 11.5px; }
            .date-pair { grid-template-columns: 1fr 1fr; }
            .counter-card .counter-value { font-size: 20px; }
        }
        @media (max-width: 520px) {
            .header {
                position: relative;
                inset: auto;
                width: 100%;
                align-items: flex-start;
                gap: 5px;
                padding: 9px 12px 8px;
            }
            .header .brand,
            .header .nav { width: auto; }
            .header .brand { flex: 1; flex-wrap: wrap; align-items: flex-start; gap: 5px 10px; }
            .header .brand .update-info { flex: 1 1 100%; }
            .header .brand-logos { padding: 4px 6px; border-radius: 7px; }
            .header .brand-logo { width: 154px; }
            .header .brand .update-info {
                font-size: 9px;
                line-height: 1.35;
            }
            .header .brand .update-info > div { flex-wrap: wrap; }
            .header .nav {
                position: absolute;
                top: 9px;
                right: 10px;
                gap: 2px;
                padding: 3px;
            }
            .header .nav a, .header .nav button { padding: 5px 8px; font-size: 10px; }
            .filter-panel {
                top: 10px;
                bottom: 12px;
                left: 10px;
                right: 10px;
                width: auto;
                max-height: min(560px, calc(100% - 22px));
                overflow-x: hidden;
                overflow-y: auto;
                border-radius: 16px;
            }
            .map-wrapper { height: auto; }
            .filter-grid { gap: 7px; }
            .filter-row-1 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 7px;
            }
            .filter-row-1 > .filter-card-wide { grid-column: 1 / -1; }
            .filter-row-1 > div:last-child { grid-column: 1 / -1; justify-content: flex-end !important; }
            .filter-row-2 { grid-template-columns: minmax(0, 1fr); gap: 7px; margin-top: 7px; }
            .filter-card { padding: 10px; }
            .filter-step { padding-left: 9px; }
            .dropdown-toggle { min-height: 42px; }
            .counter-card { gap: 4px 10px; padding: 8px 10px; }
            .counter-card .counter-value { font-size: 19px; }
            .counter-card .counter-sync { font-size: 9px; }
            .filter-bottom-bar { margin: 0 -10px; padding: 6px 10px; }
            .floating-filter-btn { left: 10px; }
            .leaflet-top.leaflet-right { top: 92px; right: 10px; }
            .leaflet-bottom.leaflet-left {
                left: 10px;
                bottom: 10px;
                width: calc(100% - 20px);
            }
            .leaflet-bottom.leaflet-right { right: 10px; bottom: 10px; gap: 6px; }
            .leaflet-control-attribution { padding: 4px 8px; font-size: 9px; }
            .legend { max-width: 190px; padding: 8px 10px; font-size: 10.5px; }
        }
        @media (max-width: 360px) {
            .header .brand h1 { padding-right: 112px; font-size: 10px; }
            .header .nav a, .header .nav button { padding: 5px 6px; font-size: 9px; }
            .chip { padding: 4px 7px; font-size: 10px; }
            .floating-filter-btn { padding: 8px 10px; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    @include('components.responsive-ui-styles')
    <style>
        html,
        body {
            width: 100%;
            height: 100%;
        }

        @supports (height: 100dvh) {
            html,
            body {
                height: 100dvh;
            }
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            min-height: 100dvh;
        }

        .map-wrapper {
            flex: 1 1 0;
            min-width: 0;
            min-height: 0;
            height: auto;
        }

        #map,
        .leaflet-container {
            width: 100%;
            max-width: 100%;
            height: 100%;
        }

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
                width: min(102px, 100%);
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
                position: static;
                grid-column: 2;
                grid-row: 1;
                align-self: center;
                justify-content: flex-end;
                gap: 2px;
                width: auto;
                max-width: calc(100vw - 148px);
                flex-wrap: nowrap;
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

            .header .coordinate-search-control {
                top: calc(100% + 10px);
                right: 10px;
            }

            .header .coordinate-search-toggle {
                width: 42px;
                height: 42px;
                flex-basis: 42px;
            }

            .header .coordinate-search {
                width: min(440px, calc(100vw - 20px));
            }

            .header .coordinate-search input {
                min-width: 0;
                font-size: 16px;
            }

            .floating-filter-btn {
                top: calc(100% + 10px);
                left: 10px;
                min-height: 42px;
                padding: 8px 12px;
                font-size: 12px;
            }

            .filter-panel {
                top: 12px;
                right: 12px;
                bottom: auto;
                left: 12px;
                width: auto;
                max-height: min(72dvh, calc(100% - 24px));
                padding: 10px;
                border-radius: 16px;
                overscroll-behavior: contain;
            }

            .filter-layer-control .leaflet-control-layers label {
                min-height: 36px;
                font-size: 11px;
            }

            .filter-card .card-label {
                font-size: 10px;
            }

            .dropdown-toggle {
                min-height: 42px;
                font-size: 12px;
            }

            .chip {
                min-height: 36px;
                padding: 6px 9px;
                font-size: 11px;
            }

            .counter-card {
                gap: 6px 10px;
                padding: 9px 11px;
            }

            .counter-card .counter-label {
                font-size: 10px;
            }

            .counter-card .counter-value {
                font-size: 24px;
            }

            .counter-card .counter-value small,
            .counter-card .counter-sync {
                font-size: 10px;
            }

            .btn-toggle-filter {
                min-height: 42px;
                padding: 8px 12px;
                font-size: 11px;
            }

            .leaflet-top.leaflet-left,
            .leaflet-top.leaflet-right {
                top: 12px;
                right: 12px;
            }

            .leaflet-bottom.leaflet-left {
                left: 12px;
                bottom: max(12px, env(safe-area-inset-bottom));
                width: calc(100% - 24px);
            }

            .leaflet-bottom.leaflet-left .leaflet-control-scale {
                position: static;
                right: auto;
                bottom: auto;
                left: auto;
                order: 0;
                align-self: flex-start;
                transform: none;
            }

            .leaflet-bottom.leaflet-left .leaflet-control-zoom {
                order: 1;
            }

            .leaflet-bottom.leaflet-left .leaflet-control-attribution {
                order: 2;
                align-self: flex-start;
            }

            .leaflet-bottom.leaflet-right {
                right: 12px;
                bottom: max(12px, env(safe-area-inset-bottom));
                gap: 6px;
            }

            .leaflet-control-zoom a {
                width: 44px !important;
                height: 44px !important;
                line-height: 42px !important;
            }

            .legend {
                max-width: min(220px, calc(100vw - 100px));
                padding: 9px 11px;
                font-size: 11px;
                line-height: 1.5;
            }

            .legend b {
                margin-bottom: 4px;
                font-size: 11.5px;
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

            .legend {
                max-width: min(205px, calc(100vw - 92px));
            }
        }

        @media (max-height: 560px) and (max-width: 520px) {
            .header {
                gap: 4px 8px;
                padding-top: 5px;
                padding-bottom: 6px;
            }

            .header .brand .update-info {
                font-size: 9.5px;
                line-height: 1.25;
            }

            .filter-panel {
                max-height: min(78dvh, calc(100% - 24px));
            }
        }

        @media (max-width: 520px) {
            .header .nav {
                position: absolute;
                top: 8px;
                right: 8px;
                display: flex;
                width: auto;
                max-width: calc(100vw - 174px);
                height: 34px;
                padding: 2px;
                gap: 1px;
                flex-wrap: nowrap;
                border-radius: 8px;
            }

            .header .nav a,
            .header .nav button,
            .header .nav .perhutani-upload-trigger,
            .header .nav .settings-nav-link {
                min-height: 26px;
                height: 26px;
                padding: 3px 4px;
                border-radius: 5px;
                font-size: 8.5px;
                line-height: 1;
                white-space: nowrap;
            }

            .header .nav .settings-nav-link span {
                display: none;
            }

            .header .nav .settings-nav-link svg {
                width: 10px;
                height: 10px;
            }

            .header {
                position: relative !important;
                width: 100% !important;
                min-height: 92px;
                padding: 7px 10px 8px !important;
            }

            body.map-controls-idle .map-wrapper {
                flex: 1 1 100dvh;
                height: 100dvh;
            }

            .header .brand {
                display: grid !important;
                grid-template-columns: auto minmax(0, 1fr);
                width: 100% !important;
                align-items: center !important;
            }

            .header .brand-logos {
                grid-column: 1;
                grid-row: 1;
                padding: 3px 5px;
            }

            .header .brand-logo {
                width: 112px;
            }

            .header .brand .update-info {
                grid-column: 1 / -1;
                grid-row: 2;
                width: 100%;
                gap: 1px;
                font-size: 8.5px;
                line-height: 1.05;
                white-space: nowrap;
            }

            .header .brand .update-info > div,
            .header .brand .update-info strong,
            .header .brand .update-info span {
                flex-wrap: nowrap !important;
                white-space: nowrap !important;
            }

            .header .brand .update-info strong {
                font-size: 7px !important;
            }

            .header .brand .update-info .dot-live {
                width: 4px;
                height: 4px;
                flex-basis: 4px;
                box-shadow: 0 0 0 2px rgba(34,197,94,0.18);
            }

            .floating-filter-btn {
                top: calc(100% + 10px) !important;
                left: 10px !important;
            }

            .header .coordinate-search-control {
                top: calc(100% + 10px) !important;
                right: 10px !important;
            }

        }
    </style>
    @include('components.header-time-visibility')
    @include('components.monitoring-data-sync')
</head>
<body>

@php
    $satelliteLabelMap = [
        'AQUA' => 'Aqua', 'TERRA' => 'Terra', 'N' => 'Suomi NPP', 'NPP' => 'Suomi NPP',
        'SNPP' => 'Suomi NPP', 'N20' => 'NOAA-20', 'NOAA20' => 'NOAA-20', 'NOAA-20' => 'NOAA-20',
        'N21' => 'NOAA-21', 'NOAA21' => 'NOAA-21', 'NOAA-21' => 'NOAA-21',
        'MODIS_NRT' => 'MODIS', 'VIIRS_SNPP_NRT' => 'VIIRS Suomi NPP', 'VIIRS_NOAA20_NRT' => 'VIIRS NOAA-20', 'VIIRS_NOAA21_NRT' => 'VIIRS NOAA-21',
        'HIMAWARI-9' => 'Himawari-9',
    ];
    $satelliteChipClass = [
        'AQUA' => 'sat-aqua', 'TERRA' => 'sat-terra',
        'N' => 'sat-suomi', 'NPP' => 'sat-suomi', 'SNPP' => 'sat-suomi',
        'N20' => 'sat-noaa', 'NOAA20' => 'sat-noaa', 'NOAA-20' => 'sat-noaa',
        'N21' => 'sat-noaa', 'NOAA21' => 'sat-noaa', 'NOAA-21' => 'sat-noaa',
    ];
@endphp

<!-- HEADER -->
<div class="header">
    <div class="brand">
        <div class="brand-logos" aria-label="PAKAWAN bersama Perhutani">
            <img class="brand-logo" src="{{ asset('images/pakawan-perhutani-logo.png') }}" alt="PAKAWAN dan Perhutani, Pemantauan Kebakaran Wilayah Perhutani">
        </div>
        <div class="update-info">
            <div>
                <span class="dot-live"></span>
                Data satelit diperbarui (<x-info-tip text="WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal yang digunakan sebagai acuan waktu.">WIB / UTC</x-info-tip>):
                <strong id="headerFetchTimeWib">- WIB</strong>
                <span> | </span>
                <strong id="headerFetchTimeUtc">- UTC</strong>
            </div>
            <div>
                <span class="dot-live" style="background:#fbbf24; box-shadow:0 0 0 3px rgba(251,191,36,0.25);"></span>
                Deteksi hotspot terbaru (<x-info-tip text="WIB adalah Waktu Indonesia Barat (UTC+7). UTC adalah standar waktu universal. Waktu deteksi merupakan waktu pengamatan yang dilaporkan sumber data.">WIB / UTC</x-info-tip>):
                <strong id="headerSavedTimeWib">- WIB</strong>
                <span> | </span>
                <strong id="headerSavedTimeUtc">- UTC</strong>
            </div>
        </div>
    </div>
    <div class="nav">
        <a href="{{ rtrim(request()->getBaseUrl(), '/') }}/" class="active">Peta</a>
        <a href="{{ rtrim(request()->getBaseUrl(), '/') }}/dashboard">Dashboard</a>
        @include('components.settings-nav-link')
        <form method="POST" action="{{ rtrim(request()->getBaseUrl(), '/') }}/logout">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    </div>
    <div class="coordinate-search-control">
        <button class="coordinate-search-toggle" id="coordinateSearchToggle" type="button" aria-label="Buka pencarian" aria-expanded="false" aria-controls="coordinateSearchForm" title="Cari koordinat atau kawasan Perhutani">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/><path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
        </button>
        <form class="coordinate-search" id="coordinateSearchForm" role="search" hidden>
            <label class="sr-only" for="coordinateSearchInput">Cari koordinat atau kawasan Perhutani</label>
            <input id="coordinateSearchInput" type="search" placeholder="Koordinat, KPH, BKPH, RPH, atau kode petak" aria-describedby="coordinateSearchStatus" autocomplete="off">
            <button type="submit">Cari</button>
            <button class="coordinate-search-close" id="coordinateSearchClose" type="button" aria-label="Tutup pencarian" title="Tutup pencarian">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
            <span class="coordinate-search-status" id="coordinateSearchStatus" role="status" aria-live="polite"></span>
        </form>
    </div>
    <button class="floating-filter-btn visible" id="btnShowFilter" type="button">
        <svg class="ico-filter" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>
        </svg>
        Tampilkan Filter
    </button>
</div>

<!-- MAP WRAPPER -->
<div class="map-wrapper">

    <!-- FILTER PANEL -->
    <div class="filter-panel collapsed" id="filterPanel">
        <div class="filter-layer-section">
            <div class="filter-layer-heading">
                <span class="filter-layer-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/>
                        <path d="M9 3v15m6-12v15"/>
                    </svg>
                </span>
                <span class="filter-layer-title">Peta &amp; kawasan</span>
            </div>
            <div class="filter-layer-control" id="filterLayerControl" aria-label="Pilih layer peta"></div>
        </div>
        <div class="filter-grid">
            <div>
                <!-- ROW 1 -->
                <div class="filter-row-1">
                    <div class="filter-card filter-card-wide filter-step" id="provinceFilterCard">
                        <div class="card-label" data-step="01">
                            <span class="ico ico-emerald">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M3 6h18M3 12h18M3 18h18"/>
                                    <circle cx="7" cy="6" r="1"/><circle cx="17" cy="12" r="1"/><circle cx="9" cy="18" r="1"/>
                                </svg>
                            </span>
                            Provinsi
                        </div>
                        <div class="dropdown" id="dropdownProvinsi" data-value="">
                            <button type="button" class="dropdown-toggle" id="toggleProvinsi">
                                <span id="labelProvinsi">Semua Provinsi</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-search-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                                    </svg>
                                    <input class="dropdown-search" type="search" placeholder="Cari provinsi..." aria-label="Cari provinsi" autocomplete="off">
                                </div>
                                <div class="dropdown-item selected" data-value="">Semua Provinsi</div>
                                @foreach($provinceOptions as $provinceKey => $provinceName)
                                    <div class="dropdown-item" data-value="{{ $provinceKey }}">{{ $provinceName }}</div>
                                @endforeach
                                <div class="dropdown-empty" hidden>Tidak ada provinsi yang cocok.</div>
                            </div>
                        </div>
                        <small class="filter-status">Filter ini memengaruhi hotspot dan kawasan Perhutani.</small>
                    </div>

                    <div class="filter-card filter-card-wide filter-step">
                        <div class="card-label" data-step="02">
                            <span class="ico ico-emerald">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M3 20h18M5 20V8l7-4 7 4v12M9 20v-6h6v6"/>
                                </svg>
                            </span>
                            Kawasan KPH
                        </div>
                        <div class="dropdown" id="dropdownKph" data-value="">
                            <button type="button" class="dropdown-toggle" id="toggleKph">
                                <span id="labelKph">Semua KPH</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-search-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                                    </svg>
                                    <input class="dropdown-search" type="search" placeholder="Cari nama KPH..." aria-label="Cari KPH" autocomplete="off">
                                </div>
                                <div class="dropdown-item selected" data-value="">Semua KPH</div>
                                @foreach($kphs as $kph)
                                    <div class="dropdown-item" data-value="{{ $kph }}" data-provinsi="{{ implode(',', $kphProvinceMap[$kph] ?? []) }}">
                                        <span>{{ $kph }}</span>
                                        <span>{{ number_format((int) ($kphParcelCounts[$kph] ?? 0), 0, ',', '.') }} petak</span>
                                    </div>
                                @endforeach
                                <div class="dropdown-empty" hidden>Tidak ada KPH yang cocok.</div>
                            </div>
                        </div>
                        <small id="perhutaniLoadStatus" role="status">Memuat kawasan Perhutani...</small>
                    </div>

                    <div class="filter-card filter-card-wide filter-step" id="bkphFilterCard" hidden>
                        <div class="card-label" data-step="03">
                            <span class="ico ico-emerald">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M4 5h16M4 12h16M4 19h16"/>
                                    <circle cx="8" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="10" cy="19" r="1"/>
                                </svg>
                            </span>
                            BKPH
                        </div>
                        <div class="dropdown" id="dropdownBkph" data-value="">
                            <button type="button" class="dropdown-toggle" id="toggleBkph">
                                <span id="labelBkph">Semua BKPH</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-search-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                                    </svg>
                                    <input class="dropdown-search" type="search" placeholder="Cari nama BKPH..." aria-label="Cari BKPH" autocomplete="off">
                                </div>
                                <div class="dropdown-item selected" data-value="">Semua BKPH</div>
                                <div class="dropdown-empty" hidden>Tidak ada BKPH yang cocok.</div>
                            </div>
                        </div>
                        <small class="filter-status" id="bkphFilterStatus" role="status" aria-live="polite"></small>
                    </div>

                    <div class="filter-card filter-card-wide filter-step" id="petakFilterCard" hidden>
                        <div class="card-label" data-step="04">
                            <span class="ico ico-emerald">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M4 4h16v16H4zM9 4v16m6-16v16M4 9h5m6 0h5M4 15h5m6 0h5"/>
                                </svg>
                            </span>
                            Petak
                        </div>
                        <div class="dropdown" id="dropdownPetak" data-value="">
                            <button type="button" class="dropdown-toggle" id="togglePetak">
                                <span id="labelPetak">Semua Petak</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-search-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                                    </svg>
                                    <input class="dropdown-search" type="search" placeholder="Cari nomor/nama petak..." aria-label="Cari petak" autocomplete="off">
                                </div>
                                <div class="dropdown-item selected" data-value="">Semua Petak</div>
                                <div class="dropdown-empty" hidden>Tidak ada petak yang cocok.</div>
                            </div>
                        </div>
                        <small class="filter-status" id="petakFilterStatus" role="status" aria-live="polite"></small>
                    </div>

                    <div class="filter-card">
                        <div class="card-label">
                            <span class="ico ico-blue">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <rect x="3" y="5" width="18" height="16" rx="2"/>
                                    <path d="M3 10h18M8 3v4M16 3v4"/>
                                </svg>
                            </span>
                            Periode
                        </div>
                        <div class="dropdown" id="dropdownPeriode" data-value="24">
                            <button type="button" class="dropdown-toggle" id="togglePeriode">
                                <span id="labelPeriode">24 Jam Terakhir</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-item" data-value="12">12 Jam Terakhir</div>
                                <div class="dropdown-item selected" data-value="24">24 Jam Terakhir</div>
                                <div class="dropdown-item" data-value="48">48 Jam Terakhir</div>
                                <div class="dropdown-item" data-value="custom">Pilih Tanggal Manual</div>
                            </div>
                        </div>
                    </div>

                    <div class="filter-card filter-card-wide">
                        <div class="card-label">
                            <span class="ico ico-emerald">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M9 20l-6-3V4l6 3 6-3 6 3v13l-6-3-6 3z"/>
                                    <path d="M9 7v13M15 4v13"/>
                                </svg>
                            </span>
                            Kabupaten
                        </div>
                        <div class="dropdown" id="dropdownKabupaten" data-value="">
                            <button type="button" class="dropdown-toggle" id="toggleKabupaten">
                                <span id="labelKabupaten">Semua Kabupaten/Kota</span>
                            </button>
                            <div class="dropdown-menu">
                                <div class="dropdown-search-wrap">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                                    </svg>
                                    <input class="dropdown-search" type="search" placeholder="Cari nama kabupaten/kota..." aria-label="Cari kabupaten atau kota" autocomplete="off">
                                </div>
                                <div class="dropdown-item selected" data-value="">Semua Kabupaten/Kota</div>
                                @foreach($kabupatens as $kab)
                                    <div class="dropdown-item" data-value="{{ $kab }}" data-provinsi="{{ $kabupatenProvinceMap[mb_strtolower($kab)] ?? '' }}">{{ $kab }}</div>
                                @endforeach
                                <div class="dropdown-empty" hidden>Tidak ada kabupaten/kota yang cocok.</div>
                            </div>
                        </div>
                    </div>

                    <div class="filter-card filter-card-wide" id="customDateGroup" style="display:none;">
                        <div class="card-label">
                            <span class="ico ico-amber">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 2"/>
                                </svg>
                            </span>
                            Rentang
                        </div>
                        <div class="date-pair">
                            <input type="date" id="filterTanggalDari">
                            <input type="date" id="filterTanggalSampai">
                        </div>
                    </div>

                    <div style="display:flex; align-items:flex-end;">
                        <button class="btn-reset" id="btnReset" type="button">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path d="M4 4v6h6M20 20v-6h-6"/>
                                <path d="M20 10a8 8 0 0 0-14.93-4M4 14a8 8 0 0 0 14.93 4"/>
                            </svg>
                            Reset
                        </button>
                    </div>
                </div>

                <!-- ROW 2 -->
                <div class="filter-row-2">
                    <div class="filter-card">
                        <div class="card-label">
                            <span class="ico ico-rose">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 8v4M12 16h.01"/>
                                </svg>
                            </span>
                            Status
                        </div>
                        <div class="chip-group">
                            <label class="chip status-terdeteksi checked">
                                <input type="checkbox" class="filterStatus" value="terdeteksi" checked>
                                <span class="dot"></span> Terdeteksi
                            </label>
                            <label class="chip status-indikasi checked">
                                <input type="checkbox" class="filterStatus" value="indikasi_kebakaran" checked>
                                <span class="dot"></span> Indikasi
                            </label>
                            <label class="chip status-potensi checked">
                                <input type="checkbox" class="filterStatus" value="potensi_tinggi" checked>
                                <span class="dot"></span> Potensi Tinggi
                            </label>
                        </div>
                    </div>

                    <div class="filter-card">
                        <div class="card-label">
                            <span class="ico ico-indigo">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M5.6 18.4l2.1-2.1M16.3 7.7l2.1-2.1"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </span>
                            <x-info-tip text="FIRMS NASA menyajikan deteksi MODIS (Moderate Resolution Imaging Spectroradiometer) dan VIIRS (Visible Infrared Imaging Radiometer Suite), termasuk sensor pada satelit NOAA-20 dan Suomi NPP. Himawari-9 menggunakan sensor AHI (Advanced Himawari Imager); data kebakarannya berasal dari produk L2 WLF JAXA P-Tree. Himawari mengamati wilayah lebih sering, tetapi publikasi datanya dapat tertunda. Deteksi satelit adalah indikasi panas dan tetap perlu diverifikasi di lapangan.">Satelit</x-info-tip>
                        </div>
                        <div class="chip-group">
                            @foreach($satelits as $sat)
                                @php $chipClass = $satelliteChipClass[strtoupper($sat)] ?? 'sat-suomi'; @endphp
                                <label class="chip {{ $chipClass }} checked">
                                    <input type="checkbox" class="filterSatelit" value="{{ $sat }}" checked>
                                    <span class="dot"></span> {{ $satelliteLabelMap[$sat] ?? $sat }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                </div>
            </div>

            <!-- COUNTER -->
            <div class="counter-card">
                <div class="counter-head">
                    <div class="counter-label">Hotspot Ditampilkan</div>
                    <span class="counter-live"></span>
                </div>
                <div class="counter-value">
                    <span id="totalCount">...</span>
                    <small>titik</small>
                </div>
                <div class="counter-sync" id="lastSyncBadge">Sinkron: --</div>
            </div>
        </div>

        <!-- BOTTOM BAR -->
        <div class="filter-bottom-bar">
            <button class="btn-toggle-filter" id="btnHideFilter" type="button">
                <svg class="ico-filter" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>
                </svg>
                Sembunyikan Filter
            </button>
        </div>
    </div>

    <div id="map"></div>
    <div class="loading" id="loading" role="status" aria-live="polite">
        <svg class="loading-fire" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true">
            <defs>
                <radialGradient id="loadingFireGlow">
                    <stop offset="0" stop-color="#fb923c" stop-opacity=".55"/>
                    <stop offset="1" stop-color="#fb923c" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="loadingFireFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#fbbf24"/>
                    <stop offset=".55" stop-color="#f97316"/>
                    <stop offset="1" stop-color="#dc2626"/>
                </linearGradient>
            </defs>
            <circle class="loading-fire-glow" cx="12" cy="19" r="11" fill="url(#loadingFireGlow)"/>
            <path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="url(#loadingFireFill)" stroke="#fff7ed" stroke-width="1"/>
            <path d="M12.3 25a3.4 3.4 0 0 1-3.1-3.4c0-1.5.9-2.7 2.3-4.2.1 1.4 1 2.1 1.9 2.8.8.7 1.3 1.3 1.3 2.3a2.5 2.5 0 0 1-2.4 2.5Z" fill="#fef3c7"/>
        </svg>
        <span id="loadingText">Memuat data...</span>
    </div>
    <div class="hotspot-focus-banner" id="hotspotFocusBanner" hidden>
        <span id="hotspotFocusLabel"></span>
        <a href="{{ route('peta') }}">Tampilkan semua hotspot</a>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const appBasePath = @json(rtrim(request()->getBaseUrl(), '/'));
        const focusedHotspotId = new URLSearchParams(window.location.search).get('hotspot');

        const map = L.map('map', {
            zoomControl: false,
            attributionControl: false,
            preferCanvas: true
        }).setView([-6.9, 107.6], 8);
        const attributionControl = L.control.attribution({ prefix: false, position: 'bottomleft' }).addTo(map);
        attributionControl.addAttribution('&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>');
        let popupMapDrag = null;
        let suppressPopupClickUntil = 0;
        const popupClickCapture = event => {
            if (Date.now() > suppressPopupClickUntil || !event.target.closest('.hotspot-leaflet-popup')) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            suppressPopupClickUntil = 0;
        };
        const popupPointerDown = event => {
            if (!event.target.closest('.hotspot-leaflet-popup') || event.button > 0) return;
            popupMapDrag = {
                pointerId: event.pointerId,
                lastX: event.clientX,
                lastY: event.clientY,
                startX: event.clientX,
                startY: event.clientY,
                moved: false,
            };
        };
        const popupPointerMove = event => {
            if (!popupMapDrag || popupMapDrag.pointerId !== event.pointerId) return;

            const deltaX = event.clientX - popupMapDrag.lastX;
            const deltaY = event.clientY - popupMapDrag.lastY;
            popupMapDrag.lastX = event.clientX;
            popupMapDrag.lastY = event.clientY;

            if (!popupMapDrag.moved
                && Math.hypot(event.clientX - popupMapDrag.startX, event.clientY - popupMapDrag.startY) < 5) {
                return;
            }

            popupMapDrag.moved = true;
            map.panBy([-deltaX, -deltaY], { animate: false });
            event.preventDefault();
        };
        const popupPointerUp = event => {
            if (popupMapDrag?.pointerId !== event.pointerId) return;
            if (popupMapDrag.moved) suppressPopupClickUntil = Date.now() + 400;
            popupMapDrag = null;
        };
        map.on('popupopen', event => {
            if (!event.popup.getElement()?.classList.contains('hotspot-leaflet-popup')) return;
            const container = map.getContainer();
            const popup = event.popup;
            const popupElement = popup.getElement();
            const popupContent = popupElement.querySelector('.leaflet-popup-content');
            const hotspotContent = popupElement.querySelector('.hotspot-popup');
            const positionPopup = () => {
                if (!popupElement.isConnected) return;

                const headerBottom = document.querySelector('.header')?.getBoundingClientRect().bottom || 0;
                const availableHeight = Math.max(180, window.innerHeight - headerBottom - 32);
                const popupHeight = Math.min(window.innerHeight * 0.64, availableHeight, 480);
                popupContent.style.maxHeight = `${popupHeight}px`;
                hotspotContent.style.maxHeight = `${popupHeight}px`;
            };
            positionPopup();
            window.addEventListener('resize', positionPopup);
            container.addEventListener('click', popupClickCapture, true);
            container.addEventListener('pointerdown', popupPointerDown, true);
            document.addEventListener('pointermove', popupPointerMove, true);
            document.addEventListener('pointerup', popupPointerUp, true);
            document.addEventListener('pointercancel', popupPointerUp, true);
            event.popup.once('remove', () => {
                window.removeEventListener('resize', positionPopup);
                container.removeEventListener('click', popupClickCapture, true);
                container.removeEventListener('pointerdown', popupPointerDown, true);
                document.removeEventListener('pointermove', popupPointerMove, true);
                document.removeEventListener('pointerup', popupPointerUp, true);
                document.removeEventListener('pointercancel', popupPointerUp, true);
                popupMapDrag = null;
            });
        });
        let coordinateSearchMarker = null;
        let perhutaniSearchLayer = null;
        let perhutaniSearchRequest = 0;
        const searchToggle = document.getElementById('coordinateSearchToggle');
        const searchForm = document.getElementById('coordinateSearchForm');
        const searchInput = document.getElementById('coordinateSearchInput');
        const searchStatus = document.getElementById('coordinateSearchStatus');

        function setSearchOpen(isOpen) {
            searchForm.hidden = !isOpen;
            searchToggle.hidden = isOpen;
            searchToggle.setAttribute('aria-expanded', String(isOpen));

            if (isOpen) {
                searchInput.focus();
                return;
            }

            searchStatus.textContent = '';
            searchStatus.classList.remove('error');
            searchInput.removeAttribute('aria-invalid');
            searchInput.value = '';
            searchToggle.focus();
        }

        searchToggle.addEventListener('click', () => setSearchOpen(true));
        document.getElementById('coordinateSearchClose').addEventListener('click', () => setSearchOpen(false));
        searchInput.addEventListener('keydown', event => {
            if (event.key === 'Escape') setSearchOpen(false);
        });

        function parseCoordinateSearch(value) {
            const input = value.trim();
            const decimalMatch = input.match(/^\s*([+-]?\d+(?:\.\d+)?)\s*[,;\s]\s*([+-]?\d+(?:\.\d+)?)\s*$/);
            let latitude;
            let longitude;

            if (decimalMatch) {
                latitude = Number(decimalMatch[1]);
                longitude = Number(decimalMatch[2]);
            } else {
                const dmsPattern = /(\d{1,3}(?:[.,]\d+)?)\s*[°º]\s*(\d{1,2}(?:[.,]\d+)?)\s*['′]\s*(\d{1,2}(?:[.,]\d+)?)\s*["″]?\s*([NSEW])/gi;
                const coordinates = Array.from(input.matchAll(dmsPattern), match => {
                    const degrees = Number(match[1].replace(',', '.'));
                    const minutes = Number(match[2].replace(',', '.'));
                    const seconds = Number(match[3].replace(',', '.'));
                    const hemisphere = match[4].toUpperCase();

                    if (minutes >= 60 || seconds >= 60) return null;

                    return {
                        hemisphere,
                        value: (degrees + minutes / 60 + seconds / 3600) * ('SW'.includes(hemisphere) ? -1 : 1),
                    };
                });
                const latitudeCoordinate = coordinates.find(coordinate => coordinate && 'NS'.includes(coordinate.hemisphere));
                const longitudeCoordinate = coordinates.find(coordinate => coordinate && 'EW'.includes(coordinate.hemisphere));

                if (!latitudeCoordinate || !longitudeCoordinate || coordinates.length !== 2) return null;
                latitude = latitudeCoordinate.value;
                longitude = longitudeCoordinate.value;
            }

            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
                return null;
            }

            return [latitude, longitude];
        }

        searchForm.addEventListener('submit', async event => {
            event.preventDefault();

            const input = document.getElementById('coordinateSearchInput');
            const status = document.getElementById('coordinateSearchStatus');
            const coordinates = parseCoordinateSearch(input.value);
            status.classList.remove('error');

            if (!input.value.trim()) {
                status.textContent = 'Masukkan koordinat atau nama/kode KPH, BKPH, RPH, maupun petak.';
                status.classList.add('error');
                input.setAttribute('aria-invalid', 'true');
                return;
            }

            input.removeAttribute('aria-invalid');
            if (!coordinates) {
                await searchPerhutaniAreas(input.value.trim(), status);
                return;
            }

            const [latitude, longitude] = coordinates;
            const coordinateLabel = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;

            if (perhutaniSearchLayer) map.removeLayer(perhutaniSearchLayer);
            perhutaniSearchLayer = null;
            if (coordinateSearchMarker) map.removeLayer(coordinateSearchMarker);
            coordinateSearchMarker = L.circleMarker(coordinates, {
                radius: 10,
                color: '#ffffff',
                weight: 3,
                fillColor: '#e11d48',
                fillOpacity: 1,
                className: 'coordinate-search-marker',
            }).addTo(map);
            coordinateSearchMarker.bindPopup(`<strong>Lokasi yang dicari</strong><br>${coordinateLabel}`).openPopup();
            map.setView(coordinates, Math.max(map.getZoom(), 14), { animate: true });
            status.textContent = `Menunjukkan titik ${coordinateLabel}`;
        });

        map.createPane('perhutaniPane');
        map.getPane('perhutaniPane').style.zIndex = '450';
        map.createPane('kabupatenClickPane');
        map.getPane('kabupatenClickPane').style.zIndex = '460';

        const osmBase = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors', maxZoom: 19
        });
        const satelliteBase = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Tiles &copy; Esri', maxZoom: 19
        });
        const satelliteLabels = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19, pane: 'overlayPane', opacity: 0.9
        });
        const terrainBase = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
            attribution: 'Map data: &copy; OpenStreetMap contributors, SRTM', maxZoom: 17
        });

        const baseLayers = { 'Satelit': satelliteBase, 'OpenStreetMap': osmBase, 'Terrain': terrainBase };
        satelliteBase.addTo(map);
        satelliteLabels.addTo(map);

        const perhutaniLayer = L.layerGroup().addTo(map);
        const PerhutaniCanvasRenderer = L.Canvas.extend({
            _updatePoly(layer, closed) {
                L.Canvas.prototype._updatePoly.call(this, layer, closed);

                if (this._map.getZoom() < 10) return;
                const label = layer.feature?.properties?.petak || layer.feature?.properties?.ANAK_PETAK;
                if (!label) return;

                const bounds = layer.getBounds();
                const northWest = this._map.latLngToLayerPoint(bounds.getNorthWest());
                const southEast = this._map.latLngToLayerPoint(bounds.getSouthEast());
                if (Math.abs(southEast.x - northWest.x) < 24 || Math.abs(southEast.y - northWest.y) < 12) return;

                const point = this._map.latLngToLayerPoint(bounds.getCenter());
                if (!this._bounds.contains(point)) return;

                this._ctx.save();
                this._ctx.font = 'bold 10px sans-serif';
                this._ctx.textAlign = 'center';
                this._ctx.textBaseline = 'middle';
                this._ctx.lineJoin = 'round';
                this._ctx.lineWidth = 3;
                this._ctx.strokeStyle = 'rgba(15, 23, 42, 0.9)';
                this._ctx.strokeText(String(label), point.x, point.y);
                this._ctx.fillStyle = '#fff';
                this._ctx.fillText(String(label), point.x, point.y);
                this._ctx.restore();
            }
        });
        const perhutaniRenderer = new PerhutaniCanvasRenderer({
            padding: 0.5,
            pane: 'perhutaniPane'
        }).addTo(map);
        const layersControl = L.control.layers(baseLayers, {}, { position: 'topleft' }).addTo(map);
        layersControl.addOverlay(perhutaniLayer, 'Kawasan Perhutani');
        const layersControlContainer = layersControl.getContainer();
        const filterLayerControl = document.getElementById('filterLayerControl');
        filterLayerControl.appendChild(layersControlContainer);
        layersControl.expand();
        const emptyTopLeftControls = map.getContainer().querySelector('.leaflet-top.leaflet-left');
        if (emptyTopLeftControls && !emptyTopLeftControls.children.length) emptyTopLeftControls.remove();
        map.on('zoomend', () => {
            updatePerhutaniClickPanes();
            updatePerhutaniKphVisibility();
            schedulePerhutaniLayerRefresh();
        });
        map.on('moveend', schedulePerhutaniLayerRefresh);
        function updatePerhutaniClickPanes() {
            const perhutaniAboveDistricts = Boolean(activePerhutaniKph) || map.getZoom() >= 10;
            map.getPane('perhutaniPane').style.zIndex = perhutaniAboveDistricts ? '470' : '450';
            map.getPane('kabupatenClickPane').style.zIndex = '460';
        }

        const monitoredBoundsValues = @json($monitoredRegionBounds);
        const monitoredRegionBounds = L.latLngBounds(
            [monitoredBoundsValues[0], monitoredBoundsValues[1]],
            [monitoredBoundsValues[2], monitoredBoundsValues[3]]
        );
        map.fitBounds(monitoredRegionBounds, { padding: [20, 20] });

        L.control.zoom({ position: 'bottomleft' }).addTo(map);
        L.control.scale({ position: 'bottomleft', metric: true, imperial: false }).addTo(map);

        const statusColor = {
            'terdeteksi': '#f1c40f',
            'indikasi_kebakaran': '#e67e22',
            'potensi_tinggi': '#e74c3c',
        };
        const sourceFrpThresholds = {
            firms: @json((float) config('services.firms.high_frp_threshold_mw', 10)),
            himawari: @json((float) config('services.himawari.high_frp_threshold_mw', 10)),
        };
        function makeIcon(status, isForest = false) {
            const color = statusColor[status] || '#999';
            const forestBorder = isForest ? '#15803d' : '#ffffff';
            return L.divIcon({
                className: '',
                html: `<svg xmlns="http://www.w3.org/2000/svg" width="24" height="30" viewBox="0 0 24 30" aria-hidden="true" style="filter:drop-shadow(0 1px 3px rgba(0,0,0,.65))">
                    <path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="${color}" stroke="${forestBorder}" stroke-width="1.6" stroke-linejoin="round"/>
                </svg>`,
                iconSize: [24, 30], iconAnchor: [12, 28],
            });
        }

        const satelliteLabelMap = {
            AQUA: 'Aqua', TERRA: 'Terra', N: 'Suomi NPP', NPP: 'Suomi NPP',
            SNPP: 'Suomi NPP', N20: 'NOAA-20', NOAA20: 'NOAA-20', 'NOAA-20': 'NOAA-20',
            N21: 'NOAA-21', NOAA21: 'NOAA-21', 'NOAA-21': 'NOAA-21',
            MODIS_NRT: 'MODIS', VIIRS_SNPP_NRT: 'VIIRS Suomi NPP', VIIRS_NOAA20_NRT: 'VIIRS NOAA-20', VIIRS_NOAA21_NRT: 'VIIRS NOAA-21',
            'HIMAWARI-9': 'Himawari-9',
        };
        function formatSatelliteName(v) {
            const names = String(v || '').split('|').map(name => name.trim()).filter(Boolean);
            return names.map(raw => satelliteLabelMap[raw] || satelliteLabelMap[raw.toUpperCase()] || raw).join(', ') || '-';
        }
        function hasSelectedSatellite(hotspotSatellite, selectedSatellites) {
            const names = String(hotspotSatellite || '').split('|').map(name => name.trim());
            return names.some(name => selectedSatellites.includes(name));
        }
        function formatLocationLabel(item) {
            const parts = [item?.desa, item?.kecamatan, item?.kabupaten, item?.provinsi]
                .filter(v => v != null && String(v).trim() !== '' && String(v).trim() !== '-');
            return parts.length ? parts.join(', ') : 'Lokasi tidak tersedia';
        }
        function escapeHtml(value) {
            return String(value).replace(/[&<>"']/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[character]);
        }
        function infoTerm(label, description) {
            const safeDescription = escapeHtml(description);
            return `<span class="info-tip" tabindex="0" role="term" title="${safeDescription}" aria-label="${label}. Keterangan: ${safeDescription}">${label}</span>`;
        }

        const legend = L.control({ position: 'bottomright' });
        legend.onAdd = function () {
            const div = L.DomUtil.create('div', 'legend');
            div.innerHTML = `
                <b>${infoTerm('Status Hotspot', 'Pengelompokan indikasi panas oleh aplikasi berdasarkan confidence dan FRP. Ini bukan konfirmasi kebakaran di lapangan.')}</b>
                <svg class="status-legend-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true"><path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="#f1c40f" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg> ${infoTerm('Terdeteksi', 'Confidence di bawah 60% atau tidak tersedia; perlu verifikasi.') }<br>
                <svg class="status-legend-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true"><path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="#e67e22" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg> ${infoTerm('Indikasi Kebakaran', 'Confidence minimal 60%, tetapi belum memenuhi kedua syarat potensi tinggi.') }<br>
                <svg class="status-legend-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true"><path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="#e74c3c" stroke="#fff" stroke-width="1.6" stroke-linejoin="round"/></svg> ${infoTerm('Potensi Tinggi', 'Confidence minimal 80% dan FRP minimal 10 MW. Ini tetap indikasi satelit, bukan konfirmasi lapangan.') }<br>
                <svg class="status-legend-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 30" aria-hidden="true"><path d="M13.1 1.5c.8 5.1-2.7 7.2-4.5 10.2-1.3-1.2-1.8-2.8-1.7-4.4C3.6 11 2 14.8 2 18.5a10 10 0 0 0 20 0c0-6.4-4.5-12.2-8.9-17Zm-1.1 23a4.5 4.5 0 0 1-4.5-4.5c0-2.1 1.2-3.8 3.1-5.8.2 2 1.4 2.9 2.7 3.9 1.3 1 2.2 1.9 2.2 3.4a3.5 3.5 0 0 1-3.5 3Z" fill="none" stroke="#15803d" stroke-width="2.5" stroke-linejoin="round"/></svg> ${infoTerm('Kawasan Perhutani', 'Garis pinggir hijau menandakan hotspot berada di dalam kawasan Perhutani.') }<br>
                <span class="boundary-legend-line"></span> Batas Kota/Kabupaten
            `;
            return div;
        };
        legend.addTo(map);

        let markerLayer = L.layerGroup().addTo(map);
        let kabupatenBoundaryLayer = null;
        let kabupatenClickLayer = null;
        const kabupatenBounds = new Map();
        let selectedKabupaten = '';
        const hotspotsById = new Map();
        const hotspotDatasetCache = new Map();
        const hotspotDatasetRequests = new Map();
        const hotspotDatasetRequestIds = new Map();
        let hotspotLoadAttempted = false;
        let hotspotLoadRequestId = 0;
        let renderedHotspotsSignature = null;
        let latestDetectedAt = null;
        let suppressPerhutaniMapClick = false;
        let activePerhutaniKph = '';
        let perhutaniLoadedFullSelection = '';
        let perhutaniLoadingFullSelection = '';
        let bkphOptionsRequestId = 0;
        let petakOptionsRequestId = 0;
        let activePerhutaniBkph = '';
        let activePerhutaniPetak = '';
        let activePerhutaniProvinceKphs = null;
        const perhutaniOverviewLayersByKph = new Map();
        const perhutaniDetailLayersByKph = new Map();
        const perhutaniLoadedDetailAreaIds = new Set();
        const perhutaniLoadedDetailTileKeys = new Set();
        let perhutaniOverviewLoaded = false;
        let perhutaniOverviewPromise = null;
        let perhutaniOverviewAbortController = null;
        let perhutaniOverviewRequestId = 0;
        let perhutaniDetailAbortController = null;
        let perhutaniDetailRequestId = 0;
        let perhutaniRefreshTimer = null;
        const perhutaniCacheKey = @json('perhutani-v3-' . $perhutaniCacheVersion);
        let perhutaniCacheDatabasePromise = null;

        window.addEventListener('pagehide', () => {
            window.closeMapWebSockets();
            window.Echo?.disconnect();
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) window.Echo?.connect();
        });

        function openPerhutaniCacheDatabase() {
            if (!('indexedDB' in window)) return Promise.resolve(null);
            if (perhutaniCacheDatabasePromise) return perhutaniCacheDatabasePromise;

            perhutaniCacheDatabasePromise = new Promise((resolve, reject) => {
                const request = indexedDB.open('monitoring-kebakaran-cache', 1);
                request.onupgradeneeded = () => {
                    if (!request.result.objectStoreNames.contains('perhutani')) {
                        request.result.createObjectStore('perhutani');
                    }
                };
                request.onsuccess = () => resolve(request.result);
                request.onerror = () => reject(request.error || new Error('Gagal membuka cache peta.'));
            });
            return perhutaniCacheDatabasePromise;
        }

        async function readPerhutaniCache(kphName) {
            try {
                const database = await openPerhutaniCacheDatabase();
                if (!database) return null;

                return await new Promise((resolve, reject) => {
                    const transaction = database.transaction('perhutani', 'readonly');
                    const request = transaction.objectStore('perhutani').get(
                        `${perhutaniCacheKey}:${encodeURIComponent(kphName)}`
                    );
                    request.onsuccess = () => resolve(request.result || null);
                    request.onerror = () => reject(request.error || new Error('Gagal membaca cache petak KPH.'));
                });
            } catch (error) {
                console.warn('Cache petak KPH tidak dapat dibaca:', error);
                return null;
            }
        }

        async function writePerhutaniCache(kphName, features) {
            try {
                const database = await openPerhutaniCacheDatabase();
                if (!database) return;

                await new Promise((resolve, reject) => {
                    const transaction = database.transaction('perhutani', 'readwrite');
                    transaction.objectStore('perhutani').put(
                        features,
                        `${perhutaniCacheKey}:${encodeURIComponent(kphName)}`
                    );
                    transaction.oncomplete = resolve;
                    transaction.onerror = () => reject(transaction.error || new Error('Gagal menyimpan cache petak KPH.'));
                    transaction.onabort = () => reject(transaction.error || new Error('Penyimpanan cache petak KPH dibatalkan.'));
                });
            } catch (error) {
                console.warn('Cache petak KPH tidak dapat disimpan:', error);
            }
        }

        function setLoadingState(active, text = 'Memuat data...') {
            const el = document.getElementById('loading');
            if (!el) return;

            const textEl = document.getElementById('loadingText');
            if (textEl) textEl.textContent = text;
            el.classList.toggle('active', active);
        }

        function formatTimePair(value) {
            const format = (timeZone, suffix) => {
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
            };

            return {
                wib: format('Asia/Jakarta', 'WIB'),
                utc: format('UTC', 'UTC'),
            };
        }

        function updateFetchTime(value) {
            const times = formatTimePair(value);
            const syncEl = document.getElementById('lastSyncBadge');
            if (syncEl) syncEl.textContent = `Pengambilan data satelit: ${times.wib} | ${times.utc}`;

            const headerFetchTimeWib = document.getElementById('headerFetchTimeWib');
            if (headerFetchTimeWib) headerFetchTimeWib.textContent = times.wib;
            const headerFetchTimeUtc = document.getElementById('headerFetchTimeUtc');
            if (headerFetchTimeUtc) headerFetchTimeUtc.textContent = times.utc;
        }

        function updateSavedTime(value) {
            const times = formatTimePair(value);
            const headerSavedTimeWib = document.getElementById('headerSavedTimeWib');
            if (headerSavedTimeWib) headerSavedTimeWib.textContent = times.wib;
            const headerSavedTimeUtc = document.getElementById('headerSavedTimeUtc');
            if (headerSavedTimeUtc) headerSavedTimeUtc.textContent = times.utc;
        }

        async function refreshHeaderTimes() {
            try {
                const response = await fetch(`${appBasePath}/api/hotspots/snapshot`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error(`Pembaruan waktu gagal (HTTP ${response.status}).`);

                const snapshot = await response.json();
                updateFetchTime(snapshot.fetch_updated_at);
                updateSavedTime(snapshot.updated_at);
            } catch (error) {
                console.error('Gagal memperbarui waktu data hotspot:', error);
            }
        }

        const dropdownPortals = new Map();
        const filterPanel = document.getElementById('filterPanel');
        const mapHeader = document.querySelector('.header');
        const mapWrapper = document.querySelector('.map-wrapper');

        if (mapHeader && mapWrapper) {
            const updateMapHeaderHeight = () => {
                mapWrapper.style.setProperty('--map-header-height', `${mapHeader.offsetHeight}px`);
                map.invalidateSize({ pan: false, debounceMoveend: true });
            };

            updateMapHeaderHeight();
            if ('ResizeObserver' in window) {
                const mapLayoutObserver = new ResizeObserver(updateMapHeaderHeight);
                mapLayoutObserver.observe(mapHeader);
                mapLayoutObserver.observe(mapWrapper);
            } else {
                window.addEventListener('resize', updateMapHeaderHeight);
            }
            window.visualViewport?.addEventListener('resize', updateMapHeaderHeight);
        }

        function closeDropdown(wrap) {
            const portal = dropdownPortals.get(wrap);
            if (portal) {
                portal.placeholder.parentNode?.insertBefore(portal.menu, portal.placeholder);
                portal.placeholder.remove();
                portal.menu.classList.remove('portal-open');
                portal.menu.classList.remove('dropdown-menu-kph');
                portal.menu.removeAttribute('style');
                dropdownPortals.delete(wrap);
            }
            wrap.classList.remove('open');
            if (!document.querySelector('.dropdown.open')) {
                document.body.classList.remove('dropdown-open');
            }
        }

        function closeAllDropdowns(except = null) {
            document.querySelectorAll('.dropdown.open').forEach(wrap => {
                if (wrap !== except) closeDropdown(wrap);
            });
        }

        function positionDropdown(wrap, toggle, menu) {
            const rect = toggle.getBoundingClientRect();
            const gap = 6;
            const edge = 10;
            const viewport = window.visualViewport;
            const viewportHeight = viewport?.height || window.innerHeight;
            const viewportTop = viewport?.offsetTop || 0;
            const viewportBottom = viewportTop + viewportHeight;
            if (window.matchMedia('(max-width: 520px)').matches) {
                const sheetBottom = Math.max(edge, window.innerHeight - viewportBottom + edge);
                menu.style.bottom = `${sheetBottom}px`;
                menu.style.top = 'auto';
                menu.style.left = '10px';
                menu.style.right = '10px';
                menu.style.width = 'auto';
                menu.style.maxHeight = `min(42dvh, ${Math.max(180, viewportHeight * 0.42)}px)`;
                menu.style.overflowY = 'auto';
                return;
            }
            const availableBelow = viewportBottom - rect.bottom - edge - gap;
            const availableAbove = rect.top - edge - gap;
            const opensAbove = availableBelow < 170 && availableAbove > availableBelow;
            const availableHeight = Math.max(80, Math.min(240, opensAbove ? availableAbove : availableBelow));
            const menuWidth = wrap.id === 'dropdownKph'
                ? Math.min(Math.max(rect.width, 240), window.innerWidth - edge * 2)
                : rect.width;
            const left = Math.max(edge, Math.min(rect.left, window.innerWidth - menuWidth - edge));
            menu.style.left = `${left}px`;
            menu.style.width = `${menuWidth}px`;
            menu.style.maxHeight = `${availableHeight}px`;
            menu.style.overflowY = 'auto';
            menu.style.top = opensAbove ? 'auto' : `${rect.bottom + gap}px`;
            menu.style.bottom = opensAbove ? `${viewportBottom - rect.top + gap}px` : 'auto';
        }

        function openDropdown(wrap, toggle, menu) {
            const placeholder = document.createComment('dropdown menu portal');
            menu.parentNode.insertBefore(placeholder, menu);
            document.body.appendChild(menu);
            menu.classList.add('portal-open');
            if (wrap.id === 'dropdownKph') menu.classList.add('dropdown-menu-kph');
            wrap.classList.add('open');
            dropdownPortals.set(wrap, { menu, placeholder });
            if (window.matchMedia('(max-width: 520px)').matches) {
                document.body.classList.add('dropdown-open');
            }
            positionDropdown(wrap, toggle, menu);
        }

        function initDropdown(wrapperId, toggleId, labelId, onChange, multiSelect = false) {
            const wrap = document.getElementById(wrapperId);
            const toggle = document.getElementById(toggleId);
            const label = document.getElementById(labelId);
            if (!wrap || !toggle || !label) return;
            const menu = wrap.querySelector('.dropdown-menu');
            const searchInput = menu?.querySelector('.dropdown-search');

            toggle.addEventListener('click', function (e) {
                e.stopPropagation();
                closeAllDropdowns(wrap);
                if (wrap.classList.contains('open')) closeDropdown(wrap);
                else if (menu) {
                    if (searchInput) {
                        searchInput.value = '';
                        menu.querySelectorAll('.dropdown-item').forEach(item => {
                            item.style.display = item.dataset.scopeHidden === 'true' ? 'none' : '';
                        });
                        const emptyState = menu.querySelector('.dropdown-empty');
                        if (emptyState) emptyState.hidden = true;
                    }
                    openDropdown(wrap, toggle, menu);
                    searchInput?.focus({ preventScroll: true });
                }
            });

            searchInput?.addEventListener('input', function () {
                const search = searchInput.value.trim().toLocaleLowerCase('id');
                let visibleOptions = 0;
                menu.querySelectorAll('.dropdown-item').forEach(item => {
                    const isVisible = item.dataset.scopeHidden !== 'true'
                        && item.textContent.trim().toLocaleLowerCase('id').includes(search);
                    item.style.display = isVisible ? '' : 'none';
                    if (isVisible) visibleOptions++;
                });
                const emptyState = menu.querySelector('.dropdown-empty');
                if (emptyState) emptyState.hidden = visibleOptions > 0;
            });

            menu?.addEventListener('click', function (event) {
                const item = event.target.closest('.dropdown-item');
                if (!item || !menu.contains(item)) return;

                const val = item.dataset.value;
                const previousValue = wrap.dataset.value || '';
                if (multiSelect) {
                    if (val === '') {
                        menu.querySelectorAll('.dropdown-item').forEach(option => {
                            option.classList.toggle('selected', option.dataset.value === '');
                        });
                    } else {
                        item.classList.toggle('selected');
                        menu.querySelector('.dropdown-item[data-value=""]')?.classList.remove('selected');
                    }

                    const selectedValues = Array.from(menu.querySelectorAll('.dropdown-item.selected'))
                        .map(option => option.dataset.value)
                        .filter(Boolean);
                    const selectedNames = selectedValues.map(value => {
                        const selectedOption = Array.from(menu.querySelectorAll('.dropdown-item'))
                            .find(option => option.dataset.value === value);
                        return selectedOption?.querySelector('span')?.textContent.trim()
                            || selectedOption?.textContent.trim()
                            || value;
                    });
                    label.textContent = selectedNames.length === 0
                        ? 'Semua Provinsi'
                        : selectedNames.length === 1
                            ? selectedNames[0]
                            : `${selectedNames.length} provinsi dipilih`;
                    wrap.dataset.value = selectedValues.length ? JSON.stringify(selectedValues) : '';
                    if (typeof onChange === 'function') onChange(selectedValues, previousValue);
                    return;
                }

                label.textContent = item.querySelector('span')?.textContent.trim() || item.textContent.trim();
                wrap.dataset.value = val;
                menu.querySelectorAll('.dropdown-item').forEach(i => i.classList.remove('selected'));
                item.classList.add('selected');
                closeDropdown(wrap);
                if (typeof onChange === 'function') onChange(val, previousValue);
            });
        }

        let periodFilterManuallySelected = false;
        initDropdown('dropdownPeriode', 'togglePeriode', 'labelPeriode', function (val) {
            periodFilterManuallySelected = true;
            const customGroup = document.getElementById('customDateGroup');
            if (customGroup) {
                customGroup.style.display = (val === 'custom') ? 'flex' : 'none';
            }
            applyCachedHotspotsImmediately();
            loadInitialHotspots();
        });
        const kphBounds = @json($kphBounds);
        function focusKph(kph) {
            const bounds = kph ? kphBounds[kph] : null;
            if (bounds) {
                map.fitBounds([[bounds[0], bounds[1]], [bounds[2], bounds[3]]], {
                    padding: [48, 48],
                    maxZoom: 12
                });
            } else {
                map.fitBounds(monitoredRegionBounds, { padding: [20, 20] });
            }
        }

        function renderPerhutaniOptions(wrapperId, options, allLabel) {
            const wrap = document.getElementById(wrapperId);
            const menu = wrap?.querySelector('.dropdown-menu');
            if (!wrap || !menu) return;

            menu.querySelectorAll('.dropdown-item').forEach(item => item.remove());
            const allOption = document.createElement('div');
            allOption.className = 'dropdown-item selected';
            allOption.dataset.value = '';
            allOption.textContent = allLabel;
            menu.appendChild(allOption);

            Array.from(new Set(options.map(option => String(option || '').trim()).filter(Boolean)))
                .forEach(option => {
                    const item = document.createElement('div');
                    item.className = 'dropdown-item';
                    item.dataset.value = option;
                    item.textContent = option;
                    menu.appendChild(item);
                });

            wrap.dataset.value = '';
            const label = document.getElementById(`label${wrapperId.slice('dropdown'.length)}`);
            if (label) label.textContent = allLabel;
        }

        function resetPerhutaniFilterCascade() {
            bkphOptionsRequestId++;
            petakOptionsRequestId++;
            document.getElementById('bkphFilterCard').hidden = true;
            document.getElementById('petakFilterCard').hidden = true;
            document.getElementById('bkphFilterStatus').textContent = '';
            document.getElementById('petakFilterStatus').textContent = '';
            document.getElementById('toggleBkph').disabled = false;
            document.getElementById('togglePetak').disabled = false;
            renderPerhutaniOptions('dropdownBkph', [], 'Semua BKPH');
            renderPerhutaniOptions('dropdownPetak', [], 'Semua Petak');
        }

        async function loadPerhutaniFilterOptions(level, kph, bkph = '') {
            const isBkph = level === 'bkph';
            const requestId = isBkph ? ++bkphOptionsRequestId : ++petakOptionsRequestId;
            const toggle = document.getElementById(isBkph ? 'toggleBkph' : 'togglePetak');
            const status = document.getElementById(isBkph ? 'bkphFilterStatus' : 'petakFilterStatus');
            const wrapperId = isBkph ? 'dropdownBkph' : 'dropdownPetak';
            const allLabel = isBkph ? 'Semua BKPH' : 'Semua Petak';
            const params = new URLSearchParams({ kph, level });
            if (bkph) params.set('bkph', bkph);
            toggle.disabled = true;
            status.textContent = 'Memuat pilihan...';

            try {
                const response = await fetch(`${appBasePath}/api/perhutani/options?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error('Pilihan kawasan tidak dapat dimuat.');
                const result = await response.json();
                if (!Array.isArray(result.options)) throw new Error('Daftar pilihan kawasan tidak valid.');
                if ((isBkph ? requestId !== bkphOptionsRequestId : requestId !== petakOptionsRequestId)
                    || document.getElementById('dropdownKph').dataset.value !== kph
                    || (!isBkph && document.getElementById('dropdownBkph').dataset.value !== bkph)) {
                    return;
                }

                renderPerhutaniOptions(wrapperId, result.options, allLabel);
                status.textContent = result.options.length ? '' : 'Tidak ada pilihan tersedia.';
            } catch (error) {
                if (isBkph ? requestId === bkphOptionsRequestId : requestId === petakOptionsRequestId) {
                    status.textContent = error.message || 'Pilihan kawasan gagal dimuat.';
                    console.error('Gagal memuat pilihan kawasan Perhutani:', error);
                }
            } finally {
                if (isBkph ? requestId === bkphOptionsRequestId : requestId === petakOptionsRequestId) {
                    toggle.disabled = false;
                }
            }
        }

        initDropdown('dropdownKph', 'toggleKph', 'labelKph', function (value, previousValue) {
            if (value !== previousValue) {
                resetPerhutaniFilterCascade();
                if (value) {
                    document.getElementById('bkphFilterCard').hidden = false;
                    void loadPerhutaniFilterOptions('bkph', value);
                }
            }
            focusKph(value);
            if (map.hasLayer(perhutaniLayer)) loadPerhutaniLayer(value);
        });
        initDropdown('dropdownBkph', 'toggleBkph', 'labelBkph', function (value, previousValue) {
            if (value !== previousValue) {
                petakOptionsRequestId++;
                document.getElementById('petakFilterCard').hidden = !value;
                document.getElementById('petakFilterStatus').textContent = '';
                renderPerhutaniOptions('dropdownPetak', [], 'Semua Petak');
                if (value) {
                    void loadPerhutaniFilterOptions(
                        'petak',
                        document.getElementById('dropdownKph').dataset.value,
                        value
                    );
                }
            }
            if (map.hasLayer(perhutaniLayer)) {
                loadPerhutaniLayer();
                if (value && value === previousValue) {
                    const kph = document.getElementById('dropdownKph').dataset.value;
                    const petak = document.getElementById('dropdownPetak').dataset.value;
                    fitPerhutaniSelection(perhutaniDetailLayersByKph.get(kph), value, petak);
                }
            }
        });
        initDropdown('dropdownPetak', 'togglePetak', 'labelPetak', function (value, previousValue) {
            if (map.hasLayer(perhutaniLayer)) {
                loadPerhutaniLayer();
                if (value && value === previousValue) {
                    const kph = document.getElementById('dropdownKph').dataset.value;
                    const bkph = document.getElementById('dropdownBkph').dataset.value;
                    fitPerhutaniSelection(perhutaniDetailLayersByKph.get(kph), bkph, value);
                }
            }
        });
        initDropdown('dropdownKabupaten', 'toggleKabupaten', 'labelKabupaten', function (value) {
            applyHotspotFilters();
            focusKabupaten(value);
        });
        const kabupatenProvinceMap = @json($kabupatenProvinceMap);
        const provinceSlugByName = @json($provinceSlugByName);
        const provinceBoundsByKey = @json($provinceBounds);
        const activeProvinceKeys = @json(array_keys($provinceOptions));
        const provinceNamesByKey = @json($provinceOptions);
        const kphProvinceMap = @json($kphProvinceMap);

        function getSelectedHotspotProvinceKeys() {
            return getSelectedProvinceKeys('dropdownProvinsi');
        }

        function getSelectedPerhutaniProvinceKeys() {
            return getSelectedProvinceKeys('dropdownProvinsi');
        }

        function getSelectedProvinceKeys(wrapperId) {
            const value = document.getElementById(wrapperId)?.dataset.value;
            return value ? JSON.parse(value) : [];
        }

        function setProvinceSelection(wrapperId, labelId, provinces) {
            const wrap = document.getElementById(wrapperId);
            const label = document.getElementById(labelId);
            if (!wrap || !label) return;

            const selected = Array.from(new Set(provinces.filter(key => activeProvinceKeys.includes(key))));
            const dropdownContent = dropdownPortals.get(wrap)?.menu || wrap;
            dropdownContent.querySelectorAll('.dropdown-item').forEach(item => {
                item.classList.toggle(
                    'selected',
                    item.dataset.value === ''
                        ? selected.length === 0
                        : selected.includes(item.dataset.value)
                );
            });
            const names = selected.map(key => provinceNamesByKey[key]).filter(Boolean);
            label.textContent = names.length === 0
                ? 'Semua Provinsi'
                : names.length === 1
                    ? names[0]
                    : `${names.length} provinsi dipilih`;
            wrap.dataset.value = selected.length ? JSON.stringify(selected) : '';
        }

        function provinceBoundsForSelection(provinces) {
            const bounds = [Infinity, Infinity, -Infinity, -Infinity];
            provinces.forEach(province => {
                const provinceBounds = provinceBoundsByKey[province];
                if (!provinceBounds) return;
                bounds[0] = Math.min(bounds[0], provinceBounds[0]);
                bounds[1] = Math.min(bounds[1], provinceBounds[1]);
                bounds[2] = Math.max(bounds[2], provinceBounds[2]);
                bounds[3] = Math.max(bounds[3], provinceBounds[3]);
            });

            return Number.isFinite(bounds[0]) ? bounds : null;
        }

        function fitSelectedProvinceBounds() {
            const selectedProvinces = Array.from(new Set([
                ...getSelectedHotspotProvinceKeys(),
                ...getSelectedPerhutaniProvinceKeys(),
            ]));
            const bounds = provinceBoundsForSelection(selectedProvinces);
            map.fitBounds(bounds
                ? [[bounds[0], bounds[1]], [bounds[2], bounds[3]]]
                : monitoredRegionBounds, {
                padding: [20, 20],
                maxZoom: selectedProvinces.length === 1 ? 8 : selectedProvinces.length ? 9 : undefined,
            });
        }

        function getProvinceFilteredKphNames(provinces = getSelectedPerhutaniProvinceKeys()) {
            return Array.from(document.querySelectorAll('#dropdownKph .dropdown-item'))
                .filter(item => item.dataset.value)
                .filter(item => provinces.length === 0 || item.dataset.provinsi
                    .split(',')
                    .some(province => provinces.includes(province)))
                .map(item => item.dataset.value);
        }

        function updateKphOptions(provinces) {
            const wrap = document.getElementById('dropdownKph');
            if (!wrap) return;
            const search = wrap.querySelector('.dropdown-search');
            if (search) search.value = '';
            const emptyState = wrap.querySelector('.dropdown-empty');
            if (emptyState) emptyState.hidden = true;

            wrap.querySelectorAll('.dropdown-item').forEach(item => {
                const provincesForKph = item.dataset.provinsi?.split(',').filter(Boolean) || [];
                const visible = item.dataset.value === ''
                    || provinces.length === 0
                    || provincesForKph.some(province => provinces.includes(province));
                item.dataset.scopeHidden = String(!visible);
                item.style.display = visible ? '' : 'none';
            });
            activePerhutaniProvinceKphs = provinces.length
                ? new Set(getProvinceFilteredKphNames(provinces))
                : null;
            updatePerhutaniKphVisibility();
        }

        function normalizeKabupaten(value) {
            return String(value || '').trim().toLowerCase().replace(/^(kabupaten|kota)\s+/i, '');
        }

        function getKabupatenProvince(value) {
            const normalized = normalizeKabupaten(value);
            return kabupatenProvinceMap[normalized] || kabupatenProvinceMap[String(value || '').trim().toLowerCase()] || '';
        }

        function getHotspotProvince(hotspot) {
            return getKabupatenProvince(hotspot.kabupaten)
                || provinceSlugByName[String(hotspot.provinsi || '').trim().toLowerCase()];
        }

        function expandPeriodForProvince(provinces) {
            const period = document.getElementById('dropdownPeriode')?.dataset.value || '24';
            if (!provinces.length || period !== '24' || periodFilterManuallySelected || focusedHotspotId) return;

            const now = Date.now();
            const provinceHotspots = Array.from(hotspotsById.values()).filter(hotspot => {
                if (!provinces.includes(getHotspotProvince(hotspot))) return false;
                const detectedAt = new Date(hotspot.detected_at).getTime();
                return Number.isFinite(detectedAt) && detectedAt <= now;
            });
            const hasHotspotIn24Hours = provinceHotspots.some(hotspot => (
                new Date(hotspot.detected_at).getTime() >= now - 24 * 60 * 60 * 1000
            ));
            const hasHotspotIn48Hours = provinceHotspots.some(hotspot => (
                new Date(hotspot.detected_at).getTime() >= now - 48 * 60 * 60 * 1000
            ));

            if (!hasHotspotIn24Hours && hasHotspotIn48Hours) {
                setDropdownSelection('dropdownPeriode', 'labelPeriode', '48');
            }
        }

        function updateKabupatenOptions(provinces) {
            const kabupatenWrap = document.getElementById('dropdownKabupaten');
            const kabupatenLabel = document.getElementById('labelKabupaten');
            if (!kabupatenWrap || !kabupatenLabel) return;

            const searchInput = kabupatenWrap.querySelector('.dropdown-search');
            if (searchInput) searchInput.value = '';
            const emptyState = kabupatenWrap.querySelector('.dropdown-empty');
            if (emptyState) emptyState.hidden = true;

            kabupatenWrap.dataset.value = '';
            kabupatenLabel.textContent = 'Semua Kabupaten/Kota';
            kabupatenWrap.querySelectorAll('.dropdown-item').forEach(item => {
                const isAll = item.dataset.value === '';
                const isActive = activeProvinceKeys.includes(item.dataset.provinsi);
                const visible = isAll || (isActive && (!provinces.length || provinces.includes(item.dataset.provinsi)));
                item.dataset.scopeHidden = String(!visible);
                item.style.display = visible ? '' : 'none';
                item.classList.toggle('selected', isAll);
            });
            selectedKabupaten = '';
        }

        function setDropdownSelection(wrapperId, labelId, value) {
            const wrap = document.getElementById(wrapperId);
            const label = document.getElementById(labelId);
            if (!wrap || !label) return;

            const item = Array.from(wrap.querySelectorAll('.dropdown-item'))
                .find(option => option.dataset.value === value);
            if (!item) return;

            wrap.dataset.value = value;
            label.textContent = item.textContent.trim();
            wrap.querySelectorAll('.dropdown-item').forEach(option => {
                option.classList.toggle('selected', option === item);
            });
        }

        function focusKabupaten(value) {
            selectedKabupaten = normalizeKabupaten(value);
            kabupatenBoundaryLayer?.setStyle(feature => ({
                className: 'kabupaten-boundary-line',
                color: normalizeKabupaten(feature.properties?.kabupaten) === selectedKabupaten ? '#f97316' : '#f8fafc',
                weight: normalizeKabupaten(feature.properties?.kabupaten) === selectedKabupaten ? 1.8 : 1,
                opacity: normalizeKabupaten(feature.properties?.kabupaten) === selectedKabupaten ? 0.8 : 0.55,
                interactive: false,
            }));

            const bounds = value ? kabupatenBounds.get(selectedKabupaten) : null;
            if (bounds) {
                map.fitBounds(bounds, { padding: [44, 44], maxZoom: 10 });
            } else {
                fitSelectedProvinceBounds();
            }
        }

        function selectKabupatenFromMap(kabupaten, province) {
            const provinceKey = provinceSlugByName[String(province || '').trim().toLowerCase()];
            const provinceItem = Array.from(document.querySelectorAll('#dropdownProvinsi .dropdown-item'))
                .find(item => item.dataset.value === provinceKey);
            if (!provinceKey || !provinceItem) return;
            setProvinceSelection('dropdownProvinsi', 'labelProvinsi', [provinceKey]);
            updateKabupatenOptions([provinceKey]);
            updateKphOptions([provinceKey]);
            setDropdownSelection('dropdownKph', 'labelKph', '');
            resetPerhutaniFilterCascade();
            if (map.hasLayer(perhutaniLayer)) loadPerhutaniLayer('');

            const options = document.getElementById('dropdownKabupaten');
            let item = Array.from(options.querySelectorAll('.dropdown-item'))
                .find(option => option.dataset.value && normalizeKabupaten(option.dataset.value) === normalizeKabupaten(kabupaten));
            if (!item) {
                item = document.createElement('div');
                item.className = 'dropdown-item';
                item.dataset.value = kabupaten;
                item.textContent = kabupaten;
                options.querySelector('.dropdown-menu')?.appendChild(item);
            }
            item.dataset.provinsi = provinceKey;

            setDropdownSelection('dropdownKabupaten', 'labelKabupaten', item.dataset.value);
            selectedKabupaten = normalizeKabupaten(item.dataset.value);
            if (focusedHotspotId) {
                applyHotspotFilters();
            } else {
                loadInitialHotspots();
            }
            focusKabupaten(item.dataset.value);
        }

        function loadKabupatenBoundaries() {
            Promise.all([
                fetch(`${appBasePath}/geojson/kabupaten-boundaries.geojson`),
                fetch(`${appBasePath}/geojson/kabupaten-areas.geojson`),
            ])
                .then(async ([boundaryResponse, areaResponse]) => {
                    if (!boundaryResponse.ok) throw new Error(`Gagal memuat garis batas: HTTP ${boundaryResponse.status}`);
                    if (!areaResponse.ok) throw new Error(`Gagal memuat area kabupaten: HTTP ${areaResponse.status}`);

                    return Promise.all([boundaryResponse.json(), areaResponse.json()]);
                })
                .then(([boundaryData, areaData]) => {
                    if (!Array.isArray(boundaryData.features) || !Array.isArray(areaData.features)) {
                        throw new Error('Format GeoJSON batas kabupaten tidak valid.');
                    }

                    areaData.features.forEach(feature => {
                        const properties = feature.properties || {};
                        const kabupaten = String(properties.kabupaten || '').trim();
                        const province = String(properties.provinsi || '').trim();
                        const normalized = normalizeKabupaten(kabupaten);
                        if (!kabupaten || !normalized) return;

                        const provinceKey = provinceSlugByName[province.toLowerCase()] || '';
                        if (!activeProvinceKeys.includes(provinceKey)) return;
                        kabupatenProvinceMap[normalized] = provinceKey;
                        kabupatenProvinceMap[kabupaten.toLowerCase()] = kabupatenProvinceMap[normalized];
                        const itemExists = Array.from(document.querySelectorAll('#dropdownKabupaten .dropdown-item'))
                            .some(option => option.dataset.value && normalizeKabupaten(option.dataset.value) === normalized);
                        if (!itemExists) {
                            const item = document.createElement('div');
                            item.className = 'dropdown-item';
                            item.dataset.value = kabupaten;
                            item.dataset.provinsi = kabupatenProvinceMap[normalized];
                            item.textContent = kabupaten;
                            const selectedProvinces = getSelectedHotspotProvinceKeys();
                            item.style.display = !selectedProvinces.length || selectedProvinces.includes(item.dataset.provinsi) ? '' : 'none';
                            document.querySelector('#dropdownKabupaten .dropdown-menu')?.appendChild(item);
                        }
                    });

                    kabupatenClickLayer = L.geoJSON(areaData, {
                        pane: 'kabupatenClickPane',
                        smoothFactor: 1.5,
                        style: {
                            color: '#ffffff',
                            weight: 0,
                            opacity: 0,
                            fillColor: '#ffffff',
                            fillOpacity: 0.01,
                        },
                        onEachFeature: (feature, layer) => {
                            const properties = feature.properties || {};
                            const kabupaten = String(properties.kabupaten || '').trim();
                            const province = String(properties.provinsi || '').trim();
                            const bounds = layer.getBounds();
                            if (kabupaten && bounds.isValid()) {
                                const key = normalizeKabupaten(kabupaten);
                                const existingBounds = kabupatenBounds.get(key);
                                if (existingBounds) existingBounds.extend(bounds);
                                else kabupatenBounds.set(key, bounds);
                            }
                            layer.bindTooltip(`Pilih ${kabupaten}`, { sticky: true, direction: 'top' });
                            layer.on('mouseover', () => { map.getContainer().style.cursor = 'pointer'; });
                            layer.on('mouseout', () => { map.getContainer().style.cursor = ''; });
                            layer.on('click', event => {
                                suppressPerhutaniMapClick = true;
                                setTimeout(() => { suppressPerhutaniMapClick = false; }, 0);
                                if (map.getZoom() >= 10) {
                                    const popup = L.popup()
                                        .setLatLng(event.latlng)
                                        .setContent('Memeriksa petak...')
                                        .openOn(map);
                                    fetchPerhutaniAreaAtPoint(event.latlng)
                                        .then(feature => {
                                            if (!map.hasLayer(popup)) return;
                                            if (feature) {
                                                popup.setContent(perhutaniPopupContent(feature.properties || {}));
                                                return;
                                            }
                                            map.closePopup(popup);
                                            selectKabupatenFromMap(kabupaten, province);
                                        })
                                        .catch(error => {
                                            console.error('Gagal mengidentifikasi petak Perhutani:', error);
                                            if (!map.hasLayer(popup)) return;
                                            map.closePopup(popup);
                                            selectKabupatenFromMap(kabupaten, province);
                                        });
                                    return;
                                }
                                selectKabupatenFromMap(kabupaten, province);
                            });
                        },
                    }).addTo(map);

                    kabupatenBoundaryLayer = L.geoJSON(boundaryData, {
                        smoothFactor: 2,
                        style: feature => {
                            const selected = normalizeKabupaten(feature.properties?.kabupaten) === selectedKabupaten;
                            return {
                                className: 'kabupaten-boundary-line',
                                color: selected ? '#f97316' : '#f8fafc',
                                weight: selected ? 1.8 : 1,
                                opacity: selected ? 0.8 : 0.55,
                                interactive: false,
                            };
                        },
                    }).addTo(map);
                    focusKabupaten(document.getElementById('dropdownKabupaten')?.dataset.value || '');
                })
                .catch(error => console.error('Gagal memuat batas kota/kabupaten:', error));
        }

        initDropdown('dropdownProvinsi', 'toggleProvinsi', 'labelProvinsi', function (provinces) {
            updateKabupatenOptions(provinces);
            updateKphOptions(provinces);
            setDropdownSelection('dropdownKph', 'labelKph', '');
            resetPerhutaniFilterCascade();
            if (map.hasLayer(perhutaniLayer)) loadPerhutaniLayer('');
            applyCachedHotspotsImmediately();
            if (focusedHotspotId) {
                applyHotspotFilters();
            } else {
                loadInitialHotspots();
            }
            focusKabupaten('');
        }, true);

        document.addEventListener('click', event => {
            const target = event.target;
            if (target instanceof Element
                && (target.closest('.dropdown') || target.closest('.dropdown-menu.portal-open'))) {
                return;
            }
            closeAllDropdowns();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllDropdowns();
        });
        window.addEventListener('resize', () => {
            if (window.matchMedia('(pointer: fine)').matches) {
                closeAllDropdowns();
            }
        });
        window.visualViewport?.addEventListener('resize', () => {
            document.querySelectorAll('.dropdown.open').forEach(wrap => {
                const toggle = wrap.querySelector('.dropdown-toggle');
                const menu = wrap.querySelector('.dropdown-menu');
                if (toggle && menu) positionDropdown(wrap, toggle, menu);
            });
        });
        filterPanel?.addEventListener('scroll', () => {
            if (!document.activeElement?.classList.contains('dropdown-search')) {
                closeAllDropdowns();
            }
        }, { passive: true });

        document.querySelectorAll('.chip input[type="checkbox"]').forEach(cb => {
            cb.addEventListener('change', function () {
                this.closest('.chip')?.classList.toggle('checked', this.checked);
                applyHotspotFilters();
            });
        });

        function groupHotspotObservations(data = []) {
            const displayGroups = [];
            const byCoordinate = new Map();
            const byDuplicateMinute = new Map();

            data.forEach(hotspot => {
                const isHimawari = String(hotspot.instrument || '').toUpperCase() === 'AHI'
                    || String(hotspot.satellite || '').toUpperCase().includes('HIMAWARI');
                if (!isHimawari) {
                    const coordinateKey = `${Number(hotspot.latitude).toFixed(7)}:${Number(hotspot.longitude).toFixed(7)}`;
                    const satelliteKey = String(hotspot.satellite || '').split('|')
                        .map(value => value.trim().toUpperCase())
                        .filter(Boolean)
                        .sort()
                        .join('|');
                    const detectedMinute = Math.floor(new Date(hotspot.detected_at).getTime() / 60000);
                    const duplicateKey = `${coordinateKey}:${detectedMinute}:${satelliteKey}:${String(hotspot.instrument || '').toUpperCase()}`;
                    if (!byDuplicateMinute.has(duplicateKey)) byDuplicateMinute.set(duplicateKey, []);
                    byDuplicateMinute.get(duplicateKey).push(hotspot);
                    return;
                }

                const coordinateKey = `${Number(hotspot.latitude).toFixed(7)}:${Number(hotspot.longitude).toFixed(7)}`;
                if (!byCoordinate.has(coordinateKey)) byCoordinate.set(coordinateKey, []);
                byCoordinate.get(coordinateKey).push(hotspot);
            });

            byCoordinate.forEach(observations => {
                observations.sort((left, right) => new Date(left.detected_at) - new Date(right.detected_at));
                let window = [];

                observations.forEach(observation => {
                    const windowStart = window.length ? new Date(window[0].detected_at).getTime() : null;
                    if (windowStart !== null && new Date(observation.detected_at).getTime() - windowStart > 60 * 60 * 1000) {
                        displayGroups.push(window);
                        window = [];
                    }
                    window.push(observation);
                });

                if (window.length) displayGroups.push(window);
            });

            byDuplicateMinute.forEach(observations => displayGroups.push(observations));

            return displayGroups.map(observations => {
                observations.sort((left, right) => new Date(left.detected_at) - new Date(right.detected_at));
                const latest = observations[observations.length - 1];
                return observations.length > 1
                    ? { ...latest, observationCount: observations.length, observationHistory: observations }
                    : latest;
            }).sort((left, right) => new Date(right.detected_at) - new Date(left.detected_at));
        }

        function renderHotspots(data = []) {
            const signature = JSON.stringify(data);
            if (signature === renderedHotspotsSignature) return;
            const nextMarkerLayer = L.layerGroup();
            data.forEach(h => {
                const isForest = !!h.is_perhutani;
                const marker = L.marker([h.latitude, h.longitude], { icon: makeIcon(h.status, isForest) });
                marker.hotspotId = String(h.id);
                const kawasanText = isForest
                    ? 'Kawasan Perhutani'
                    : 'Kawasan Non-Perhutani';
                const isHimawari = String(h.instrument || '').toUpperCase() === 'AHI'
                    || String(h.satellite || '').toUpperCase().includes('HIMAWARI');
                const criteriaHtml = isHimawari
                    ? `
                        <div class="hotspot-popup-criteria-group">
                            <strong>Potensi Tinggi</strong>
                            <ul>
                                <li>Level api 3 (level tertinggi)</li>
                                <li>Reliability (keandalan deteksi) minimal 5</li>
                                <li>FRP minimal ${escapeHtml(sourceFrpThresholds.himawari)} MW</li>
                            </ul>
                        </div>
                        <div class="hotspot-popup-criteria-group">
                            <strong>Indikasi Kebakaran</strong>
                            <ul>
                                <li>Level api minimal 2</li>
                                <li>Reliability (keandalan deteksi) minimal 3</li>
                            </ul>
                        </div>
                        <p class="hotspot-popup-criteria-note">Jika syarat di atas tidak terpenuhi, statusnya Terdeteksi. Ini adalah indikasi satelit, bukan konfirmasi kebakaran.</p>`
                    : `
                        <div class="hotspot-popup-criteria-group">
                            <strong>Potensi Tinggi</strong>
                            <ul>
                                <li>Confidence minimal 80%</li>
                                <li>FRP minimal ${escapeHtml(sourceFrpThresholds.firms)} MW</li>
                            </ul>
                        </div>
                        <div class="hotspot-popup-criteria-group">
                            <strong>Indikasi Kebakaran</strong>
                            <ul>
                                <li>Confidence minimal 60%, tetapi belum memenuhi kedua syarat Potensi Tinggi</li>
                            </ul>
                        </div>
                        <p class="hotspot-popup-criteria-note">Confidence di bawah 60% atau tidak tersedia masuk status Terdeteksi. Ini adalah indikasi satelit, bukan konfirmasi kebakaran.</p>`;
                const statusLabels = {
                    terdeteksi: 'Terdeteksi',
                    indikasi_kebakaran: 'Indikasi kebakaran',
                    potensi_tinggi: 'Potensi tinggi',
                };
                const statusLabel = statusLabels[h.status] || String(h.status || 'terdeteksi').replaceAll('_', ' ');
                const detectedAt = h.detected_at
                    ? new Date(h.detected_at).toLocaleString('id-ID')
                    : 'Tidak tersedia';
                const locationRowsHtml = [
                    ['Kawasan', kawasanText],
                    ['Lokasi', formatLocationLabel(h)],
                    ['KPH', h.kph],
                    ['BKPH', h.bkph],
                    ['RPH', h.rph],
                    ['Petak', h.petak],
                ].filter(([, value]) => value !== null && value !== undefined && value !== '')
                    .map(([label, value]) => `
                        <div class="hotspot-popup-location-row">
                            <span class="hotspot-popup-location-label">${escapeHtml(label)}</span>
                            <span class="hotspot-popup-location-value">${escapeHtml(value)}</span>
                        </div>`)
                    .join('');
                const criteriaDisclosureHtml = `
                    <details class="hotspot-popup-criteria hotspot-popup-disclosure">
                        <summary>Dasar penentuan status</summary>
                        <div class="hotspot-popup-criteria-content">${criteriaHtml}</div>
                    </details>`;
                const metricCards = (isHimawari
                    ? `
                        <div class="hotspot-popup-metric">
                            <span class="hotspot-popup-label">${infoTerm('Level api', 'Level klasifikasi api dari produk Himawari-9.')}</span>
                            <span class="hotspot-popup-value">${escapeHtml(h.fire_level ?? 'Tidak tersedia')}</span>
                        </div>
                        <div class="hotspot-popup-metric">
                            <span class="hotspot-popup-label">${infoTerm('Reliability (keandalan deteksi)', 'Tingkat keandalan deteksi dari produk Himawari-9.')}</span>
                            <span class="hotspot-popup-value">${escapeHtml(h.reliability ?? 'Tidak tersedia')}</span>
                        </div>`
                    : `
                        <div class="hotspot-popup-metric">
                            <span class="hotspot-popup-label">${infoTerm('Confidence', 'Tingkat keyakinan FIRMS terhadap deteksi panas.')}</span>
                            <span class="hotspot-popup-value">${h.confidence == null ? 'Tidak tersedia' : `${escapeHtml(h.confidence)}%`}</span>
                        </div>`
                ) + `
                        <div class="hotspot-popup-metric">
                            <span class="hotspot-popup-label">${infoTerm('FRP', 'Fire Radiative Power atau daya radiasi api.')}</span>
                            <span class="hotspot-popup-value">${h.frp == null ? 'Tidak tersedia' : `${escapeHtml(h.frp)} MW`}</span>
                        </div>`;
                marker.bindPopup(`
                    <article class="hotspot-popup">
                        <header class="hotspot-popup-header">
                            <h3 class="hotspot-popup-title">
                                Hotspot #${escapeHtml(h.id)}
                                <span class="hotspot-source-badge">${escapeHtml(formatSatelliteName(h.satellite))}</span>
                                ${h.observationCount > 1 ? `<span class="hotspot-source-badge">${escapeHtml(h.observationCount)} deteksi</span>` : ''}
                            </h3>
                            <div class="hotspot-popup-meta">
                                <span>Koordinat ${escapeHtml(h.latitude)}, ${escapeHtml(h.longitude)}</span>
                                <span>Waktu deteksi ${escapeHtml(detectedAt)}</span>
                            </div>
                        </header>
                        <div class="hotspot-popup-body">
                            <div class="hotspot-popup-status ${escapeHtml(h.status || 'terdeteksi')}">
                                <span class="hotspot-popup-status-label"><span class="hotspot-popup-status-dot"></span>Status indikasi</span>
                                <span class="hotspot-popup-status-value">${escapeHtml(statusLabel)}</span>
                            </div>
                            <div class="hotspot-popup-grid">${metricCards}</div>
                            <div class="hotspot-popup-location">${locationRowsHtml}</div>
                            ${criteriaDisclosureHtml}
                            <a class="hotspot-popup-link" href="https://www.google.com/maps/search/?api=1&amp;query=${encodeURIComponent(`${h.latitude},${h.longitude}`)}" target="_blank" rel="noopener noreferrer">Lihat di Google Maps</a>
                        </div>
                    </article>
                `, {
                    className: 'hotspot-leaflet-popup',
                    maxWidth: 330,
                    minWidth: 260,
                    autoPan: true,
                    autoPanPaddingTopLeft: [16, 16],
                    autoPanPaddingBottomRight: [16, 16],
                });
                nextMarkerLayer.addLayer(marker);
            });
            map.removeLayer(markerLayer);
            nextMarkerLayer.addTo(map);
            markerLayer = nextMarkerLayer;
            renderedHotspotsSignature = signature;
        }

        function perhutaniPopupContent(props) {
            const rows = [
                ['Petak', props.petak || props.ANAK_PETAK, 'Kode identitas petak pada data sumber; kode ini bukan status kebakaran.'],
                ['KPH', props.kph || props.KPH, 'Kesatuan Pemangkuan Hutan: wilayah pengelolaan hutan Perhutani.'],
                ['BKPH', props.bkph || props.BKPH, 'Bagian Kesatuan Pemangkuan Hutan.'],
                ['RPH', props.rph || props.RPH, 'Resort Pemangkuan Hutan.'],
                ['Desa', props.DESA, 'Desa yang tercatat dalam data petak.'],
                ['Kabupaten', props.KABUPATEN, 'Kabupaten yang tercatat dalam data petak.'],
                ['Jenis tanaman', props.JENIS_TANA, 'Jenis tutupan atau tanaman yang tercatat pada petak.'],
                ['Fungsi hutan', props.FUNGSI_HUT || props.FUNGSI_HUTAN, 'Peruntukan hutan yang tercatat. Jika nilainya HL, artinya Hutan Lindung.'],
                ['Luas baku', props.LUAS_BAKU_ || props.LUAS_BAKU, 'Luas petak sebagaimana dicatat pada dataset sumber.'],
                ['DAS / Sub-DAS', [props.DAS, props.SUB_DAS].filter(Boolean).join(' / '), 'Daerah Aliran Sungai dan subwilayah aliran sungainya.'],
            ].filter(([, value]) => value && String(value).trim() !== '');
            return rows.map(([label, value, description]) =>
                `<b>${infoTerm(escapeHtml(label), description)}:</b> ${escapeHtml(value)}`
            ).join('<br>') || 'Petak kawasan Perhutani';
        }

        function validatePerhutaniResponse(response, action) {
            if (response.status === 401 || response.redirected) {
                throw new Error('Sesi login berakhir. Silakan masuk kembali.');
            }
            if (!response.ok) {
                throw new Error(`${action} (HTTP ${response.status})`);
            }
            if (!(response.headers.get('content-type') || '').toLowerCase().includes('json')) {
                throw new Error('Server mengirim respons yang bukan data peta. Periksa sesi login.');
            }
        }

        async function fetchPerhutaniAreaAtPoint(latlng) {
            const params = new URLSearchParams({
                identify: '1',
                lat: String(latlng.lat),
                lng: String(latlng.lng),
            });
            const response = await fetch(`${appBasePath}/api/perhutani?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            validatePerhutaniResponse(response, 'Gagal mengidentifikasi petak');
            const result = await response.json();
            return result.feature || null;
        }

        function makeSearchResultPinIcon() {
            return L.divIcon({
                className: '',
                html: `<svg xmlns="http://www.w3.org/2000/svg" width="30" height="38" viewBox="0 0 24 32" aria-hidden="true" style="filter:drop-shadow(0 2px 3px rgba(15,23,42,.55))">
                    <path d="M12 1.5c-5.4 0-9.5 4-9.5 9.2C2.5 17.2 12 30.5 12 30.5s9.5-13.3 9.5-19.8c0-5.2-4.1-9.2-9.5-9.2Z" fill="#c2410c" stroke="#fff" stroke-width="1.5"/>
                    <circle cx="12" cy="10.8" r="3.5" fill="#fff"/>
                </svg>`,
                iconSize: [30, 38],
                iconAnchor: [15, 36],
            });
        }

        async function searchPerhutaniAreas(searchTerm, status) {
            const requestId = ++perhutaniSearchRequest;
            status.textContent = 'Mencari kawasan Perhutani...';
            if (coordinateSearchMarker) map.removeLayer(coordinateSearchMarker);
            coordinateSearchMarker = null;
            if (perhutaniSearchLayer) map.removeLayer(perhutaniSearchLayer);
            perhutaniSearchLayer = null;

            try {
                const response = await fetch(
                    `${appBasePath}/api/perhutani?search=${encodeURIComponent(searchTerm)}&zoom=12`,
                    { headers: { Accept: 'application/json' } }
                );
                if (!response.ok) throw new Error('Pencarian kawasan tidak dapat diproses.');

                const result = await response.json();
                if (requestId !== perhutaniSearchRequest) return;

                if (!result.features?.length) {
                    status.textContent = `Kawasan atau petak "${searchTerm}" tidak ditemukan.`;
                    status.classList.add('error');
                    return;
                }

                const searchPolygons = L.geoJSON(result, {
                    style: {
                        color: '#c2410c',
                        weight: 3,
                        opacity: 1,
                        fillColor: '#facc15',
                        fillOpacity: 0.2,
                    },
                    onEachFeature: (feature, layer) => {
                        layer.bindPopup(perhutaniPopupContent(feature.properties || {}));
                    },
                });
                const searchPins = L.layerGroup();
                searchPolygons.eachLayer(layer => {
                    const bounds = layer.getBounds();
                    if (!bounds.isValid()) return;

                    const properties = layer.feature?.properties || {};
                    const resultName = properties.petak || properties.ANAK_PETAK
                        || properties.kph || properties.KPH || 'kawasan Perhutani';
                    L.marker(bounds.getCenter(), {
                        icon: makeSearchResultPinIcon(),
                        title: `Hasil pencarian: ${resultName}`,
                        alt: `Pin hasil pencarian ${resultName}`,
                        zIndexOffset: 1000,
                    })
                        .bindPopup(perhutaniPopupContent(properties))
                        .addTo(searchPins);
                });
                perhutaniSearchLayer = L.featureGroup([searchPolygons, searchPins]).addTo(map);

                const bounds = perhutaniSearchLayer.getBounds();
                if (bounds.isValid()) {
                    map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15, animate: true });
                }

                const total = Number(result.total ?? result.features.length);
                status.textContent = result.limited
                    ? `Ditemukan ${total.toLocaleString('id-ID')} hasil; 30 pertama ditampilkan. Klik bidang untuk detail.`
                    : `Ditemukan ${total.toLocaleString('id-ID')} petak. Klik bidang untuk melihat detail.`;
            } catch (error) {
                if (requestId !== perhutaniSearchRequest) return;
                status.textContent = error.message || 'Pencarian kawasan gagal. Coba lagi.';
                status.classList.add('error');
            }
        }

        function createPerhutaniLayer() {
            return L.geoJSON(null, {
                renderer: perhutaniRenderer,
                smoothFactor: 2.5,
                style: feature => {
                    const props = feature.properties || {};
                    const color = /^#[0-9a-f]{6}$/i.test(props._KML_LINE_COLOR || '')
                        ? props._KML_LINE_COLOR
                        : '#0f766e';
                    const width = Number(props._KML_LINE_WIDTH);
                    const opacity = Number(props._KML_LINE_OPACITY);

                    return {
                        color,
                        weight: Number.isFinite(width) && width > 0 ? width : 1,
                        opacity: Number.isFinite(opacity) ? opacity : 0.8,
                        fillColor: color,
                        fill: false,
                        fillOpacity: 0,
                        interactive: false
                    };
                }
            });
        }

        function validPerhutaniOverviewStyles(styles) {
            return Array.isArray(styles) && styles.every(style =>
                style
                && typeof style.color === 'string'
                && Number.isFinite(Number(style.weight))
                && Number.isFinite(Number(style.opacity))
                && Array.isArray(style.lines)
                && style.lines.every(line => Array.isArray(line) && line.length >= 2)
            );
        }

        function removePerhutaniLayerMap(layersByKph) {
            layersByKph.forEach(layer => perhutaniLayer.removeLayer(layer));
            layersByKph.clear();
        }

        function updatePerhutaniKphVisibility() {
            const showDetails = Boolean(activePerhutaniKph) || map.getZoom() >= 10;
            const showOverview = !activePerhutaniBkph;
            [perhutaniOverviewLayersByKph, perhutaniDetailLayersByKph].forEach((layersByKph, index) => {
                layersByKph.forEach((layer, kph) => {
                    const visible = (!activePerhutaniKph || kph === activePerhutaniKph)
                        && (!activePerhutaniProvinceKphs || activePerhutaniProvinceKphs.has(kph))
                        && (index === 0 ? showOverview : showDetails);
                    if (visible && !perhutaniLayer.hasLayer(layer)) perhutaniLayer.addLayer(layer);
                    if (!visible && perhutaniLayer.hasLayer(layer)) perhutaniLayer.removeLayer(layer);
                });
            });
        }

        function createPerhutaniOverviewLineLayer(style, lines, animate = false) {
            const targetOpacity = Number(style.opacity);
            const layer = L.polyline(lines, {
                renderer: perhutaniRenderer,
                color: style.color,
                weight: Number(style.weight),
                opacity: animate ? 0 : targetOpacity,
                smoothFactor: 2.5,
                interactive: false,
            });

            if (animate && targetOpacity > 0) {
                const startedAt = performance.now();
                const duration = 360;
                const updateOpacity = now => {
                    const progress = Math.min(1, (now - startedAt) / duration);
                    layer.setStyle({ opacity: targetOpacity * progress });
                    if (progress < 1) requestAnimationFrame(updateOpacity);
                };
                requestAnimationFrame(updateOpacity);
            }

            return layer;
        }

        function replacePerhutaniOverviewLayers(overviewByKph, animate = false) {
            removePerhutaniLayerMap(perhutaniOverviewLayersByKph);
            overviewByKph.forEach((styles, kph) => {
                const layerGroup = L.layerGroup();
                styles.forEach(style => {
                    if (!style.lines.length) return;
                    layerGroup.addLayer(createPerhutaniOverviewLineLayer(style, style.lines, animate));
                });
                perhutaniOverviewLayersByKph.set(kph, layerGroup);
            });
            updatePerhutaniKphVisibility();
        }

        async function readPerhutaniNdjson(response, onRecord, yieldEvery = 400) {
            if (!response.body) {
                throw new Error('Browser tidak mendukung pemuatan data bertahap.');
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';
            let recordCount = 0;
            while (true) {
                const { value, done } = await reader.read();
                buffer += decoder.decode(value || new Uint8Array(), { stream: !done });
                const lines = buffer.split('\n');
                buffer = lines.pop() || '';
                for (const line of lines) {
                    if (!line.trim()) continue;
                    onRecord(JSON.parse(line));
                    if (++recordCount % yieldEvery === 0) {
                        await new Promise(resolve => requestAnimationFrame(resolve));
                    }
                }
                if (done) break;
            }
            if (buffer.trim()) onRecord(JSON.parse(buffer));
        }

        function cancelPerhutaniOverviewRequest() {
            if (!perhutaniOverviewAbortController) return;
            perhutaniOverviewRequestId++;
            perhutaniOverviewAbortController.abort();
            perhutaniOverviewAbortController = null;
            perhutaniOverviewPromise = null;
        }

        function cancelPerhutaniDetailRequest() {
            perhutaniDetailRequestId++;
            perhutaniDetailAbortController?.abort();
            perhutaniDetailAbortController = null;
            perhutaniLoadingFullSelection = '';
        }

        async function loadPerhutaniOverview() {
            if (perhutaniOverviewLoaded) return;
            if (perhutaniOverviewPromise) return perhutaniOverviewPromise;

            const requestId = ++perhutaniOverviewRequestId;
            const controller = new AbortController();
            perhutaniOverviewAbortController = controller;
            perhutaniOverviewPromise = (async () => {
                const status = document.getElementById('perhutaniLoadStatus');
                const kphNames = Array.from(document.querySelectorAll('#dropdownKph .dropdown-item'))
                    .map(item => item.dataset.value?.trim())
                    .filter(Boolean);

                try {
                    const cachedEntries = await Promise.all(
                        kphNames.map(async kph => [kph, await readPerhutaniCache(`overview:${kph}`)])
                    );
                    if (requestId !== perhutaniOverviewRequestId) return;

                    if (cachedEntries.every(([, styles]) => validPerhutaniOverviewStyles(styles))) {
                        replacePerhutaniOverviewLayers(new Map(cachedEntries), true);
                        perhutaniOverviewLoaded = true;
                        if (status) status.textContent = 'Cakupan Perhutani siap';
                        return;
                    }

                    if (status) status.textContent = 'Memuat cakupan Perhutani...';
                    const params = new URLSearchParams({
                        overview: '1',
                        stream: '1',
                        zoom: '9',
                    });
                    const response = await fetch(`${appBasePath}/api/perhutani?${params.toString()}`, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    });
                    validatePerhutaniResponse(response, 'Gagal memuat cakupan Perhutani');

                    const overviewByKph = new Map(kphNames.map(kph => [kph, new Map()]));
                    const pendingByKph = new Map(kphNames.map(kph => [kph, new Map()]));
                    removePerhutaniLayerMap(perhutaniOverviewLayersByKph);
                    const overviewLayerGroups = new Map(kphNames.map(kph => {
                        const layerGroup = L.layerGroup();
                        perhutaniOverviewLayersByKph.set(kph, layerGroup);
                        return [kph, layerGroup];
                    }));
                    updatePerhutaniKphVisibility();
                    let lineCount = 0;
                    let pendingLineCount = 0;
                    const flushOverviewBatch = () => {
                        pendingByKph.forEach((styles, kph) => {
                            const layerGroup = overviewLayerGroups.get(kph);
                            styles.forEach(style => {
                                if (style.lines.length) {
                                    layerGroup.addLayer(createPerhutaniOverviewLineLayer(style, style.lines, true));
                                }
                            });
                            styles.clear();
                        });
                        pendingLineCount = 0;
                        if (status && lineCount) {
                            status.textContent = `Menampilkan kawasan bertahap: ${lineCount.toLocaleString('id-ID')} garis...`;
                        }
                    };
                    await readPerhutaniNdjson(response, record => {
                        const kph = String(record.kph || '').trim();
                        const styles = overviewByKph.get(kph);
                        const pendingStyles = pendingByKph.get(kph);
                        if (!styles || !pendingStyles || !Array.isArray(record.coordinates)) return;

                        const coordinates = record.coordinates
                            .filter(point => Array.isArray(point) && point.length >= 2)
                            .map(([longitude, latitude]) => [Number(latitude), Number(longitude)])
                            .filter(([latitude, longitude]) => Number.isFinite(latitude) && Number.isFinite(longitude));
                        if (coordinates.length < 2) return;

                        const color = /^#[0-9a-f]{6}$/i.test(record.color || '') ? record.color : '#0f766e';
                        const weight = Number(record.weight);
                        const opacity = Number(record.opacity);
                        const styleData = {
                            color,
                            weight: Number.isFinite(weight) && weight > 0 ? weight : 1,
                            opacity: Number.isFinite(opacity) ? Math.max(0, Math.min(1, opacity)) : 0.8,
                        };
                        const styleKey = `${styleData.color}|${styleData.weight}|${styleData.opacity}`;
                        if (!styles.has(styleKey)) styles.set(styleKey, { ...styleData, lines: [] });
                        if (!pendingStyles.has(styleKey)) pendingStyles.set(styleKey, { ...styleData, lines: [] });
                        styles.get(styleKey).lines.push(coordinates);
                        pendingStyles.get(styleKey).lines.push(coordinates);
                        lineCount++;
                        pendingLineCount++;
                        if (pendingLineCount >= 250) flushOverviewBatch();
                    });
                    if (requestId !== perhutaniOverviewRequestId) return;
                    flushOverviewBatch();

                    const stylesByKph = new Map(Array.from(overviewByKph, ([kph, styles]) => [
                        kph,
                        Array.from(styles.values()),
                    ]));
                    perhutaniOverviewLoaded = true;
                    void Promise.all(kphNames.map(kph =>
                        writePerhutaniCache(`overview:${kph}`, stylesByKph.get(kph) || [])
                    ));
                    if (status) status.textContent = 'Cakupan Perhutani siap';
                } catch (error) {
                    if (error.name !== 'AbortError' && requestId === perhutaniOverviewRequestId) {
                        removePerhutaniLayerMap(perhutaniOverviewLayersByKph);
                        if (status) status.textContent = 'Cakupan Perhutani gagal dimuat.';
                        console.error('Gagal memuat cakupan Perhutani:', error);
                    }
                } finally {
                    if (requestId === perhutaniOverviewRequestId) {
                        perhutaniOverviewAbortController = null;
                        perhutaniOverviewPromise = null;
                    }
                }
            })();

            return perhutaniOverviewPromise;
        }

        function schedulePerhutaniLayerRefresh() {
            window.clearTimeout(perhutaniRefreshTimer);
            perhutaniRefreshTimer = window.setTimeout(() => {
                if (map.hasLayer(perhutaniLayer)) loadPerhutaniLayer(activePerhutaniKph);
            }, 250);
        }

        function fitPerhutaniSelection(layer, bkph, petak) {
            if (!layer || (!bkph && !petak)) return;
            const bounds = layer.getBounds();
            if (!bounds.isValid()) return;

            map.fitBounds(bounds, {
                padding: [48, 48],
                maxZoom: petak ? 15 : 13,
                animate: true,
            });
        }

        async function loadSelectedPerhutaniKph(kph, bkph, petak, selectionKey) {
            const requestId = ++perhutaniDetailRequestId;
            const controller = new AbortController();
            perhutaniDetailAbortController = controller;
            perhutaniLoadingFullSelection = selectionKey;
            const layer = createPerhutaniLayer();
            perhutaniDetailLayersByKph.set(kph, layer);
            const params = new URLSearchParams({
                stream: '1',
                kph,
                zoom: '12',
            });
            if (bkph) params.set('bkph', bkph);
            if (petak) params.set('petak', petak);
            const status = document.getElementById('perhutaniLoadStatus');
            if (status) {
                const selectedArea = [bkph, petak].filter(Boolean).join(' / ');
                status.textContent = selectedArea
                    ? `Memuat petak ${selectedArea}...`
                    : `Memuat seluruh petak KPH ${kph}...`;
            }

            let pendingFeatures = [];
            let featureCount = 0;
            const flushPending = () => {
                if (requestId !== perhutaniDetailRequestId || controller.signal.aborted) return;
                if (!pendingFeatures.length) return;

                layer.addData(pendingFeatures);
                pendingFeatures = [];
                updatePerhutaniKphVisibility();
            };

            try {
                const response = await fetch(`${appBasePath}/api/perhutani?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                validatePerhutaniResponse(response, 'Gagal memuat seluruh petak KPH');

                await readPerhutaniNdjson(response, feature => {
                    if (requestId !== perhutaniDetailRequestId || controller.signal.aborted) return;
                    if (feature.type !== 'Feature' || !feature.geometry || !feature.properties) {
                        throw new Error('Data petak Perhutani tidak valid.');
                    }

                    const featureKph = String(feature.properties.kph || '').trim();
                    if (featureKph !== kph) {
                        throw new Error(`Data petak yang diterima tidak sesuai dengan KPH ${kph}.`);
                    }
                    const areaId = feature.properties.id;
                    if (areaId === undefined || areaId === null) {
                        throw new Error('Identitas petak Perhutani tidak tersedia.');
                    }

                    const areaIdKey = String(areaId);
                    if (perhutaniLoadedDetailAreaIds.has(areaIdKey)) return;
                    perhutaniLoadedDetailAreaIds.add(areaIdKey);
                    pendingFeatures.push(feature);
                    featureCount++;
                    if (pendingFeatures.length >= 100) flushPending();
                }, 100);
                flushPending();

                if (requestId !== perhutaniDetailRequestId
                    || controller.signal.aborted
                    || !map.hasLayer(perhutaniLayer)
                    || activePerhutaniKph !== kph
                    || activePerhutaniBkph !== bkph
                    || activePerhutaniPetak !== petak) {
                    return;
                }

                perhutaniLoadedFullSelection = selectionKey;
                updatePerhutaniKphVisibility();
                fitPerhutaniSelection(layer, bkph, petak);
                if (status) {
                    const selectedArea = [bkph, petak].filter(Boolean).join(' / ');
                    status.textContent = selectedArea
                        ? `Petak ${selectedArea}: ${featureCount.toLocaleString('id-ID')} area ditampilkan`
                        : `Seluruh petak KPH ${kph}: ${featureCount.toLocaleString('id-ID')} area ditampilkan`;
                }
            } catch (error) {
                if (error.name !== 'AbortError' && requestId === perhutaniDetailRequestId) {
                    perhutaniLayer.removeLayer(layer);
                    perhutaniDetailLayersByKph.delete(kph);
                    perhutaniLoadedDetailAreaIds.clear();
                    perhutaniLoadedFullSelection = '';
                    if (status) status.textContent = error.message || 'Petak Perhutani gagal dimuat.';
                    console.error('Gagal memuat seluruh petak KPH:', error);
                }
            } finally {
                if (requestId === perhutaniDetailRequestId) {
                    perhutaniDetailAbortController = null;
                    perhutaniLoadingFullSelection = '';
                }
            }
        }

        function perhutaniDetailTileKey(feature) {
            const geometry = feature.geometry || {};
            const firstRing = geometry.type === 'Polygon'
                ? geometry.coordinates?.[0]
                : geometry.type === 'MultiPolygon'
                    ? geometry.coordinates?.[0]?.[0]
                    : null;
            const firstPoint = firstRing?.[0];
            if (!Array.isArray(firstPoint) || firstPoint.length < 2) return null;

            const longitude = Number(firstPoint[0]);
            const latitude = Number(firstPoint[1]);
            if (!Number.isFinite(longitude) || !Number.isFinite(latitude)) return null;

            const latitudeTile = Math.floor(latitude * 111.32);
            const tileCenterLatitude = (latitudeTile + 0.5) / 111.32;
            const longitudeTilesPerDegree = 111.32 * Math.max(
                0.1,
                Math.cos(tileCenterLatitude * Math.PI / 180)
            );
            const longitudeTile = Math.floor(longitude * longitudeTilesPerDegree);
            return `${latitudeTile}:${longitudeTile}`;
        }

        async function loadPerhutaniViewport() {
            if (!map.hasLayer(perhutaniLayer)) return;

            cancelPerhutaniDetailRequest();
            const requestId = ++perhutaniDetailRequestId;
            const controller = new AbortController();
            perhutaniDetailAbortController = controller;
            removePerhutaniLayerMap(perhutaniDetailLayersByKph);
            perhutaniLoadedDetailAreaIds.clear();
            perhutaniLoadedDetailTileKeys.clear();
            const status = document.getElementById('perhutaniLoadStatus');
            const bounds = map.getBounds();
            const params = new URLSearchParams({
                stream: '1',
                viewport: '1',
                zoom: String(map.getZoom()),
                west: String(bounds.getWest()),
                south: String(bounds.getSouth()),
                east: String(bounds.getEast()),
                north: String(bounds.getNorth()),
            });
            if (activePerhutaniKph) params.set('kph', activePerhutaniKph);
            const selectedProvinces = getSelectedPerhutaniProvinceKeys();
            const provinceKphNames = getProvinceFilteredKphNames(selectedProvinces);
            if (selectedProvinces.length && provinceKphNames.length === 0) {
                if (status) status.textContent = 'Tidak ada KPH di provinsi yang dipilih.';
                updatePerhutaniKphVisibility();
                perhutaniDetailAbortController = null;
                return;
            }
            if (selectedProvinces.length) {
                provinceKphNames.forEach(kph => params.append('kphs[]', kph));
            }

            if (status) status.textContent = 'Memuat petak yang terlihat...';

            const pendingByTile = new Map();
            const pendingAreaIds = new Set();
            let featureCount = 0;
            const flushPending = () => {
                if (requestId !== perhutaniDetailRequestId || controller.signal.aborted) return;
                if (!pendingByTile.size) return;

                const [tileKey, featuresByKph] = pendingByTile.entries().next().value;
                featuresByKph.forEach((features, kph) => {
                    if (!perhutaniDetailLayersByKph.has(kph)) {
                        perhutaniDetailLayersByKph.set(kph, createPerhutaniLayer());
                    }
                    const layer = perhutaniDetailLayersByKph.get(kph);
                    layer.addData(features);
                    features.forEach(feature => {
                        const areaId = feature.properties?.id;
                        if (areaId !== undefined && areaId !== null) {
                            const areaIdKey = String(areaId);
                            perhutaniLoadedDetailAreaIds.add(areaIdKey);
                            pendingAreaIds.delete(areaIdKey);
                        }
                    });
                });
                pendingByTile.delete(tileKey);
                perhutaniLoadedDetailTileKeys.add(tileKey);
                updatePerhutaniKphVisibility();
                if (status) {
                    status.textContent = `Detail kawasan per 1 km: ${perhutaniLoadedDetailTileKeys.size.toLocaleString('id-ID')} area ditampilkan`;
                }
            };

            try {
                const response = await fetch(`${appBasePath}/api/perhutani?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                });
                validatePerhutaniResponse(response, 'Gagal memuat petak Perhutani');

                await readPerhutaniNdjson(response, feature => {
                    if (requestId !== perhutaniDetailRequestId || controller.signal.aborted) return;
                    if (feature.type !== 'Feature' || !feature.geometry || !feature.properties) {
                        throw new Error('Data petak Perhutani tidak valid.');
                    }

                    const areaId = feature.properties.id;
                    if (areaId === undefined || areaId === null) {
                        throw new Error('Identitas petak Perhutani tidak tersedia.');
                    }
                    const areaIdKey = String(areaId);
                    if (perhutaniLoadedDetailAreaIds.has(areaIdKey) || pendingAreaIds.has(areaIdKey)) return;

                    const kph = String(feature.properties.kph || '').trim();
                    if (!kph) return;
                    const tileKey = perhutaniDetailTileKey(feature);
                    if (!tileKey) return;

                    if (!pendingByTile.has(tileKey)) pendingByTile.set(tileKey, new Map());
                    const featuresByKph = pendingByTile.get(tileKey);
                    if (!featuresByKph.has(kph)) featuresByKph.set(kph, []);
                    featuresByKph.get(kph).push(feature);
                    pendingAreaIds.add(areaIdKey);
                    featureCount++;
                    if (featureCount % 100 === 0) flushPending();
                }, 100);
                while (pendingByTile.size
                    && requestId === perhutaniDetailRequestId
                    && !controller.signal.aborted) {
                    flushPending();
                    await new Promise(resolve => requestAnimationFrame(resolve));
                }

                if (requestId !== perhutaniDetailRequestId
                    || controller.signal.aborted
                    || !map.hasLayer(perhutaniLayer)
                    || map.getZoom() < 10) {
                    return;
                }

                updatePerhutaniKphVisibility();
                if (status) {
                    status.textContent = perhutaniLoadedDetailTileKeys.size
                        ? `Detail petak bertahap per 1 km: ${perhutaniLoadedDetailTileKeys.size.toLocaleString('id-ID')} area tampil`
                        : 'Tidak ada petak di area peta ini.';
                }
            } catch (error) {
                if (error.name !== 'AbortError' && requestId === perhutaniDetailRequestId) {
                    if (status) status.textContent = error.message || 'Petak Perhutani gagal dimuat.';
                    console.error('Gagal memuat petak Perhutani:', error);
                }
            } finally {
                if (requestId === perhutaniDetailRequestId) perhutaniDetailAbortController = null;
            }
        }

        async function loadPerhutaniLayer(kph = document.getElementById('dropdownKph')?.dataset.value || '') {
            const nextKph = String(kph).trim();
            const nextBkph = String(document.getElementById('dropdownBkph')?.dataset.value || '').trim();
            const nextPetak = String(document.getElementById('dropdownPetak')?.dataset.value || '').trim();
            const selectionKey = JSON.stringify([nextKph, nextBkph, nextPetak]);
            const selectionChanged = nextKph !== activePerhutaniKph
                || nextBkph !== activePerhutaniBkph
                || nextPetak !== activePerhutaniPetak;
            activePerhutaniKph = nextKph;
            activePerhutaniBkph = nextBkph;
            activePerhutaniPetak = nextPetak;
            updatePerhutaniClickPanes();
            updatePerhutaniKphVisibility();
            if (!map.hasLayer(perhutaniLayer)) return;
            void loadPerhutaniOverview();

            if (selectionChanged) {
                cancelPerhutaniDetailRequest();
                removePerhutaniLayerMap(perhutaniDetailLayersByKph);
                perhutaniLoadedDetailAreaIds.clear();
                perhutaniLoadedDetailTileKeys.clear();
                perhutaniLoadedFullSelection = '';
            }

            if (activePerhutaniKph) {
                if (perhutaniLoadedFullSelection === selectionKey
                    || perhutaniLoadingFullSelection === selectionKey) {
                    updatePerhutaniKphVisibility();
                    return;
                }

                cancelPerhutaniDetailRequest();
                removePerhutaniLayerMap(perhutaniDetailLayersByKph);
                perhutaniLoadedDetailAreaIds.clear();
                perhutaniLoadedDetailTileKeys.clear();
                void loadSelectedPerhutaniKph(activePerhutaniKph, activePerhutaniBkph, activePerhutaniPetak, selectionKey);
                return;
            }

            if (map.getZoom() < 10) {
                cancelPerhutaniDetailRequest();
                updatePerhutaniKphVisibility();
                await loadPerhutaniOverview();
                return;
            }

            await loadPerhutaniViewport();
        }

        map.on('overlayadd', event => {
            if (event.layer === perhutaniLayer) loadPerhutaniLayer();
        });
        map.on('overlayremove', event => {
            if (event.layer === perhutaniLayer) {
                cancelPerhutaniOverviewRequest();
                cancelPerhutaniDetailRequest();
            }
        });
        map.on('click', event => {
            if (!map.hasLayer(perhutaniLayer) || suppressPerhutaniMapClick || event.layer) return;

            const target = event.originalEvent?.target;
            if (target instanceof Element && target.closest('.leaflet-control')) return;

            if (map.getZoom() < 10) {
                L.popup()
                    .setLatLng(event.latlng)
                    .setContent('Perbesar peta hingga level 10 untuk melihat nomor dan detail petak.')
                    .openOn(map);
                return;
            }

            const popup = L.popup()
                .setLatLng(event.latlng)
                .setContent('Memeriksa petak...')
                .openOn(map);
            fetchPerhutaniAreaAtPoint(event.latlng)
                .then(feature => {
                    if (!map.hasLayer(perhutaniLayer) || !map.hasLayer(popup)) return;
                    popup.setContent(feature
                        ? perhutaniPopupContent(feature.properties || {})
                        : 'Tidak ditemukan petak di titik ini. Klik bagian dalam batas petak.');
                })
                .catch(error => {
                    console.error('Gagal mengidentifikasi petak Perhutani:', error);
                    if (map.hasLayer(popup)) {
                        popup.setContent(escapeHtml(error.message || 'Detail petak gagal dimuat.'));
                    }
                });
        });
        loadPerhutaniLayer();

        function applyHotspotFilters() {
            const periode = document.getElementById('dropdownPeriode')?.dataset.value || '24';
            const provinces = getSelectedHotspotProvinceKeys();
            const kabupaten = document.getElementById('dropdownKabupaten')?.dataset.value || '';
            const selectedStatuses = Array.from(document.querySelectorAll('.filterStatus:checked'), checkbox => checkbox.value);
            const selectedSatellites = Array.from(document.querySelectorAll('.filterSatelit:checked'), checkbox => checkbox.value);
            const fromValue = document.getElementById('filterTanggalDari')?.value;
            const untilValue = document.getElementById('filterTanggalSampai')?.value;
            const fromTime = fromValue ? new Date(`${fromValue}T00:00:00`).getTime() : null;
            const untilTime = untilValue ? new Date(`${untilValue}T23:59:59.999`).getTime() : null;
            const periodStart = Date.now() - (Number(periode) || 24) * 60 * 60 * 1000;

            const filteredHotspots = Array.from(hotspotsById.values()).filter(hotspot => {
                const hotspotProvince = getHotspotProvince(hotspot);
                if (!activeProvinceKeys.includes(hotspotProvince)) return false;
                if (provinces.length && !provinces.includes(hotspotProvince)) return false;
                if (focusedHotspotId) return String(hotspot.id) === focusedHotspotId;

                const detectedAt = new Date(hotspot.detected_at).getTime();
                if (!Number.isFinite(detectedAt)) return false;

                if (periode === 'custom') {
                    if (fromTime !== null && detectedAt < fromTime) return false;
                    if (untilTime !== null && detectedAt > untilTime) return false;
                } else if (detectedAt < periodStart) {
                    return false;
                }

                if (kabupaten && normalizeKabupaten(hotspot.kabupaten) !== normalizeKabupaten(kabupaten)) return false;
                if (selectedStatuses.length && !selectedStatuses.includes(hotspot.status)) return false;
                if (selectedSatellites.length && !hasSelectedSatellite(hotspot.satellite, selectedSatellites)) return false;

                return true;
            });

            const displayHotspots = groupHotspotObservations(filteredHotspots);
            renderHotspots(displayHotspots);
            const totalEl = document.getElementById('totalCount');
            if (totalEl) totalEl.textContent = displayHotspots.length.toLocaleString('id-ID');
        }

        function applyCachedHotspotsImmediately() {
            if (focusedHotspotId) return false;

            const selectedProvinces = getSelectedHotspotProvinceKeys();
            const selectedPeriod = document.getElementById('dropdownPeriode')?.dataset.value || '24';
            const requestPeriod = selectedPeriod === '24' && !periodFilterManuallySelected
                ? '48'
                : selectedPeriod;
            const fromDate = selectedPeriod === 'custom'
                ? document.getElementById('filterTanggalDari')?.value || ''
                : '';
            const untilDate = selectedPeriod === 'custom'
                ? document.getElementById('filterTanggalSampai')?.value || ''
                : '';
            const cacheKey = `history:|${requestPeriod}|${fromDate}|${untilDate}`;
            const cachedResponse = hotspotDatasetCache.get(cacheKey)
                || (selectedPeriod !== 'custom' ? hotspotDatasetCache.get('history:|48||') : null);
            if (!cachedResponse) return false;

            hotspotsById.clear();
            (cachedResponse.data || []).forEach(hotspot => hotspotsById.set(String(hotspot.id), hotspot));
            expandPeriodForProvince(selectedProvinces);
            applyHotspotFilters();

            return true;
        }

        function fetchHotspotDataset(datasetKey, query, forceRefresh = false) {
            if (!forceRefresh && hotspotDatasetCache.has(datasetKey)) {
                return Promise.resolve(hotspotDatasetCache.get(datasetKey));
            }
            if (!forceRefresh && hotspotDatasetRequests.has(datasetKey)) {
                return hotspotDatasetRequests.get(datasetKey);
            }

            const datasetRequestId = (hotspotDatasetRequestIds.get(datasetKey) || 0) + 1;
            hotspotDatasetRequestIds.set(datasetKey, datasetRequestId);
            const request = fetch(`${appBasePath}/api/hotspots?${query}`)
                .then(response => {
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    return response.json();
                })
                .then(response => {
                    if (!Array.isArray(response.data)) {
                        throw new Error('Respons data hotspot tidak valid.');
                    }
                    if (hotspotDatasetRequestIds.get(datasetKey) === datasetRequestId) {
                        hotspotDatasetCache.set(datasetKey, response);
                    }
                    return response;
                })
                .finally(() => {
                    if (hotspotDatasetRequestIds.get(datasetKey) === datasetRequestId) {
                        hotspotDatasetRequests.delete(datasetKey);
                    }
                });

            hotspotDatasetRequests.set(datasetKey, request);
            return request;
        }

        function loadInitialHotspots(forceRefresh = false) {
            const requestId = ++hotspotLoadRequestId;
            const showLoading = !hotspotLoadAttempted;
            hotspotLoadAttempted = true;
            if (showLoading) setLoadingState(true, 'Memuat data...');
            const selectedProvinces = focusedHotspotId ? [] : getSelectedHotspotProvinceKeys();
            const selectedPeriod = document.getElementById('dropdownPeriode')?.dataset.value || '24';
            const requestPeriod = selectedPeriod === '24'
                && !periodFilterManuallySelected
                ? '48'
                : selectedPeriod;
            const fromDate = selectedPeriod === 'custom'
                ? document.getElementById('filterTanggalDari')?.value || ''
                : '';
            const untilDate = selectedPeriod === 'custom'
                ? document.getElementById('filterTanggalSampai')?.value || ''
                : '';
            const datasetKey = focusedHotspotId
                ? `hotspot:${focusedHotspotId}`
                : `history:${selectedProvinces.join(',')}|${requestPeriod}|${fromDate}|${untilDate}`;
            const params = new URLSearchParams({ limit: focusedHotspotId ? '1' : '1000' });
            if (focusedHotspotId) {
                params.set('hotspot', focusedHotspotId);
            } else {
                params.set('periode', requestPeriod);
                if (fromDate) params.set('tanggal_dari', fromDate);
                if (untilDate) params.set('tanggal_sampai', untilDate);
                selectedProvinces.forEach(province => params.append('provinsi[]', province));
            }
            const hotspotQuery = params.toString();
            fetchHotspotDataset(datasetKey, hotspotQuery, forceRefresh)
                .then(response => {
                    if (requestId !== hotspotLoadRequestId) return;
                    const snapshot = response.snapshot || {};
                    if (!focusedHotspotId) hotspotsById.clear();
                    (response.data || []).forEach(hotspot => hotspotsById.set(String(hotspot.id), hotspot));
                    latestDetectedAt = snapshot.updated_at ? new Date(snapshot.updated_at) : null;
                    updateFetchTime(snapshot.fetch_updated_at);
                    updateSavedTime(snapshot.updated_at);
                    expandPeriodForProvince(getSelectedHotspotProvinceKeys());
                    applyHotspotFilters();
                    if (focusedHotspotId) {
                        const selectedMarker = markerLayer.getLayers()
                            .find(marker => marker.hotspotId === focusedHotspotId);
                        if (selectedMarker) {
                            setFilterPanel(false);
                            const targetZoom = 12;
                            const targetCenter = selectedMarker.getLatLng();
                            if (map.getCenter().distanceTo(targetCenter) < 1 && map.getZoom() >= targetZoom) {
                                selectedMarker.openPopup();
                            } else {
                                map.once('moveend', () => selectedMarker.openPopup());
                                map.flyTo(targetCenter, targetZoom, {
                                    animate: true,
                                    duration: 1.2,
                                    easeLinearity: 0.25,
                                });
                            }
                            document.getElementById('hotspotFocusLabel').textContent = `Menampilkan hotspot #${focusedHotspotId}`;
                            document.getElementById('hotspotFocusBanner').hidden = false;
                        }
                    }
                })
                .catch(err => console.error('Gagal ambil data:', err))
                .finally(() => {
                    if (showLoading && requestId === hotspotLoadRequestId) setLoadingState(false);
                });
        }

        const btnShowFilter = document.getElementById('btnShowFilter');
        const btnHideFilter = document.getElementById('btnHideFilter');

        function setFilterPanel(open) {
            if (!filterPanel) return;
            if (open) {
                filterPanel.scrollTop = 0;
                filterPanel.classList.remove('collapsed');
                document.body.classList.remove('map-controls-idle');
                btnShowFilter?.classList.remove('visible');
            } else {
                filterPanel.classList.add('collapsed');
                setTimeout(() => btnShowFilter?.classList.add('visible'), 220);
            }
        }

        const mapControlsIdleDelay = 5000;
        let mapControlsIdleTimer;

        function hideMapControlsWhenIdle() {
            const openDropdown = document.querySelector('.dropdown.open');
            const portalMenu = document.querySelector('.dropdown-menu.portal-open');
            const activeElement = document.activeElement;
            const isFilterInteractionActive = !!(
                (filterPanel && !filterPanel.classList.contains('collapsed'))
                || openDropdown
                || (portalMenu && (portalMenu.contains(activeElement) || openDropdown))
                || (activeElement && (
                    document.querySelector('.header')?.contains(activeElement)
                    || filterPanel?.contains(activeElement)
                ))
            );

            if (isFilterInteractionActive) {
                mapControlsIdleTimer = window.setTimeout(hideMapControlsWhenIdle, mapControlsIdleDelay);
                return;
            }

            setFilterPanel(false);
            document.body.classList.add('map-controls-idle');
        }

        function showMapControlsAndResetIdleTimer() {
            document.body.classList.remove('map-controls-idle');
            window.clearTimeout(mapControlsIdleTimer);
            mapControlsIdleTimer = window.setTimeout(hideMapControlsWhenIdle, mapControlsIdleDelay);
        }

        ['pointermove', 'pointerdown', 'touchstart', 'keydown', 'wheel'].forEach(eventName => {
            document.addEventListener(eventName, showMapControlsAndResetIdleTimer, { passive: eventName !== 'keydown' });
        });
        document.addEventListener('focusin', showMapControlsAndResetIdleTimer);
        document.addEventListener('focusout', showMapControlsAndResetIdleTimer);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) showMapControlsAndResetIdleTimer();
        });
        showMapControlsAndResetIdleTimer();

        btnShowFilter?.addEventListener('click', function (e) {
            e.stopPropagation();
            setFilterPanel(true);
        });
        btnHideFilter?.addEventListener('click', function (e) {
            e.stopPropagation();
            setFilterPanel(false);
        });

        document.addEventListener('click', event => {
            if (!filterPanel || filterPanel.classList.contains('collapsed')) return;

            const target = event.target;
            const clickInsidePanel = filterPanel.contains(target);
            const clickInsideDropdown = target instanceof Element
                && target.closest('.dropdown-menu.portal-open');

            if (!clickInsidePanel && !clickInsideDropdown) setFilterPanel(false);
        }, true);

        function resetFilter() {
            const periodeWrap = document.getElementById('dropdownPeriode');
            const periodeLabel = document.getElementById('labelPeriode');
            if (periodeWrap && periodeLabel) {
                periodeWrap.dataset.value = '24';
                periodeLabel.textContent = '24 Jam Terakhir';
                periodeWrap.querySelectorAll('.dropdown-item').forEach(i => {
                    i.classList.toggle('selected', i.dataset.value === '24');
                });
            }
            const kabWrap = document.getElementById('dropdownKabupaten');
            const kabLabel = document.getElementById('labelKabupaten');
            if (kabWrap && kabLabel) {
                kabWrap.dataset.value = '';
                kabLabel.textContent = 'Semua Kabupaten/Kota';
                kabWrap.querySelectorAll('.dropdown-item').forEach(i => {
                    i.classList.toggle('selected', i.dataset.value === '');
                    i.dataset.scopeHidden = 'false';
                    i.style.display = '';
                });
                const searchInput = kabWrap.querySelector('.dropdown-search');
                if (searchInput) searchInput.value = '';
                const emptyState = kabWrap.querySelector('.dropdown-empty');
                if (emptyState) emptyState.hidden = true;
            }
            selectedKabupaten = '';
            setProvinceSelection('dropdownProvinsi', 'labelProvinsi', []);
            updateKabupatenOptions([]);
            updateKphOptions([]);
            resetPerhutaniFilterCascade();
            setDropdownSelection('dropdownKph', 'labelKph', '');
            focusKph('');
            if (map.hasLayer(perhutaniLayer)) loadPerhutaniLayer('');
            const dariEl = document.getElementById('filterTanggalDari');
            const sampaiEl = document.getElementById('filterTanggalSampai');
            if (dariEl) dariEl.value = '';
            if (sampaiEl) sampaiEl.value = '';
            const customGroup = document.getElementById('customDateGroup');
            if (customGroup) customGroup.style.display = 'none';

            document.querySelectorAll('.filterStatus, .filterSatelit').forEach(cb => {
                cb.checked = true;
                cb.closest('.chip')?.classList.add('checked');
            });
            focusKabupaten('');
            loadInitialHotspots();
        }

        document.getElementById('btnReset')?.addEventListener('click', resetFilter);
        document.getElementById('filterTanggalDari')?.addEventListener('change', () => {
            applyCachedHotspotsImmediately();
            loadInitialHotspots();
        });
        document.getElementById('filterTanggalSampai')?.addEventListener('change', () => {
            applyCachedHotspotsImmediately();
            loadInitialHotspots();
        });

        const dashboardNavigationLink = document.querySelector('.nav a[href$="/dashboard"]');
        dashboardNavigationLink?.addEventListener('click', () => {
            window.closeMapWebSockets();
            window.Echo?.disconnect();
        });

        window.Echo?.channel('hotspots').listen('.hotspot.created', hotspot => {
            const allProvinceDataset = Array.from(hotspotDatasetCache.entries())
                .find(([datasetKey]) => datasetKey.startsWith('history:|'));
            if (allProvinceDataset) {
                const historyDataset = allProvinceDataset[1];
                historyDataset.data = [
                    hotspot,
                    ...historyDataset.data.filter(item => String(item.id) !== String(hotspot.id)),
                ].slice(0, 1000);
            }
            const hotspotProvince = getHotspotProvince(hotspot);
            hotspotDatasetCache.forEach((dataset, datasetKey) => {
                if (!datasetKey.startsWith('history:')) return;
                const provinceScope = datasetKey.slice('history:'.length).split('|', 1)[0];
                const provinces = provinceScope.split(',').filter(Boolean);
                if (provinces.length && !provinces.includes(hotspotProvince)) return;
                dataset.data = [
                    hotspot,
                    ...dataset.data.filter(item => String(item.id) !== String(hotspot.id)),
                ].slice(0, 1000);
            });

            hotspotsById.set(String(hotspot.id), hotspot);
            const detectedAt = hotspot.detected_at ? new Date(hotspot.detected_at) : null;
            if (detectedAt && (!latestDetectedAt || detectedAt > latestDetectedAt)) {
                latestDetectedAt = detectedAt;
                updateSavedTime(hotspot.detected_at);
            }
            applyHotspotFilters();
        });

        loadInitialHotspots();
        refreshHeaderTimes();
        window.setInterval(refreshHeaderTimes, 60 * 1000);
        loadKabupatenBoundaries();
        window.addEventListener('load', () => setTimeout(() => map.invalidateSize(), 200));
    });
</script>

</body>
</html>