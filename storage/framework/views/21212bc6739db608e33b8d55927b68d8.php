<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem</title>
    <?php echo $__env->make('components.favicon', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('components.page-transition-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <style>
        :root {
            color-scheme: light;
            --ink: #1d3029;
            --muted: #64756d;
            --green: #1d5945;
            --border: #e2ebe5;
            --surface: #fff;
            --shadow: 0 8px 26px rgba(24, 55, 41, .055);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            background: #f3f6f3;
            color: var(--ink);
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .header {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
            padding: 14px clamp(18px, 3vw, 42px);
            color: #fff;
            background: linear-gradient(115deg, #173b32 0%, #205844 58%, #28624d 100%);
            box-shadow: 0 8px 24px rgba(16, 48, 37, .16);
        }
        .brand-logo {
            display: block;
            width: 212px;
            height: auto;
            padding: 6px 8px;
            border: 1px solid rgba(255,255,255,.48);
            border-radius: 10px;
            background: rgba(235, 243, 231, .94);
        }
        .nav {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 4px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 12px;
            background: rgba(255,255,255,.10);
        }
        .nav a, .nav button {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 8px 13px;
            border: 0;
            border-radius: 9px;
            color: rgba(255,255,255,.9);
            background: transparent;
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }
        .nav a:hover, .nav button:hover { background: rgba(255,255,255,.13); color: #fff; }
        .nav a.active { color: #1d4939; background: #f7faf6; }
        .nav form { display: flex; }
        .settings-nav-link { gap: 7px; }
        .settings-nav-link svg { flex: 0 0 auto; }
        .settings-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 18px;
            padding: 5px;
            border: 1px solid #e0e9e3;
            border-radius: 12px;
            background: #eaf0eb;
        }
        .settings-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 40px;
            padding: 0 16px;
            border: 0;
            border-radius: 9px;
            color: #5b6d62;
            background: transparent;
            font: inherit;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
        }
        .settings-tab[aria-selected="true"] {
            color: #17593e;
            background: #fff;
            box-shadow: 0 2px 8px rgba(20, 50, 34, .1);
        }
        .settings-tab:focus-visible,
        .kph-management-trigger:focus-visible {
            outline: 3px solid rgba(37, 132, 87, .3);
            outline-offset: 2px;
        }
        .settings-tab-panel[hidden] { display: none; }
        .kph-management-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px;
        }
        .kph-management-card .section-heading { margin: 0; }
        .kph-management-count {
            margin-top: 12px;
            color: #587064;
            font-size: 12px;
        }
        .kph-management-count strong {
            margin-right: 5px;
            color: #1b6848;
            font-size: 20px;
        }
        .kph-management-trigger { flex: 0 0 auto; }
        .container { width: min(1120px, calc(100% - 32px)); margin: 34px auto; }
        .page-heading { margin-bottom: 22px; }
        .eyebrow {
            margin-bottom: 8px;
            color: #39775b;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        h1 { margin-bottom: 8px; color: #20372d; font-size: clamp(24px, 3vw, 32px); letter-spacing: -.5px; }
        .page-heading p, .section-description { color: var(--muted); font-size: 13px; line-height: 1.65; }
        .notice {
            margin-bottom: 18px;
            padding: 12px 15px;
            border: 1px solid #b9dfc8;
            border-radius: 12px;
            color: #175c3d;
            background: #effaf3;
            font-size: 13px;
            font-weight: 650;
        }
        .validation-errors {
            margin-bottom: 18px;
            padding: 12px 15px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            color: #991b1b;
            background: #fff1f2;
            font-size: 13px;
        }
        .settings-card {
            margin-bottom: 18px;
            padding: clamp(18px, 3vw, 26px);
            border: 1px solid var(--border);
            border-radius: 18px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .section-heading {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 18px;
        }
        .section-icon {
            display: grid;
            width: 40px;
            height: 40px;
            flex: 0 0 40px;
            place-items: center;
            border-radius: 12px;
            color: #1e6b4c;
            background: #eaf5ee;
        }
        .section-icon svg { width: 20px; height: 20px; }
        h2 { margin: 1px 0 4px; color: #20372d; font-size: 16px; }
        .settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .region-picker-card {
            min-width: 0;
            padding: 17px;
            border: 1px solid #e3ebe5;
            border-radius: 14px;
            background: #fbfdfb;
        }
        .region-picker-card h3 { margin-bottom: 5px; color: #243a30; font-size: 14px; }
        .region-picker-card > p { min-height: 34px; color: #78877e; font-size: 11px; line-height: 1.5; }
        .province-picker {
            margin-top: 13px;
            border: 1px solid #dce7df;
            border-radius: 11px;
            background: #fff;
        }
        .province-picker summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 44px;
            padding: 0 12px;
            color: #294438;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            list-style: none;
        }
        .province-picker summary::-webkit-details-marker { display: none; }
        .province-picker summary::after {
            width: 7px;
            height: 7px;
            margin: -4px 2px 0 0;
            border-right: 1.5px solid #6b8174;
            border-bottom: 1.5px solid #6b8174;
            content: '';
            transform: rotate(45deg);
            transition: transform .18s;
        }
        .province-picker[open] summary { border-bottom: 1px solid #e5ece7; }
        .province-picker[open] summary::after { margin-top: 4px; transform: rotate(225deg); }
        .selected-count { margin-left: auto; color: #347454; font-size: 11px; font-weight: 650; }
        .province-picker-content { padding: 11px; }
        .picker-tools { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: 7px; margin-bottom: 9px; }
        .province-search {
            width: 100%;
            min-width: 0;
            height: 34px;
            padding: 0 9px;
            border: 1px solid #dce7df;
            border-radius: 8px;
            color: #263b30;
            background: #fff;
            font: inherit;
            font-size: 11px;
        }
        .province-search:focus { border-color: #48916a; outline: 3px solid rgba(69,132,94,.14); }
        .picker-action {
            min-height: 32px;
            padding: 0 8px;
            border: 1px solid #dce7df;
            border-radius: 8px;
            color: #356047;
            background: #f7faf7;
            font: inherit;
            font-size: 10px;
            font-weight: 700;
            cursor: pointer;
        }
        .picker-action:hover { border-color: #b7d5c1; background: #eff7f1; }
        .province-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 3px 8px;
            max-height: 220px;
            overflow-y: auto;
        }
        .province-option {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            min-height: 31px;
            padding: 4px 6px;
            border-radius: 7px;
            color: #40574a;
            font-size: 11px;
            cursor: pointer;
        }
        .province-option:hover { background: #f1f7f2; }
        .province-option[hidden] { display: none; }
        .province-option input { width: 15px; height: 15px; flex: 0 0 auto; accent-color: #2e7657; }
        .sr-only {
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
        .settings-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .settings-actions p { max-width: 680px; color: #6a7a71; font-size: 11px; line-height: 1.6; }
        .save-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 44px;
            padding: 0 18px;
            border: 1px solid #12634e;
            border-radius: 11px;
            color: #fff;
            background: linear-gradient(135deg, #08614e, #08745c);
            box-shadow: 0 4px 10px rgba(8, 97, 78, .12);
            font: inherit;
            font-size: 13px;
            font-weight: 750;
            cursor: pointer;
        }
        .save-button:hover { background: linear-gradient(135deg, #075640, #08614e); }
        .header-time-setting {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            padding: 14px 16px;
            border: 1px solid #e3ebe5;
            border-radius: 14px;
            background: #fbfdfb;
            cursor: pointer;
        }
        .header-time-setting-copy { display: grid; gap: 4px; min-width: 0; }
        .header-time-setting-copy strong { color: #294438; font-size: 13px; }
        .header-time-setting-copy small {
            color: #718078;
            font-size: 11px;
            line-height: 1.5;
        }
        .header-time-setting input {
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
        .header-time-switch {
            position: relative;
            width: 48px;
            height: 28px;
            flex: 0 0 48px;
            border-radius: 999px;
            background: #cbd5cf;
            transition: background .18s;
        }
        .header-time-switch::after {
            position: absolute;
            top: 3px;
            left: 3px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 1px 3px rgba(20, 45, 32, .2);
            content: '';
            transition: transform .18s;
        }
        .header-time-setting input:checked + .header-time-switch { background: #288257; }
        .header-time-setting input:checked + .header-time-switch::after { transform: translateX(20px); }
        .header-time-setting input:focus-visible + .header-time-switch {
            outline: 3px solid rgba(37, 132, 87, .3);
            outline-offset: 3px;
        }
        .header-time-setting:has(input:disabled) { cursor: not-allowed; opacity: .65; }
        .header-time-setting-status {
            margin-top: 10px;
            color: #587064;
            font-size: 11px;
            line-height: 1.5;
        }
        @media (max-width: 680px) {
            .header { position: static; align-items: flex-start; }
            .brand-logo { width: 174px; }
            .nav { width: 100%; justify-content: space-between; flex-wrap: wrap; }
            .nav a, .nav button { padding: 7px 9px; font-size: 11px; }
            .settings-tab { flex: 1 1 0; padding: 0 10px; }
            .kph-management-card { align-items: stretch; flex-direction: column; }
            .kph-management-trigger { width: 100%; }
            .settings-grid { grid-template-columns: 1fr; }
            .province-options { grid-template-columns: 1fr; }
            .container { margin-top: 22px; }
            .header-time-setting { align-items: flex-start; padding: 13px; }
        }
    </style>
    <?php echo $__env->make('components.responsive-ui-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('components.header-time-visibility', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>
<header class="header">
    <a href="<?php echo e(route('peta')); ?>" aria-label="Kembali ke peta">
        <img class="brand-logo" src="<?php echo e(asset('images/pakawan-perhutani-logo.png')); ?>" alt="PAKAWAN dan Perhutani">
    </a>
    <nav class="nav" aria-label="Navigasi utama">
        <a href="<?php echo e(route('peta')); ?>">Peta</a>
        <a href="<?php echo e(route('dashboard')); ?>">Dashboard</a>
        <?php echo $__env->make('components.settings-nav-link', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="POST" action="<?php echo e(route('logout')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit">Keluar</button>
        </form>
    </nav>
</header>

<main class="container">
    <div class="page-heading">
        <div class="eyebrow">Pengaturan Sistem</div>
        <h1>Pengaturan Sistem</h1>
        <p>Atur monitoring wilayah dan kelola data kawasan Perhutani dari satu halaman.</p>
    </div>

    <?php if(session('status')): ?>
        <div class="notice" role="status"><?php echo e(session('status')); ?></div>
    <?php endif; ?>
    <?php if($errors->any()): ?>
        <div class="validation-errors" role="alert">
            <strong>Pengaturan belum tersimpan.</strong>
            <ul>
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="settings-card" aria-labelledby="header-time-setting-heading">
        <div class="section-heading">
            <div class="section-icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                </svg>
            </div>
            <div>
                <h2 id="header-time-setting-heading">Informasi waktu pada header</h2>
                <p class="section-description">Atur tampilan waktu pembaruan data satelit dan deteksi hotspot pada halaman Peta dan Dashboard.</p>
            </div>
        </div>
        <label class="header-time-setting">
            <span class="header-time-setting-copy">
                <strong>Tampilkan informasi waktu</strong>
                <small>Preferensi ini berlaku untuk browser dan perangkat ini saja.</small>
            </span>
            <input id="headerTimesVisibilityToggle" type="checkbox" role="switch" aria-label="Tampilkan informasi waktu pada header" aria-describedby="headerTimeSettingStatus" checked>
            <span class="header-time-switch" aria-hidden="true"></span>
        </label>
        <p class="header-time-setting-status" id="headerTimeSettingStatus" role="status" aria-live="polite">
            Informasi waktu ditampilkan pada halaman Peta dan Dashboard.
        </p>
    </section>

    <div class="settings-tabs" role="tablist" aria-label="Bagian pengaturan">
        <button class="settings-tab" id="monitoringTab" type="button" role="tab" aria-selected="true" aria-controls="monitoringSettingsPanel" data-settings-tab>
            <span aria-hidden="true">01</span>
            Monitoring
        </button>
        <button class="settings-tab" id="kphTab" type="button" role="tab" aria-selected="false" aria-controls="kphSettingsPanel" data-settings-tab tabindex="-1">
            <span aria-hidden="true">02</span>
            Kelola KPH
        </button>
    </div>

    <?php
        $selectedMonitoring = old('monitoring', collect($regions)->filter(fn ($region) => $region['monitoring_enabled'])->keys()->all());
        $selectedTelegram = old('telegram', collect($regions)->filter(fn ($region) => $region['telegram_enabled'])->keys()->all());
        $sortedRegions = collect($regions)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
    ?>

    <section class="settings-tab-panel" id="monitoringSettingsPanel" role="tabpanel" aria-labelledby="monitoringTab" data-settings-panel>
        <form method="POST" action="<?php echo e(route('monitoring.settings.update')); ?>">
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <section class="settings-card" aria-labelledby="monitoring-heading">
            <div class="section-heading">
                <div class="section-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20V6.5Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v13.5M15 6.5V20"/>
                    </svg>
                </div>
                <div>
                    <h2 id="monitoring-heading">Cakupan peta dan dashboard</h2>
                    <p class="section-description">Hotspot dari seluruh Indonesia tetap dikumpulkan. Provinsi nonaktif disembunyikan dari peta, dashboard, dan ekspor; datanya tetap tersimpan.</p>
                </div>
            </div>

            <div class="settings-grid">
                <?php $__currentLoopData = [
                    [
                        'title' => 'Provinsi yang dipantau',
                        'description' => 'Hotspot ditampilkan di peta dan dashboard setelah pengaturan disimpan.',
                        'input' => 'monitoring[]',
                        'selected' => $selectedMonitoring,
                        'search' => 'Cari provinsi monitoring...',
                        'search_label' => 'Cari provinsi yang dipantau',
                    ],
                    [
                        'title' => 'Notifikasi Telegram',
                        'description' => 'Pilih provinsi yang mengirim alert hotspot.',
                        'input' => 'telegram[]',
                        'selected' => $selectedTelegram,
                        'search' => 'Cari provinsi notifikasi...',
                        'search_label' => 'Cari provinsi notifikasi Telegram',
                    ],
                ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $picker): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <article class="region-picker-card" data-province-picker>
                        <h3><?php echo e($picker['title']); ?></h3>
                        <p><?php echo e($picker['description']); ?></p>
                        <details class="province-picker">
                            <summary>
                                <span>Pilih provinsi</span>
                                <span class="selected-count" data-selected-count><?php echo e(count($picker['selected'])); ?> dipilih</span>
                            </summary>
                            <div class="province-picker-content">
                                <div class="picker-tools">
                                    <label>
                                        <span class="sr-only"><?php echo e($picker['search_label']); ?></span>
                                        <input class="province-search" type="search" placeholder="<?php echo e($picker['search']); ?>" autocomplete="off">
                                    </label>
                                    <button class="picker-action" type="button" data-select-visible>Pilih hasil</button>
                                    <button class="picker-action" type="button" data-clear-all>Kosongkan</button>
                                </div>
                                <div class="province-options" role="group" aria-label="<?php echo e($picker['title']); ?>">
                                    <?php $__currentLoopData = $sortedRegions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $region): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <label class="province-option">
                                            <input type="checkbox" name="<?php echo e($picker['input']); ?>" value="<?php echo e($key); ?>" <?php if(in_array($key, $picker['selected'], true)): echo 'checked'; endif; ?>>
                                            <span><?php echo e($region['name']); ?></span>
                                        </label>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </div>
                        </details>
                    </article>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </section>

        <section class="settings-card settings-actions">
            <p>Data lama tidak dihapus saat cakupan berubah. Notifikasi Telegram tetap memerlukan konfigurasi token bot dan chat ID pada file <code>.env</code>.</p>
            <button class="save-button" type="submit">
                <svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                Simpan Pengaturan
            </button>
        </section>
        </form>
    </section>

    <section class="settings-card kph-management-card settings-tab-panel" id="kphSettingsPanel" role="tabpanel" aria-labelledby="kphTab" data-settings-panel hidden>
        <div>
            <div class="section-heading">
                <div class="section-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 20h18M5 20V8l7-4 7 4v12M9 20v-6h6v6"/>
                    </svg>
                </div>
                <div>
                    <h2>Kelola Kawasan Perhutani</h2>
                    <p class="section-description">Tambah KPH baru, perbarui petak dari file KMZ, atau hapus data KPH yang tidak digunakan.</p>
                    <p class="kph-management-count"><strong><?php echo e($kphOptions->count()); ?></strong>KPH tersimpan</p>
                </div>
            </div>
        </div>
        <button class="save-button kph-management-trigger" type="button" data-open-perhutani-upload aria-haspopup="dialog" aria-controls="perhutaniUploadDialog">
            Kelola Data KPH
        </button>
    </section>
</main>
<?php echo $__env->make('components.perhutani-upload-modal', ['kphOptions' => $kphOptions], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<script>
    (() => {
        const toggle = document.getElementById('headerTimesVisibilityToggle');
        const status = document.getElementById('headerTimeSettingStatus');
        const preferenceKey = 'monitoring-kebakaran.header-times-visible';

        if (!toggle || !status) return;

        try {
            toggle.checked = localStorage.getItem(preferenceKey) !== 'false';
        } catch (error) {
            toggle.disabled = true;
            status.textContent = 'Browser tidak mengizinkan preferensi ini dibaca atau disimpan.';
            console.error('Preferensi tampilan waktu tidak dapat dibaca.', error);
            return;
        }

        const updateStatus = () => {
            document.documentElement.classList.toggle('hide-header-times', !toggle.checked);
            status.textContent = toggle.checked
                ? 'Informasi waktu ditampilkan pada halaman Peta dan Dashboard.'
                : 'Informasi waktu disembunyikan pada halaman Peta dan Dashboard.';
        };

        updateStatus();
        toggle.addEventListener('change', () => {
            try {
                localStorage.setItem(preferenceKey, String(toggle.checked));
            } catch (error) {
                toggle.checked = !toggle.checked;
                status.textContent = 'Preferensi gagal disimpan di browser ini.';
                console.error('Preferensi tampilan waktu gagal disimpan.', error);
                return;
            }

            updateStatus();
        });
    })();
</script>
<script>
    const settingsTabs = Array.from(document.querySelectorAll('[data-settings-tab]'));
    const settingsPanels = Array.from(document.querySelectorAll('[data-settings-panel]'));

    settingsTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const activePanelId = tab.getAttribute('aria-controls');

            settingsTabs.forEach(item => {
                const active = item === tab;
                item.setAttribute('aria-selected', String(active));
                item.tabIndex = active ? 0 : -1;
            });
            settingsPanels.forEach(panel => {
                panel.hidden = panel.id !== activePanelId;
            });
        });
    });

    document.querySelectorAll('[data-province-picker]').forEach(picker => {
        const search = picker.querySelector('.province-search');
        const options = Array.from(picker.querySelectorAll('.province-option'));
        const countLabel = picker.querySelector('[data-selected-count]');

        const updatePicker = () => {
            const query = search.value.trim().toLowerCase();
            let selectedCount = 0;

            options.forEach(option => {
                const checkbox = option.querySelector('input');
                const provinceName = option.querySelector('span').textContent.trim().toLowerCase();
                option.hidden = query !== '' && !provinceName.includes(query);
                if (checkbox.checked) selectedCount++;
            });

            countLabel.textContent = `${selectedCount} dipilih`;
        };

        search.addEventListener('input', updatePicker);
        picker.querySelector('[data-select-visible]').addEventListener('click', () => {
            options.filter(option => !option.hidden).forEach(option => {
                option.querySelector('input').checked = true;
            });
            updatePicker();
        });
        picker.querySelector('[data-clear-all]').addEventListener('click', () => {
            options.forEach(option => {
                option.querySelector('input').checked = false;
            });
            updatePicker();
        });
        options.forEach(option => option.querySelector('input').addEventListener('change', updatePicker));
        updatePicker();
    });
</script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views\monitoring-settings.blade.php ENDPATH**/ ?>