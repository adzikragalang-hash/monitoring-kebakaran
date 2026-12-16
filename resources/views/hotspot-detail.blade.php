@php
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
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    @include('components.page-transition-styles')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Hotspot #{{ $hotspot->id }}</title>
    @include('components.favicon')
    @include('components.monitoring-data-sync')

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
        @include('components.info-tip-styles')
    </style>
    @include('components.responsive-ui-styles')
</head>
<body>

<div class="container">

    <header>
        <h1>Detail Hotspot #{{ $hotspot->id }}</h1>
        <div class="nav">
            <a href="{{ $appBasePath }}/">Peta</a>
            <a href="{{ $appBasePath }}/dashboard">Dashboard</a>
        </div>
    </header>

    <div class="grid">

        <!-- KIRI: INFO -->
        <div>
            <div class="card">
                <h2>Informasi Deteksi</h2>

                <div class="field">
                    <span class="label"><x-info-tip text="Waktu pengamatan hotspot yang dilaporkan sumber data. WIB adalah Waktu Indonesia Barat (UTC+7); UTC adalah standar waktu universal.">Waktu Deteksi</x-info-tip></span>
                    <span class="value">{{ $hotspot->detected_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB / {{ $hotspot->detected_at->utc()->format('d M Y, H:i') }} UTC</span>
                </div>

                <div class="field">
                    <span class="label"><x-info-tip text="Posisi titik dalam lintang dan bujur.">Koordinat</x-info-tip></span>
                    <span class="value">{{ number_format($hotspot->latitude, 5) }}, {{ number_format($hotspot->longitude, 5) }}</span>
                </div>

                <div class="field">
                    <span class="label"><x-info-tip text="Satelit pengamat yang melaporkan deteksi. MODIS adalah Moderate Resolution Imaging Spectroradiometer; VIIRS adalah Visible Infrared Imaging Radiometer Suite; NOAA adalah National Oceanic and Atmospheric Administration.">Satelit</x-info-tip></span>
                    <span class="value">{{ $satelliteDisplay }}</span>
                </div>

                <div class="field">
                    <span class="label"><x-info-tip text="Sensor pada satelit yang menghasilkan pengamatan. Contoh: VIIRS adalah Visible Infrared Imaging Radiometer Suite; AHI adalah Advanced Himawari Imager.">Instrumen</x-info-tip></span>
                    <span class="value">{{ $displayValue($hotspot->instrument) }}</span>
                </div>

                @if($isHimawari)
                    <div class="field">
                        <span class="label"><x-info-tip text="Level klasifikasi api yang dilaporkan produk Himawari-9.">Level api</x-info-tip></span>
                        <span class="value">{{ $displayValue($hotspot->fire_level) }}</span>
                    </div>
                    <div class="field">
                        <span class="label"><x-info-tip text="Tingkat keandalan deteksi menurut produk Himawari-9.">Reliability</x-info-tip></span>
                        <span class="value">{{ $displayValue($hotspot->reliability) }}</span>
                    </div>
                @else
                    <div class="field">
                        <span class="label"><x-info-tip text="Tingkat keyakinan FIRMS terhadap deteksi panas; bukan kepastian bahwa api masih aktif.">Confidence</x-info-tip></span>
                        <span class="value">{{ $displayConfidence }}</span>
                    </div>
                @endif

                <div class="field">
                    <span class="label"><x-info-tip text="Nilai kecerahan panas yang dibaca sensor. K berarti Kelvin; nilai ini bukan pengukuran langsung suhu api di permukaan.">Suhu kecerahan (Brightness)</x-info-tip></span>
                    <span class="value">{{ $displayBrightness }}</span>
                </div>

                <div class="field">
                    <span class="label"><x-info-tip text="Daya radiasi api, yaitu laju energi yang dipancarkan dari titik panas. MW berarti megawatt.">FRP (Fire Radiative Power)</x-info-tip></span>
                    <span class="value">{{ $displayFrp }}</span>
                </div>

                <div class="field">
                    <span class="label"><x-info-tip :text="$statusCriteria">Status</x-info-tip></span>
                    <span class="value">
                        <span class="badge {{ $hotspot->status }}">
                            {{ str_replace('_', ' ', $hotspot->status) }}
                        </span>
                    </span>
                </div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2>Lokasi Administratif</h2>

                <div class="field">
                    <span class="label">Kabupaten/Kota</span>
                    <span class="value">{{ $displayValue($hotspot->kabupaten) }}</span>
                </div>

                <div class="field">
                    <span class="label">Kecamatan</span>
                    <span class="value">{{ $displayValue($hotspot->kecamatan) }}</span>
                </div>

                <div class="field">
                    <span class="label">Desa</span>
                    <span class="value">{{ $displayValue($hotspot->desa) }}</span>
                </div>

                <div class="field">
                    <span class="label">Lokasi Lengkap</span>
                    <span class="value">{{ $lokasiDetailText }}</span>
                </div>

                <div class="field">
                    <span class="label">Jenis kawasan</span>
                    <span class="value">{{ $hotspot->areaLabel() }}</span>
                </div>

                <a href="{{ $gmapUrl }}"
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
                <h2><x-info-tip text="Titik panas yang terdeteksi sensor satelit; belum tentu menunjukkan api aktif. Jarak yang ditampilkan sekitar 20 kilometer.">Hotspot Terdekat (±20 km)</x-info-tip></h2>
                @if($hotspotSekitar->isEmpty())
                    <p style="color: #95a5a6; font-size: 13px;">Tidak ada hotspot lain dalam radius 20 km.</p>
                @else
                    <ul class="hotspot-list">
                        @foreach($hotspotSekitar as $h)
                            <li>
                                <a href="{{ $appBasePath }}/hotspot/{{ $h->id }}">
                                    #{{ $h->id }} — {{ $h->detected_at->format('d M H:i') }}
                                </a>
                                <br>
                                <small style="color: #7f8c8d;">
                                    @php
                                        $nearestSatellite = $satelliteDisplayMap[strtoupper((string) $h->satellite)] ?? ($h->satellite ?? '-');
                                    @endphp
                                    {{ $nearestSatellite }} | {{ str_replace('_', ' ', $h->status) }}
                                    | {{ $h->kecamatan ?? '-' }}, {{ $h->kabupaten ?? '-' }}
                                </small>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

    </div>

</div>

<script>
    // Inisialisasi peta
    const lat = {{ $hotspot->latitude }};
    const lng = {{ $hotspot->longitude }};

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
    const color = statusColor['{{ $hotspot->status }}'] || '#999';

    L.circleMarker([lat, lng], {
        radius: 10,
        fillColor: color,
        color: '#fff',
        weight: 2,
        opacity: 1,
        fillOpacity: 0.9,
    }).addTo(map).bindPopup('<b><span class="info-tip" title="Titik panas yang terdeteksi sensor satelit; belum tentu menunjukkan api aktif.">Hotspot #{{ $hotspot->id }}</span></b><br>{{ $satelliteDisplay }}').openPopup();

    // Marker hotspot sekitar
    @foreach($hotspotSekitar as $h)
        L.circleMarker([{{ $h->latitude }}, {{ $h->longitude }}], {
            radius: 6,
            fillColor: '#95a5a6',
            color: '#fff',
            weight: 1,
            opacity: 0.8,
            fillOpacity: 0.7,
        }).addTo(map).bindPopup('<a href="{{ $appBasePath }}/hotspot/{{ $h->id }}">#{{ $h->id }}</a>');
    @endforeach
</script>

</body>
</html>