<?php

namespace App\Services;

use App\Models\Hotspot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HimawariService
{
    public function getRecentFiles(int $lookbackHours): array
    {
        $now = CarbonImmutable::now('UTC')->startOfHour();
        $hoursByDate = [];

        for ($offset = 0; $offset <= $lookbackHours; $offset++) {
            $hour = $now->subHours($offset);
            $hoursByDate[$hour->format('Ymd')][] = $hour;
        }

        $files = [];
        foreach ($hoursByDate as $date => $hours) {
            $datePath = '/'.$this->productPath().'/'.substr($date, 0, 6).'/'.substr($date, 6, 2);
            $availableHours = $this->listDirectory($datePath);
            $availableHours = array_fill_keys(array_filter(
                $availableHours,
                static fn (string $entry): bool => preg_match('/^\d{2}$/D', $entry) === 1
            ), true);

            foreach ($hours as $hour) {
                $hourName = $hour->format('H');
                if (! isset($availableHours[$hourName])) {
                    continue;
                }

                $hourPath = $datePath.'/'.$hourName;
                $version = basename($this->productPath());
                $pattern = '/^H09_'.$hour->format('Ymd_H').'\d{2}_L2WLF'
                    .preg_quote($version, '/').'_FLDK\.06001_06001\.csv$/D';

                foreach ($this->listDirectory($hourPath) as $entry) {
                    if (preg_match($pattern, $entry) === 1) {
                        $files[] = $hourPath.'/'.$entry;
                    }
                }
            }
        }

        return array_values(array_unique($files));
    }

    public function downloadFile(string $remotePath): string
    {
        $pattern = '#^/'.preg_quote($this->productPath(), '#')
            .'/\d{6}/\d{2}/\d{2}/H09_\d{8}_\d{4}_L2WLF'
            .preg_quote(basename($this->productPath()), '#')
            .'_FLDK\.06001_06001\.csv$#D';

        if (preg_match($pattern, $remotePath) !== 1) {
            throw new RuntimeException('Invalid Himawari remote file path.');
        }

        return $this->request($remotePath, false);
    }

    public function parseCsv(string $csv): array
    {
        $landAreas = new AdministrativeAreaService();
        $lines = preg_split('/\r\n|\n|\r/', trim($csv));
        if (! is_array($lines)) {
            throw new RuntimeException('Unable to parse Himawari product CSV.');
        }

        $rows = [];
        foreach ($lines as $lineNumber => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $fields = str_getcsv($line);
            if (count($fields) !== 14) {
                throw new RuntimeException('Unexpected Himawari CSV row format at line '.($lineNumber + 1).'.');
            }

            [$id, $year, $month, $day, $time, $latitude, $longitude, $area, $volcano, $level, $reliability, $frp] =
                array_map('trim', array_slice($fields, 0, 12));

            if (
                ! ctype_digit($year)
                || ! ctype_digit($month)
                || ! ctype_digit($day)
                || ! preg_match('/^\d{1,4}$/D', $time)
                || ! is_numeric($latitude)
                || ! is_numeric($longitude)
                || ! is_numeric($area)
                || ! ctype_digit($level)
                || ! ctype_digit($reliability)
                || ! is_numeric($frp)
            ) {
                throw new RuntimeException('Invalid Himawari CSV values at line '.($lineNumber + 1).'.');
            }

            $lat = (float) $latitude;
            $lng = (float) $longitude;
            if (! $landAreas->isOnLand($lat, $lng)) {
                continue;
            }

            $acqTime = str_pad($time, 4, '0', STR_PAD_LEFT);
            $acqDate = sprintf('%04d-%02d-%02d', (int) $year, (int) $month, (int) $day);
            $areaKm2 = (float) $area;
            $frpMw = (float) $frp * $areaKm2;
            $fireLevel = (int) $level;
            $reliabilityLevel = (int) $reliability;
            $status = Hotspot::classifyHimawariStatus($fireLevel, $reliabilityLevel, $frpMw);

            $rows[] = [
                'acq_date' => $acqDate,
                'acq_time' => $acqTime,
                'latitude' => $lat,
                'longitude' => $lng,
                'satellite' => 'Himawari-9',
                'instrument' => 'AHI',
                'confidence' => null,
                'frp' => $frpMw,
                'fire_level' => $fireLevel,
                'reliability' => $reliabilityLevel,
                'status' => $status,
            ];
        }

        return $rows;
    }

    private function listDirectory(string $remotePath): array
    {
        $listing = $this->request($remotePath, true);

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', $listing) ?: [])));
    }

    private function request(string $remotePath, bool $listOnly): string
    {
        $host = (string) config('services.himawari.ftp_host');
        $user = (string) config('services.himawari.ftp_user');
        $password = (string) config('services.himawari.ftp_password');
        if ($host === '' || $user === '' || $password === '') {
            throw new RuntimeException('Himawari FTPS credentials are not configured.');
        }
        if (preg_match('/[\r\n]/', $host.$user.$password) === 1) {
            throw new RuntimeException('Himawari FTPS settings contain invalid line breaks.');
        }

        if (! function_exists('proc_open')) {
            throw new RuntimeException('PHP proc_open is required for Himawari FTPS access.');
        }

        $command = [
            (string) config('services.himawari.curl_binary'),
            '--config', '-',
            '--silent',
            '--show-error',
            '--connect-timeout', '15',
            '--max-time', '60',
        ];
        if ($listOnly) {
            $command[] = '--list-only';
        }
        $command[] = '--url';
        $path = $listOnly ? rtrim($remotePath, '/').'/' : $remotePath;
        $command[] = 'ftps://'.$host.'/'.ltrim($path, '/');

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $process = proc_open($command, $descriptors, $pipes, base_path(), null, ['bypass_shell' => true]);
        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start the Himawari FTPS client.');
        }

        $escape = static fn (string $value): string => str_replace(
            ['\\', '"'],
            ['\\\\', '\\"'],
            $value
        );
        $curlConfig = 'user = "'.$escape($user).':'.$escape($password).'"'.PHP_EOL;

        fwrite($pipes[0], $curlConfig);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0 || $output === false) {
            Log::error('Himawari FTPS request failed.', [
                'exit_code' => $exitCode,
                'error' => is_string($errorOutput) ? trim($errorOutput) : '',
                'remote_path' => $remotePath,
            ]);
            throw new RuntimeException('Himawari FTPS request failed with curl exit code '.$exitCode.'.');
        }

        return $output;
    }

    private function productPath(): string
    {
        return trim((string) config('services.himawari.product_path'), '/');
    }
}
