<?php

namespace App\Services;

use App\Models\Hotspot;
use App\Models\TelegramNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class TelegramService
{
    protected string $token;
    protected string $chatId;
    protected MonitoringRegionService $monitoringRegions;
    protected AdministrativeAreaService $administrativeAreas;

    public function __construct(
        ?MonitoringRegionService $monitoringRegions = null,
        ?AdministrativeAreaService $administrativeAreas = null
    ) {
        $this->token  = config('services.telegram.bot_token');
        $this->chatId = config('services.telegram.chat_id');
        $this->monitoringRegions = $monitoringRegions ?? new MonitoringRegionService();
        $this->administrativeAreas = $administrativeAreas ?? new AdministrativeAreaService();
    }

    /**
     * Kirim pesan teks ke Telegram.
     */
    public function sendMessage(string $text, ?string $chatId = null): bool
    {
        $chatId = $chatId ?? $this->chatId;

        if (empty($this->token) || empty($chatId)) {
            Log::warning('Telegram token/chat_id belum di-set di .env');
            return false;
        }

        try {
            $response = Http::connectTimeout(10)->timeout(15)->retry(2, 1000)->post(
                "https://api.telegram.org/bot{$this->token}/sendMessage",
                [
                    'chat_id'                   => $chatId,
                    'text'                      => $text,
                    'parse_mode'                => 'HTML',
                    'disable_web_page_preview' => true,
                ]
            );

            if (! $response->successful() || $response->json('ok') !== true) {
                Log::error('Telegram error: HTTP ' . $response->status(), [
                    'body' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Telegram exception: '.$this->redactBotToken($e->getMessage()));
            return false;
        }
    }

    public function pollCommandUpdates(int $longPollTimeout = 0): void
    {
        if ($this->token === '' || $this->chatId === '') {
            return;
        }

        $offsetKey = 'telegram.updates.offset.'.sha1($this->chatId);
        $offset = (int) Cache::get($offsetKey, 0);

        try {
            $response = Http::connectTimeout(10)
                ->timeout(max(15, $longPollTimeout + 5))
                ->retry(2, 1000)
                ->get(
                "https://api.telegram.org/bot{$this->token}/getUpdates",
                [
                    'offset' => $offset,
                    'timeout' => max(0, $longPollTimeout),
                    'allowed_updates' => json_encode(['message'], JSON_THROW_ON_ERROR),
                ]
            );

            if (! $response->successful() || $response->json('ok') !== true) {
                Log::warning('Telegram getUpdates gagal.', [
                    'status' => $response->status(),
                ]);

                return;
            }

            foreach ($response->json('result', []) as $update) {
                $updateId = (int) ($update['update_id'] ?? 0);
                $message = $update['message'] ?? [];
                $updateChatId = (string) ($message['chat']['id'] ?? '');

                $text = trim((string) ($message['text'] ?? ''));
                if ($updateChatId !== ''
                    && preg_match('/^\/hotspotbaru(?:@[A-Za-z0-9_]+)?(?:\s|$)/i', $text) === 1) {
                    Log::info('Perintah /hotspotbaru diterima dari Telegram.', [
                        'chat_id' => $updateChatId,
                    ]);
                    if (! $this->sendRealtimeHotspotList($updateChatId)) {
                        break;
                    }
                }

                if ($updateId > 0) {
                    $offset = $updateId + 1;
                    Cache::put($offsetKey, $offset, now()->addDays(30));
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Telegram command polling gagal.', [
                'exception' => $exception::class,
                'message' => $this->redactBotToken($exception->getMessage()),
            ]);
        }
    }

    private function sendRealtimeHotspotList(string $chatId): bool
    {
        if (! Schema::hasTable('hotspots')) {
            return $this->sendMessage('Data hotspot belum tersedia.', $chatId);
        }

        $hotspots = $this->monitoringRegions->scopeActive(
            Hotspot::query()->where('detected_at', '>=', now()->subHours(12))
        )
            ->orderByDesc('detected_at')
            ->get();

        if ($hotspots->isEmpty()) {
            return $this->sendMessage('Belum ada hotspot dalam 12 jam terakhir pada wilayah monitoring aktif.', $chatId);
        }

        $header = '🔥 <b>Hotspot 12 Jam ('.$hotspots->count().')</b>';
        $chunks = [];
        $currentMessage = $header;

        foreach ($hotspots as $index => $hotspot) {
            $entry = $this->formatHotspotMessage($hotspot, 'HOTSPOT 12 JAM #'.($index + 1), false);

            if (mb_strlen($currentMessage."\n\n".$entry, 'UTF-8') > 3500) {
                $chunks[] = $this->appendMonitoringLink($currentMessage);
                $currentMessage = $header.' (lanjutan)';
            }

            $currentMessage .= "\n\n".$entry;
        }

        $chunks[] = $this->appendMonitoringLink($currentMessage);
        foreach ($chunks as $chunk) {
            if (! $this->sendMessage($chunk, $chatId)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kirim notifikasi untuk hotspot baru.
     * Kirim semua tingkat status hotspot: terdeteksi, indikasi kebakaran, dan potensi tinggi.
     */
    public function notifyNewHotspot(Hotspot $hotspot): bool
    {
        if (!in_array($hotspot->status, ['terdeteksi', 'indikasi_kebakaran', 'potensi_tinggi'], true)) {
            Log::info("Hotspot #{$hotspot->id} status '{$hotspot->status}' di-skip untuk Telegram.");
            return false;
        }

        $province = $hotspot->provinsi
            ?: $this->monitoringRegions->provinceAt(
                (float) ($hotspot->latitude ?? 0),
                (float) ($hotspot->longitude ?? 0)
            );
        if (
            ! $this->monitoringRegions->isMonitoringEnabled($province)
            || ! $this->monitoringRegions->isTelegramEnabled($province)
        ) {
            Log::info("Hotspot #{$hotspot->id} tidak diaktifkan untuk notifikasi Telegram.", [
                'provinsi' => $province,
                'lat' => $hotspot->latitude,
                'lng' => $hotspot->longitude,
            ]);
            return false;
        }

        $sudahDikirim = TelegramNotification::query()
            ->where('hotspot_id', $hotspot->id)
            ->where('status', 'sent')
            ->exists();

        if ($sudahDikirim) {
            Log::info("Notif hotspot #{$hotspot->id} sudah pernah dikirim, skip.");
            return false;
        }

        $pesan = $this->formatHotspotMessage($hotspot);
        $sukses = $this->sendMessage($pesan);
        $notificationData = [
            'chat_id'    => $this->chatId,
            'message'    => $pesan,
            'status'     => $sukses ? 'sent' : 'failed',
            'sent_at'    => $sukses ? now() : null,
        ];
        $failedNotification = TelegramNotification::query()
            ->where('hotspot_id', $hotspot->id)
            ->where('status', 'failed')
            ->latest('id')
            ->first();

        if ($failedNotification) {
            $failedNotification->update($notificationData);
        } else {
            TelegramNotification::create([
                'hotspot_id' => $hotspot->id,
                ...$notificationData,
            ]);
        }

        return $sukses;
    }

    protected function formatHotspotMessage(
        Hotspot $hotspot,
        string $heading = 'HOTSPOT BARU',
        bool $includeMonitoringLink = true
    ): string
    {
        $emoji = match ($hotspot->status) {
            'potensi_tinggi'     => '🔴',
            'indikasi_kebakaran' => '🟠',
            default              => '🟡',
        };

        $statusLabel = match ($hotspot->status) {
            'potensi_tinggi'     => 'POTENSI TINGGI',
            'indikasi_kebakaran' => 'INDIKASI KEBAKARAN',
            default              => 'HOTSPOT TERDETEKSI',
        };

        $satelliteNames = Hotspot::satelliteNames($hotspot->satellite);
        $hasHimawari = strtoupper((string) $hotspot->instrument) === 'AHI'
            || collect($satelliteNames)->contains(fn (string $name): bool => str_contains(strtoupper($name), 'HIMAWARI'));
        $hasOtherSatellite = collect($satelliteNames)->contains(
            fn (string $name): bool => !str_contains(strtoupper($name), 'HIMAWARI')
        );
        $source = match (true) {
            $hasHimawari && $hasOtherSatellite => 'NASA FIRMS dan JAXA P-Tree (Himawari L2 WLF)',
            $hasHimawari => 'JAXA P-Tree (Himawari L2 WLF)',
            default => 'NASA FIRMS',
        };
        $waktuWib = $hotspot->detected_at
            ? $hotspot->detected_at->copy()->setTimezone('Asia/Jakarta')->format('d M Y, H:i')
            : 'Tidak tersedia';
        $waktuUtc = $hotspot->detected_at
            ? $hotspot->detected_at->copy()->utc()->format('d M Y, H:i')
            : 'Tidak tersedia';
        $region = [
            'kabupaten' => $hotspot->kabupaten,
            'kecamatan' => $hotspot->kecamatan,
            'desa' => $hotspot->desa,
        ];
        $hasMissingRegion = false;
        foreach ($region as $value) {
            $value = strtolower(trim((string) $value));
            if ($value === '' || in_array($value, ['-', 'null'], true)) {
                $hasMissingRegion = true;
                break;
            }
        }

        if ($hasMissingRegion && is_numeric($hotspot->latitude) && is_numeric($hotspot->longitude)) {
            $region = $this->administrativeAreas->mergeRegion(
                $region,
                $this->administrativeAreas->resolveRegion(
                    (float) $hotspot->latitude,
                    (float) $hotspot->longitude
                )
            );
        }

        $province = trim((string) ($hotspot->provinsi ?? ''));
        if ($province === '' && is_numeric($hotspot->latitude) && is_numeric($hotspot->longitude)) {
            $province = (string) ($this->monitoringRegions->provinceAt(
                (float) $hotspot->latitude,
                (float) $hotspot->longitude
            ) ?? '');
        }

        $lokasiParts = [];
        foreach ([
            'Desa' => $region['desa'],
            'Kecamatan' => $region['kecamatan'],
            'Kabupaten/Kota' => $region['kabupaten'],
            'Provinsi' => $province,
        ] as $label => $value) {
            $value = trim((string) $value);
            if ($value !== '' && !in_array(strtolower($value), ['-', 'null'], true)) {
                $lokasiParts[] = '• <b>'.$label.':</b> '.$this->escapeTelegramHtml($value);
            }
        }

        $lokasi = implode("\n", $lokasiParts);
        if ($lokasi === '') {
            $lokasi = '• Wilayah administratif: Tidak tersedia';
        }

        $perhutaniTitle = null;
        if ($heading === 'HOTSPOT BARU' && $hotspot->is_perhutani) {
            $kph = trim((string) ($hotspot->kph ?? ''));
            $kphLabel = $kph !== ''
                ? (str_starts_with(strtolower($kph), 'kph') ? $kph : 'KPH '.$kph)
                : 'Kawasan Perhutani';
            $perhutaniTitle = "{$heading} · {$statusLabel} · terdeteksi di kawasan {$kphLabel}";
        }

        $latitude = is_numeric($hotspot->latitude)
            ? number_format((float) $hotspot->latitude, 5, '.', '')
            : (string) ($hotspot->latitude ?? '-');
        $longitude = is_numeric($hotspot->longitude)
            ? number_format((float) $hotspot->longitude, 5, '.', '')
            : (string) ($hotspot->longitude ?? '-');
        $coordinates = $latitude.', '.$longitude;
        $googleMapsUrl = 'https://www.google.com/maps?q='.rawurlencode($coordinates);
        $title = $perhutaniTitle ?? "{$heading} · {$statusLabel}";
        $lines = [
            "{$emoji} <b>{$this->escapeTelegramHtml($title)}</b>",
            '━━━━━━━━━━━━━━━━━━',
            '',
            '📍 <b>LOKASI</b>',
            $lokasi,
            '<code>'.$this->escapeTelegramHtml($coordinates).'</code>',
            '<a href="'.$this->escapeTelegramHtml($googleMapsUrl).'">🗺️ Buka titik di Google Maps</a>',
            '',
            '🛰️ <b>HASIL DETEKSI</b>',
            '• <b>Sumber:</b> '.$this->escapeTelegramHtml($source),
            '• <b>Satelit:</b> '.$this->escapeTelegramHtml($this->formatSatelliteName($hotspot->satellite)),
        ];

        if ($hotspot->instrument) {
            $lines[] = '• <b>Instrumen:</b> '.$this->escapeTelegramHtml((string) $hotspot->instrument);
        }

        if ($hotspot->confidence !== null) {
            $lines[] = '• <b>Tingkat keyakinan:</b> '.$this->escapeTelegramHtml((string) $hotspot->confidence).'%';
        }
        if ($hotspot->fire_level !== null) {
            $lines[] = '• <b>Level api:</b> '.$this->escapeTelegramHtml((string) $hotspot->fire_level);
        }
        if ($hotspot->reliability !== null) {
            $lines[] = '• <b>Keandalan data:</b> '.$this->escapeTelegramHtml((string) $hotspot->reliability);
        }

        $lines[] = '• <b>Intensitas panas (FRP):</b> '.($hotspot->frp === null
            ? 'Tidak tersedia'
            : $this->escapeTelegramHtml(number_format((float) $hotspot->frp, 2, '.', '')).' MW');

        if ($hotspot->brightness !== null) {
            $lines[] = '• <b>Suhu kecerahan (T4):</b> '.$this->escapeTelegramHtml(number_format((float) $hotspot->brightness, 2, '.', '')).' K';
        }

        $lines[] = '• <b>Waktu deteksi:</b> '.$this->escapeTelegramHtml($waktuWib).' WIB ('.$this->escapeTelegramHtml($waktuUtc).' UTC)';
        $lines[] = '';
        $lines[] = '🌳 <b>INFORMASI KAWASAN</b>';
        $lines[] = '• <b>Kategori:</b> '.$this->escapeTelegramHtml($hotspot->areaLabel());

        foreach ([
            'KPH' => $hotspot->kph,
            'BKPH' => $hotspot->bkph,
            'RPH' => $hotspot->rph,
            'Petak' => $hotspot->petak,
        ] as $label => $value) {
            if ($value !== null && trim((string) $value) !== '') {
                $lines[] = '• <b>'.$label.':</b> '.$this->escapeTelegramHtml((string) $value);
            }
        }

        if ($includeMonitoringLink) {
            $lines[] = '';
            $lines[] = $this->monitoringLinkLine();
        }

        return implode("\n", $lines);
    }

    private function appendMonitoringLink(string $message): string
    {
        return $message."\n\n".$this->monitoringLinkLine();
    }

    private function monitoringLinkLine(): string
    {
        return '<a href="http://pakawan.divrejanten.my.id/">🔗 Buka Monitoring Kebakaran</a>';
    }

    protected function escapeTelegramHtml(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function redactBotToken(string $message): string
    {
        return $this->token === '' ? $message : str_replace($this->token, '[REDACTED]', $message);
    }

    protected function formatSatelliteName(?string $satellite): string
    {
        $map = [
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
            'H09' => 'Himawari-9',
            'HIMAWARI_9_NRT' => 'Himawari-9',
            'HIMAWARI9' => 'Himawari-9',
            'HIMAWARI_9' => 'Himawari-9',
            'HIMAWARI' => 'Himawari-9',
        ];

        $names = Hotspot::satelliteNames($satellite);

        return implode(', ', array_map(
            static function (string $name) use ($map): string {
                $key = strtoupper($name);
                return $map[$key] ?? $name;
            },
            $names
        )) ?: '-';
    }
}