<?php

namespace App\Console\Commands;

use App\Models\Hotspot;
use App\Models\TelegramNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CheckSchedulerStatus extends Command
{
    protected $signature = 'scheduler:status';
    protected $description = 'Cek apakah task scheduler FIRMS aktif dan apakah data baru sudah diproses';

    public function handle(): int
    {
        $taskName = 'MonitoringKebakaran-Scheduler';
        $taskPayload = '';

        if (PHP_OS_FAMILY === 'Windows') {
            $taskPayload = @shell_exec('schtasks /Query /TN "' . $taskName . '" /FO LIST 2>NUL');
        }

        $status = 'tidak tersedia';
        if (!empty($taskPayload)) {
            $taskPayload = trim($taskPayload);
            if (stripos($taskPayload, 'STATUS') !== false) {
                preg_match('/STATUS\s*:\s*(.+)/i', $taskPayload, $matches);
                $status = $matches[1] ?? 'tersedia';
            } else {
                $status = 'tersedia';
            }
        }

        $lastFetch = null;
        $logFiles = [
            storage_path('logs/schedule-run.log'),
            storage_path('logs/firms-scheduler.log'),
        ];

        foreach ($logFiles as $logFile) {
            if (!file_exists($logFile)) {
                continue;
            }

            $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!$lines) {
                continue;
            }

            foreach (array_reverse($lines) as $line) {
                if (preg_match('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $line, $m)) {
                    $candidate = Carbon::parse($m[0], 'Asia/Jakarta');
                    if ($lastFetch === null || $candidate->gt($lastFetch)) {
                        $lastFetch = $candidate;
                    }
                }
            }
        }

        $lastHotspot = Hotspot::orderByDesc('detected_at')->first();
        $lastNotification = TelegramNotification::orderByDesc('created_at')->first();

        $now = now();
        $last30mHotspot = Hotspot::where('detected_at', '>=', $now->copy()->subMinutes(30))->count();
        $last30mNotification = TelegramNotification::where('created_at', '>=', $now->copy()->subMinutes(30))->count();

        $recentLog = $lastFetch && $lastFetch->diffInMinutes($now) <= 15;
        $schedulerLooksHealthy = in_array(strtolower((string) $status), ['ready', 'running'], true)
            || $recentLog;

        $this->info('=== STATUS SCHEDULER ===');
        $this->line('Task: ' . $taskName);
        $this->line('Status task: ' . $status);
        $this->line('Terakhir scheduler berjalan: ' . ($lastFetch ? $lastFetch->format('d M Y H:i:s') . ' WIB' : 'tidak ada log'));
        $this->line('Hotspot terakhir: ' . ($lastHotspot ? $lastHotspot->detected_at->format('d M Y H:i:s') . ' WIB | ' . $lastHotspot->status : 'tidak ada'));
        $this->line('Hotspot dalam 30 menit terakhir: ' . $last30mHotspot);
        $this->line('Notifikasi dalam 30 menit terakhir: ' . $last30mNotification);
        $this->line('Notifikasi terakhir: ' . ($lastNotification ? $lastNotification->created_at->format('d M Y H:i:s') . ' WIB | ' . $lastNotification->status : 'tidak ada'));

        if ($schedulerLooksHealthy) {
            $this->info('DIAGNOSA: scheduler aktif atau punya bukti eksekusi terbaru.');
            return self::SUCCESS;
        }

        $this->warn('DIAGNOSA: scheduler tidak aktif atau tidak terlihat di Windows Task Scheduler dan tidak ada bukti eksekusi terbaru.');
        return self::FAILURE;
    }
}
