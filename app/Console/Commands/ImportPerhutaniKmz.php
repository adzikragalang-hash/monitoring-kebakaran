<?php

namespace App\Console\Commands;

use App\Models\PerhutaniArea;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use SimpleXMLElement;
use ZipArchive;

class ImportPerhutaniKmz extends Command
{
    protected $signature = 'perhutani:import-kmz {path : Path to the source KMZ file} {--export= : Optional path to write the generated GeoJSON} {--replace-kph : Replace existing data for KPH names found in this file} {--replace-kph-names=* : KPH names that must exactly match the uploaded file} {--kph-name= : Override the KPH name for every imported parcel} {--dataset= : Optional dataset name used for source identity}';

    protected $description = 'Import Perhutani petak boundaries and metadata from a KMZ file';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (!File::exists($path)) {
            $this->error("File KMZ tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        if (!class_exists(ZipArchive::class)) {
            $this->error('Ekstensi PHP zip diperlukan untuk membaca file KMZ.');

            return self::FAILURE;
        }

        $features = $this->readFeatures($path);
        if ($features === []) {
            $this->error('Tidak ada Placemark poligon yang dapat diimpor dari file KMZ.');

            return self::FAILURE;
        }
        $kphNameOverride = trim((string) $this->option('kph-name'));
        if ($kphNameOverride !== '') {
            foreach ($features as &$feature) {
                $feature['properties']['kph'] = $kphNameOverride;
                $feature['properties']['attributes']['KPH'] = $kphNameOverride;
            }
            unset($feature);
        }
        $kphNames = collect($features)
            ->pluck('properties.kph')
            ->filter(fn ($kph): bool => is_string($kph) && trim($kph) !== '')
            ->map(fn (string $kph): string => trim($kph))
            ->unique()
            ->values();
        $replaceKphNames = collect($this->option('replace-kph-names'))
            ->map(fn ($kph): string => trim((string) $kph))
            ->filter()
            ->unique()
            ->values();
        if (($this->option('replace-kph') || $replaceKphNames->isNotEmpty()) && (
            $kphNames->isEmpty()
            || collect($features)->contains(fn (array $feature): bool => !is_string($feature['properties']['kph'] ?? null)
                || trim($feature['properties']['kph']) === '')
        )) {
            $this->error('Setiap petak pada file KMZ harus memiliki nama KPH agar pembaruan tidak meninggalkan data tanpa wilayah.');

            return self::FAILURE;
        }
        if ($replaceKphNames->isNotEmpty() && $replaceKphNames->sort()->values()->all() !== $kphNames->sort()->values()->all()) {
            $this->error('Pilihan KPH harus sama persis dengan nama KPH yang terdapat dalam file KMZ.');

            return self::FAILURE;
        }

        $datasetName = preg_replace(
            '/[^A-Za-z0-9_-]+/',
            '_',
            $this->option('dataset') ?: pathinfo($path, PATHINFO_FILENAME)
        );
        if (!is_string($datasetName) || $datasetName === '') {
            $this->error('Nama file KMZ tidak dapat digunakan sebagai identitas dataset.');

            return self::FAILURE;
        }
        $sourcePrefix = strtoupper($datasetName).':';

        $exportPath = $this->option('export');
        if ($exportPath) {
            $directory = dirname($exportPath);
            File::ensureDirectoryExists($directory);
            File::put(
                $exportPath,
                json_encode([
                    'type' => 'FeatureCollection',
                    'features' => $features,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );
        }

        $timestamp = now();
        DB::transaction(function () use ($features, $timestamp, $sourcePrefix, $kphNames, $replaceKphNames): void {
            if ($replaceKphNames->isNotEmpty()) {
                PerhutaniArea::query()->whereIn('kph', $replaceKphNames)->delete();
            } else {
                PerhutaniArea::query()
                    ->where(function ($query) use ($sourcePrefix, $kphNames): void {
                        $query->whereRaw('substr(source_key, 1, ?) = ?', [strlen($sourcePrefix), $sourcePrefix]);
                        if ($this->option('replace-kph')) {
                            foreach ($kphNames as $kphName) {
                                $query->orWhereRaw('LOWER(kph) = ?', [mb_strtolower($kphName)]);
                            }
                        }
                    })
                    ->delete();
            }

            foreach (array_chunk($features, 10, true) as $chunk) {
                $rows = [];
                foreach ($chunk as $index => $feature) {
                    $properties = $feature['properties'];
                    $rows[] = [
                        'kph' => $properties['kph'],
                        'bkph' => $properties['bkph'],
                        'rph' => $properties['rph'],
                        'petak' => $properties['petak'],
                        'geometry' => json_encode($feature['geometry'], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                        'source_key' => $sourcePrefix.$index,
                        'attributes' => json_encode($properties['attributes'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'min_longitude' => $properties['bounds'][0],
                        'min_latitude' => $properties['bounds'][1],
                        'max_longitude' => $properties['bounds'][2],
                        'max_latitude' => $properties['bounds'][3],
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                PerhutaniArea::query()->insert($rows);
            }
        });

        $this->info('Berhasil mengimpor '.count($features).' petak dari '.$datasetName.'.');
        if ($exportPath) {
            $this->line("GeoJSON tersimpan di: {$exportPath}");
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{type: string, properties: array<string, mixed>, geometry: array<string, mixed>}>
     */
    private function readFeatures(string $path): array
    {
        $archive = new ZipArchive();
        $result = $archive->open($path);
        if ($result !== true) {
            throw new \RuntimeException("File KMZ tidak dapat dibuka (kode ZIP: {$result}).");
        }

        try {
            $kml = null;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $name = $archive->getNameIndex($index);
                if ($name !== false && str_ends_with(strtolower($name), '.kml')) {
                    $kml = $archive->getFromIndex($index);
                    break;
                }
            }
        } finally {
            $archive->close();
        }

        if (!is_string($kml) || $kml === '') {
            throw new \RuntimeException('File KMZ tidak berisi dokumen KML.');
        }

        $previousLibxmlState = libxml_use_internal_errors(true);
        $document = simplexml_load_string($kml, SimpleXMLElement::class, LIBXML_NONET);
        $xmlErrors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);

        if (!$document instanceof SimpleXMLElement) {
            $message = $xmlErrors[0]->message ?? 'format XML tidak valid';
            throw new \RuntimeException('Dokumen KML tidak dapat dibaca: '.trim($message));
        }

        $document->registerXPathNamespace('k', 'http://www.opengis.net/kml/2.2');
        $lineStyles = $this->readLineStyles($document);
        $placemarks = $document->xpath('//k:Placemark') ?: [];
        $features = [];

        foreach ($placemarks as $index => $placemark) {
            $placemark->registerXPathNamespace('k', 'http://www.opengis.net/kml/2.2');
            $name = trim((string) ($placemark->xpath('./k:name')[0] ?? ''));
            $description = (string) ($placemark->xpath('./k:description')[0] ?? '');
            $attributes = $this->readAttributes($description);
            $styleUrl = trim((string) ($placemark->xpath('./k:styleUrl')[0] ?? ''));
            $styleId = ltrim($styleUrl, '#');
            if (isset($lineStyles[$styleId])) {
                $attributes['_KML_LINE_COLOR'] = $lineStyles[$styleId]['color'];
                $attributes['_KML_LINE_OPACITY'] = $lineStyles[$styleId]['opacity'];
                $attributes['_KML_LINE_WIDTH'] = $lineStyles[$styleId]['width'];
            }

            $polygons = $placemark->xpath('.//k:Polygon') ?: [];
            $polygonCoordinates = [];
            $bounds = [INF, INF, -INF, -INF];

            foreach ($polygons as $polygon) {
                $polygon->registerXPathNamespace('k', 'http://www.opengis.net/kml/2.2');
                $outerRing = $polygon->xpath('./k:outerBoundaryIs/k:LinearRing/k:coordinates')[0] ?? null;
                if ($outerRing === null) {
                    continue;
                }

                $rings = [$this->readRing((string) $outerRing, $bounds)];
                foreach ($polygon->xpath('./k:innerBoundaryIs/k:LinearRing/k:coordinates') ?: [] as $innerRing) {
                    $rings[] = $this->readRing((string) $innerRing, $bounds);
                }
                $polygonCoordinates[] = $rings;
            }

            if ($polygonCoordinates === []) {
                throw new \RuntimeException('Placemark ke-'.($index + 1).' tidak memiliki geometri poligon.');
            }

            $properties = [
                'kph' => $attributes['KPH'] ?? null,
                'bkph' => $attributes['BKPH'] ?? null,
                'rph' => $attributes['RPH'] ?? null,
                'petak' => $name !== '' ? $name : ($attributes['ANAK_PETAK'] ?? null),
                'attributes' => $attributes,
                'bounds' => $bounds,
            ];
            $features[] = [
                'type' => 'Feature',
                'properties' => $properties,
                'geometry' => count($polygonCoordinates) === 1
                    ? ['type' => 'Polygon', 'coordinates' => $polygonCoordinates[0]]
                    : ['type' => 'MultiPolygon', 'coordinates' => $polygonCoordinates],
            ];
        }

        return $features;
    }

    /**
     * @return array<string, array{color: string, opacity: float, width: float}>
     */
    private function readLineStyles(SimpleXMLElement $document): array
    {
        $styles = [];
        foreach ($document->xpath('//k:Style') ?: [] as $style) {
            $style->registerXPathNamespace('k', 'http://www.opengis.net/kml/2.2');
            $id = (string) ($style['id'] ?? '');
            $color = strtoupper(trim((string) ($style->xpath('./k:LineStyle/k:color')[0] ?? '')));
            if ($id === '' || !preg_match('/^[0-9A-F]{8}$/', $color)) {
                continue;
            }

            $widthValue = trim((string) ($style->xpath('./k:LineStyle/k:width')[0] ?? '1'));
            $width = is_numeric($widthValue) && (float) $widthValue > 0
                ? (float) $widthValue
                : 1.0;

            $styles[$id] = [
                'color' => '#'.substr($color, 6, 2).substr($color, 4, 2).substr($color, 2, 2),
                'opacity' => hexdec(substr($color, 0, 2)) / 255,
                'width' => $width,
            ];
        }

        return $styles;
    }

    /**
     * @param array{0: float, 1: float, 2: float, 3: float} $bounds
     * @return array<int, array{0: float, 1: float}>
     */
    private function readRing(string $text, array &$bounds): array
    {
        $coordinates = [];
        foreach (preg_split('/\s+/', trim($text)) ?: [] as $coordinate) {
            if ($coordinate === '') {
                continue;
            }

            $parts = explode(',', $coordinate);
            if (count($parts) < 2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
                throw new \RuntimeException('Ditemukan koordinat poligon KML yang tidak valid.');
            }

            $longitude = (float) $parts[0];
            $latitude = (float) $parts[1];
            if ($longitude < -180 || $longitude > 180 || $latitude < -90 || $latitude > 90) {
                throw new \RuntimeException('Koordinat poligon berada di luar rentang longitude/latitude.');
            }

            $coordinates[] = [$longitude, $latitude];
            $bounds[0] = min($bounds[0], $longitude);
            $bounds[1] = min($bounds[1], $latitude);
            $bounds[2] = max($bounds[2], $longitude);
            $bounds[3] = max($bounds[3], $latitude);
        }

        if (count($coordinates) < 4) {
            throw new \RuntimeException('Ring poligon KML harus memiliki minimal empat koordinat.');
        }

        return $coordinates;
    }

    /**
     * @return array<string, string>
     */
    private function readAttributes(string $description): array
    {
        preg_match_all('/<b>\s*([^<]+?)\s*<\/b>\s*=\s*([^<]*)/i', $description, $matches, PREG_SET_ORDER);
        $attributes = [];

        foreach ($matches as $match) {
            $key = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $value = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($key !== '') {
                $attributes[$key] = $value;
            }
        }

        return $attributes;
    }
}
