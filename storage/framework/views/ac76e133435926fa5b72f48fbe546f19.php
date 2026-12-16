<?php
    $appBasePath = rtrim(request()->getBaseUrl(), '/');
    $satelliteDisplayMap = [
        'AQUA' => 'Aqua',
        'TERRA' => 'Terra',
        'N' => 'Suomi NPP',
        'NPP' => 'Suomi NPP',
        'SNPP' => 'Suomi NPP',
        'N20' => 'NOAA-20',
        'NOAA20' => 'NOAA-20',
        'NOAA-20' => 'NOAA-20',
        'N21' => 'NOAA-21',
        'NOAA21' => 'NOAA-21',
        'NOAA-21' => 'NOAA-21',
        'MODIS_NRT' => 'MODIS',
        'VIIRS_SNPP_NRT' => 'VIIRS Suomi NPP',
        'VIIRS_NOAA20_NRT' => 'VIIRS NOAA-20',
        'VIIRS_NOAA21_NRT' => 'VIIRS NOAA-21',
        'HIMAWARI-9' => 'Himawari-9',
    ];
    $satelliteDisplay = collect(\App\Models\Hotspot::satelliteNames($hotspot->satellite))
        ->map(fn ($satellite) => $satelliteDisplayMap[strtoupper($satellite)] ?? $satellite)
        ->implode(', ') ?: '-';
    $gmapUrl = 'https://www.google.com/maps/search/?api=1&query=' . $hotspot->latitude . ',' . $hotspot->longitude;
    $displayValue = fn ($value) => filled($value) && trim((string) $value) !== '-'
        ? $value
        : 'Tidak tersedia';
    $displayConfidence = filled($hotspot->confidence)
        ? $hotspot->confidence . '%'
        : 'Tidak tersedia';
    $displayBrightness = filled($hotspot->brightness)
        ? $hotspot->brightness . ' K'
        : 'Tidak tersedia';
    $displayFrp = filled($hotspot->frp)
        ? $hotspot->frp . ' MW'
        : 'Tidak tersedia';
    $isHimawari = strtoupper((string) $hotspot->instrument) === 'AHI'
        || collect(\App\Models\Hotspot::satelliteNames($hotspot->satellite))
            ->contains(fn ($satellite) => str_contains(strtoupper($satellite), 'HIMAWARI'));
    $statusCriteria = $isHimawari
        ? 'Kategori indikasi berdasarkan level api, reliability, dan FRP Himawari-9; verifikasi lapangan tetap diperlukan.'
        : 'Kategori indikasi FIRMS berdasarkan confidence dan FRP; verifikasi lapangan tetap diperlukan.';
    $lokasiDetailText = collect([
        $hotspot->desa,
        $hotspot->kecamatan,
        $hotspot->kabupaten,
        $hotspot->provinsi,
    ])
        ->filter(fn ($value) => filled($value) && trim((string) $value) !== '-')
        ->unique(fn ($value) => mb_strtolower(trim((string) $value)))
        ->implode(', ') ?: 'Lokasi tidak tersedia';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <?php echo $__env->make('components.page-transition-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Hotspot #<?php echo e($hotspot->id); ?></title>
    <?php echo $__env->make('components.favicon', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: #f4f6f9;
            color: #2c3e50;
            padding: clamp(12px, 2.4vw, 24px);
        }
        .container { width: 100%; max-width: 1100px; margin: 0 auto; }

        header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px;
            gap: 16px;
            flex-wrap: wrap;
        }
        header h1 { min-width: 0; font-size: clamp(18px, 3vw, 22px); overflow-wrap: anywhere; }
        header .nav { display: flex; flex-wrap: wrap; gap: 8px 16px; }
        header .nav a {
            color: #3498db; text-decoration: none; margin-left: 16px;
            font-weight: 500;
        }
        header .nav a:hover { text-decoration: underline; }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }
        .grid > div { min-width: 0; }
        @media (max-width: 900px) {
            .grid { grid-template-columns: 1fr; }
        }

        .card {
            min-width: 0;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        }
        .card h2 {
            font-size: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #7f8c8d;
            margin-bottom: 16px;
            border-bottom: 1px solid #ecf0f1;
            padding-bottom: 10px;
        }

        .field {
            display: grid;
            grid-template-columns: minmax(120px, 0.8fr) minmax(0, 1.2fr);
            align-items: start;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px dashed #ecf0f1;
            font-size: 14px;
        }
        .field:last-child { border-bottom: none; }
        .field .label { color: #7f8c8d; }
        .field .value { min-width: 0; font-weight: 600; text-align: right; overflow-wrap: anywhere; }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
        }
        .badge.terdeteksi { background: #fef9c3; color: #854d0e; }
        .badge.indikasi_kebakaran { background: #ffedd5; color: #9a3412; }
        .badge.potensi_tinggi { background: #fee2e2; color: #991b1b; }

        #map {
            height: clamp(260px, 42vh, 420px);
            border-radius: 8px;
            margin-top: 10px;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            background: #3498db;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            margin-top: 12px;
            margin-right: 8px;
        }
        .btn:hover { background: #2980b9; }
        .btn.danger { background: #e74c3c; }
        .btn.danger:hover { background: #c0392b; }
        .btn.success { background: #27ae60; }
        .btn.success:hover { background: #229954; }
        .btn:focus-visible, header .nav a:focus-visible, .hotspot-list a:focus-visible {
            outline: 3px solid rgba(46, 134, 222, 0.4);
            outline-offset: 2px;
        }

        .hotspot-list {
            list-style: none;
        }
        .hotspot-list li {
            padding: 10px 0;
            border-bottom: 1px dashed #ecf0f1;
            font-size: 13px;
        }
        .hotspot-list li:last-child { border-bottom: none; }
        .hotspot-list a {
            color: #3498db;
            text-decoration: none;
        }
        .hotspot-list a:hover { text-decoration: underline; }
        @media (max-width: 560px) {
            header { align-items: flex-start; }
            header .nav { width: 100%; }
            .grid { gap: 14px; }
            .card { padding: 16px; }
            .field {
                grid-template-columns: minmax(0, 1fr);
                gap: 4px;
                font-size: 13px;
            }
            .field .value { text-align: left; }
            #map { height: 300px; }
            .btn { max-width: 100%; }
        }
        <?php echo $__env->make('components.info-tip-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </style>
    <?php echo $__env->make('components.responsive-ui-styles', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</head>
<body>

<div class="container">

    <header>
        <h1>Detail Hotspot #<?php echo e($hotspot->id); ?></h1>
        <div class="nav">
            <a href="<?php echo e($appBasePath); ?>/">Peta</a>
            <a href="<?php echo e($appBasePath); ?>/dashboard">Dashboard</a>
        </div>
    </header>

    <div class="grid">

        <!-- KIRI: INFO -->
        <div>
            <div class="card">
                <h2>Informasi Deteksi</h2>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Waktu pengamatan hotspot yang dilaporkan sumber data. WIB adalah Waktu Indonesia Barat (UTC+7); UTC adalah standar waktu universal.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Waktu pengamatan hotspot yang dilaporkan sumber data. WIB adalah Waktu Indonesia Barat (UTC+7); UTC adalah standar waktu universal.']); ?>Waktu Deteksi <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e($hotspot->detected_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i')); ?> WIB / <?php echo e($hotspot->detected_at->utc()->format('d M Y, H:i')); ?> UTC</span>
                </div>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Posisi titik dalam lintang dan bujur.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Posisi titik dalam lintang dan bujur.']); ?>Koordinat <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e(number_format($hotspot->latitude, 5)); ?>, <?php echo e(number_format($hotspot->longitude, 5)); ?></span>
                </div>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Satelit pengamat yang melaporkan deteksi. MODIS adalah Moderate Resolution Imaging Spectroradiometer; VIIRS adalah Visible Infrared Imaging Radiometer Suite; NOAA adalah National Oceanic and Atmospheric Administration.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Satelit pengamat yang melaporkan deteksi. MODIS adalah Moderate Resolution Imaging Spectroradiometer; VIIRS adalah Visible Infrared Imaging Radiometer Suite; NOAA adalah National Oceanic and Atmospheric Administration.']); ?>Satelit <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e($satelliteDisplay); ?></span>
                </div>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Sensor pada satelit yang menghasilkan pengamatan. Contoh: VIIRS adalah Visible Infrared Imaging Radiometer Suite; AHI adalah Advanced Himawari Imager.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Sensor pada satelit yang menghasilkan pengamatan. Contoh: VIIRS adalah Visible Infrared Imaging Radiometer Suite; AHI adalah Advanced Himawari Imager.']); ?>Instrumen <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e($displayValue($hotspot->instrument)); ?></span>
                </div>

                <?php if($isHimawari): ?>
                    <div class="field">
                        <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Level klasifikasi api yang dilaporkan produk Himawari-9.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Level klasifikasi api yang dilaporkan produk Himawari-9.']); ?>Level api <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                        <span class="value"><?php echo e($displayValue($hotspot->fire_level)); ?></span>
                    </div>
                    <div class="field">
                        <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keandalan deteksi menurut produk Himawari-9.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keandalan deteksi menurut produk Himawari-9.']); ?>Reliability <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                        <span class="value"><?php echo e($displayValue($hotspot->reliability)); ?></span>
                    </div>
                <?php else: ?>
                    <div class="field">
                        <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Tingkat keyakinan FIRMS terhadap deteksi panas; bukan kepastian bahwa api masih aktif.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Tingkat keyakinan FIRMS terhadap deteksi panas; bukan kepastian bahwa api masih aktif.']); ?>Confidence <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                        <span class="value"><?php echo e($displayConfidence); ?></span>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Nilai kecerahan panas yang dibaca sensor. K berarti Kelvin; nilai ini bukan pengukuran langsung suhu api di permukaan.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Nilai kecerahan panas yang dibaca sensor. K berarti Kelvin; nilai ini bukan pengukuran langsung suhu api di permukaan.']); ?>Suhu kecerahan (Brightness) <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e($displayBrightness); ?></span>
                </div>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Daya radiasi api, yaitu laju energi yang dipancarkan dari titik panas. MW berarti megawatt.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Daya radiasi api, yaitu laju energi yang dipancarkan dari titik panas. MW berarti megawatt.']); ?>FRP (Fire Radiative Power) <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value"><?php echo e($displayFrp); ?></span>
                </div>

                <div class="field">
                    <span class="label"><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => $statusCriteria]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($statusCriteria)]); ?>Status <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></span>
                    <span class="value">
                        <span class="badge <?php echo e($hotspot->status); ?>">
                            <?php echo e(str_replace('_', ' ', $hotspot->status)); ?>

                        </span>
                    </span>
                </div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2>Lokasi Administratif</h2>

                <div class="field">
                    <span class="label">Kabupaten/Kota</span>
                    <span class="value"><?php echo e($displayValue($hotspot->kabupaten)); ?></span>
                </div>

                <div class="field">
                    <span class="label">Kecamatan</span>
                    <span class="value"><?php echo e($displayValue($hotspot->kecamatan)); ?></span>
                </div>

                <div class="field">
                    <span class="label">Desa</span>
                    <span class="value"><?php echo e($displayValue($hotspot->desa)); ?></span>
                </div>

                <div class="field">
                    <span class="label">Lokasi Lengkap</span>
                    <span class="value"><?php echo e($lokasiDetailText); ?></span>
                </div>

                <div class="field">
                    <span class="label">Jenis kawasan</span>
                    <span class="value"><?php echo e($hotspot->areaLabel()); ?></span>
                </div>

                <a href="<?php echo e($gmapUrl); ?>"
                   target="_blank" rel="noopener noreferrer" class="btn success">
                    Buka di Google Maps
                </a>
            </div>
        </div>

        <!-- KANAN: PETA -->
        <div>
            <div class="card">
                <h2>Peta Lokasi</h2>
                <div id="map"></div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2><?php if (isset($component)) { $__componentOriginal10660d445c8cc41f903c590848e68067 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal10660d445c8cc41f903c590848e68067 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.info-tip','data' => ['text' => 'Titik panas yang terdeteksi sensor satelit; belum tentu menunjukkan api aktif. Jarak yang ditampilkan sekitar 20 kilometer.']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('info-tip'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => 'Titik panas yang terdeteksi sensor satelit; belum tentu menunjukkan api aktif. Jarak yang ditampilkan sekitar 20 kilometer.']); ?>Hotspot Terdekat (±20 km) <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $attributes = $__attributesOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__attributesOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal10660d445c8cc41f903c590848e68067)): ?>
<?php $component = $__componentOriginal10660d445c8cc41f903c590848e68067; ?>
<?php unset($__componentOriginal10660d445c8cc41f903c590848e68067); ?>
<?php endif; ?></h2>
                <?php if($hotspotSekitar->isEmpty()): ?>
                    <p style="color: #95a5a6; font-size: 13px;">Tidak ada hotspot lain dalam radius 20 km.</p>
                <?php else: ?>
                    <ul class="hotspot-list">
                        <?php $__currentLoopData = $hotspotSekitar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <li>
                                <a href="<?php echo e($appBasePath); ?>/hotspot/<?php echo e($h->id); ?>">
                                    #<?php echo e($h->id); ?> — <?php echo e($h->detected_at->format('d M H:i')); ?>

                                </a>
                                <br>
                                <small style="color: #7f8c8d;">
                                    <?php
                                        $nearestSatellite = $satelliteDisplayMap[strtoupper((string) $h->satellite)] ?? ($h->satellite ?? '-');
                                    ?>
                                    <?php echo e($nearestSatellite); ?> | <?php echo e(str_replace('_', ' ', $h->status)); ?>

                                    | <?php echo e($h->kecamatan ?? '-'); ?>, <?php echo e($h->kabupaten ?? '-'); ?>

                                </small>
                            </li>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    </div>

</div>

<script>
    // Inisialisasi peta
    const lat = <?php echo e($hotspot->latitude); ?>;
    const lng = <?php echo e($hotspot->longitude); ?>;

    const map = L.map('map').setView([lat, lng], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap',
        maxZoom: 18,
    }).addTo(map);

    // Marker hotspot utama
    const statusColor = {
        'terdeteksi':        '#f1c40f',
        'indikasi_kebakaran':'#e67e22',
        'potensi_tinggi':    '#e74c3c',
    };
    const color = statusColor['<?php echo e($hotspot->status); ?>'] || '#999';

    L.circleMarker([lat, lng], {
        radius: 10,
        fillColor: color,
        color: '#fff',
        weight: 2,
        opacity: 1,
        fillOpacity: 0.9,
    }).addTo(map).bindPopup('<b><span class="info-tip" title="Titik panas yang terdeteksi sensor satelit; belum tentu menunjukkan api aktif.">Hotspot #<?php echo e($hotspot->id); ?></span></b><br><?php echo e($satelliteDisplay); ?>').openPopup();

    // Marker hotspot sekitar
    <?php $__currentLoopData = $hotspotSekitar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        L.circleMarker([<?php echo e($h->latitude); ?>, <?php echo e($h->longitude); ?>], {
            radius: 6,
            fillColor: '#95a5a6',
            color: '#fff',
            weight: 1,
            opacity: 0.8,
            fillOpacity: 0.7,
        }).addTo(map).bindPopup('<a href="<?php echo e($appBasePath); ?>/hotspot/<?php echo e($h->id); ?>">#<?php echo e($h->id); ?></a>');
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</script>

</body>
</html><?php /**PATH C:\xampp\htdocs\monitoring-kebakaran\resources\views/hotspot-detail.blade.php ENDPATH**/ ?>