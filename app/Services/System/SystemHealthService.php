<?php

namespace App\Services\System;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemHealthService
{
    public const SCHEDULER_HEARTBEAT_KEY = 'gotik.scheduler.last_run_at';

    public function collectReport(): array
    {
        $checks = [
            $this->databaseCheck(),
            $this->cacheCheck(),
            $this->storageCheck(),
            $this->mailCheck(),
            $this->schedulerCheck(),
        ];

        $queueStats = $this->queueStats();

        if ($queueStats['failed_count'] > 0) {
            $checks[] = [
                'key' => 'failed_jobs',
                'label' => 'Antrean Gagal (Failed Jobs)',
                'status' => 'warning',
                'message' => "{$queueStats['failed_count']} job gagal perlu ditinjau / retry.",
            ];
        } else {
            $checks[] = [
                'key' => 'failed_jobs',
                'label' => 'Antrean Gagal (Failed Jobs)',
                'status' => 'ok',
                'message' => 'Tidak ada failed job.',
            ];
        }

        $hasError = collect($checks)->contains(fn (array $check) => $check['status'] === 'error');
        $hasWarning = collect($checks)->contains(fn (array $check) => $check['status'] === 'warning');

        return [
            'overall_status' => $hasError ? 'error' : ($hasWarning ? 'warning' : 'ok'),
            'checked_at' => now()->toDateTimeString(),
            'checks' => $checks,
            'queue' => $queueStats,
        ];
    }

    public function queueStats(): array
    {
        $connection = (string) config('queue.default', 'sync');
        $pendingCount = 0;
        $pendingEmailCount = 0;
        $oldestAgeMinutes = null;
        $pendingJobs = [];

        if (Schema::hasTable('jobs')) {
            $pendingCount = (int) DB::table('jobs')->count();
            $rows = DB::table('jobs')
                ->orderBy('id')
                ->limit(25)
                ->get(['id', 'queue', 'attempts', 'payload', 'available_at', 'created_at']);

            foreach ($rows as $row) {
                $displayName = $this->extractDisplayName((string) ($row->payload ?? ''));
                $isEmailJob = str_contains(strtolower($displayName), 'mail') || str_contains(strtolower($displayName), 'email');
                if ($isEmailJob) {
                    $pendingEmailCount++;
                }

                $createdAt = is_numeric($row->created_at ?? null)
                    ? Carbon::createFromTimestamp((int) $row->created_at)
                    : null;
                $ageMinutes = $createdAt ? (int) $createdAt->diffInMinutes(now()) : null;

                if ($oldestAgeMinutes === null && $ageMinutes !== null) {
                    $oldestAgeMinutes = $ageMinutes;
                }

                $pendingJobs[] = [
                    'id' => $row->id,
                    'queue' => $row->queue,
                    'name' => $displayName,
                    'is_email' => $isEmailJob,
                    'attempts' => (int) $row->attempts,
                    'created_at' => $createdAt?->format('Y-m-d H:i:s') ?? '-',
                    'age_minutes' => $ageMinutes,
                ];
            }
        }

        $failedCount = 0;
        $failedJobs = [];

        if (Schema::hasTable('failed_jobs')) {
            $failedCount = (int) DB::table('failed_jobs')->count();
            $failedRows = DB::table('failed_jobs')
                ->orderByDesc('failed_at')
                ->limit(25)
                ->get(['id', 'uuid', 'connection', 'queue', 'payload', 'exception', 'failed_at']);

            foreach ($failedRows as $row) {
                $failedJobs[] = [
                    'id' => $row->id,
                    'uuid' => $row->uuid,
                    'connection' => $row->connection,
                    'queue' => $row->queue,
                    'name' => $this->extractDisplayName((string) ($row->payload ?? '')),
                    'exception' => mb_substr(strtok((string) ($row->exception ?? ''), "\n") ?: '-', 0, 260),
                    'failed_at' => (string) ($row->failed_at ?? '-'),
                ];
            }
        }

        return [
            'connection' => $connection,
            'pending_count' => $pendingCount,
            'pending_email_count' => $pendingEmailCount,
            'oldest_age_minutes' => $oldestAgeMinutes,
            'pending_jobs' => $pendingJobs,
            'failed_count' => $failedCount,
            'failed_jobs' => $failedJobs,
        ];
    }

    private function databaseCheck(): array
    {
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $latencyMs = round((microtime(true) - $start) * 1000, 2);

            return [
                'key' => 'database',
                'label' => 'Koneksi Database',
                'status' => 'ok',
                'message' => 'Terhubung ('.config('database.default').", {$latencyMs} ms).",
            ];
        } catch (Throwable $exception) {
            return [
                'key' => 'database',
                'label' => 'Koneksi Database',
                'status' => 'error',
                'message' => 'Gagal koneksi database: '.$exception->getMessage(),
            ];
        }
    }

    private function cacheCheck(): array
    {
        try {
            $key = 'health_probe_'.bin2hex(random_bytes(6));
            Cache::put($key, 'ok', now()->addSeconds(15));
            $read = Cache::get($key);
            Cache::forget($key);

            if ($read !== 'ok') {
                return [
                    'key' => 'cache',
                    'label' => 'Cache Store',
                    'status' => 'warning',
                    'message' => 'Cache tidak mengembalikan nilai probe ('.config('cache.default').').',
                ];
            }

            return [
                'key' => 'cache',
                'label' => 'Cache Store',
                'status' => 'ok',
                'message' => 'Normal (driver: '.config('cache.default').').',
            ];
        } catch (Throwable $exception) {
            return [
                'key' => 'cache',
                'label' => 'Cache Store',
                'status' => 'error',
                'message' => 'Error cache: '.$exception->getMessage(),
            ];
        }
    }

    private function storageCheck(): array
    {
        $paths = [
            storage_path('app'),
            storage_path('logs'),
            storage_path('framework/cache'),
        ];

        $unwritable = array_filter($paths, fn (string $path) => ! is_dir($path) || ! is_writable($path));

        $freeBytes = @disk_free_space(storage_path());
        $totalBytes = @disk_total_space(storage_path());
        $freeGb = is_numeric($freeBytes) ? round(((float) $freeBytes) / 1073741824, 2) : null;
        $freePercent = (is_numeric($freeBytes) && is_numeric($totalBytes) && (float) $totalBytes > 0)
            ? round((((float) $freeBytes) / (float) $totalBytes) * 100, 1)
            : null;

        if ($unwritable !== []) {
            return [
                'key' => 'storage',
                'label' => 'Storage & Disk',
                'status' => 'error',
                'message' => 'Direktori tidak dapat ditulis: '.implode(', ', $unwritable),
            ];
        }

        if ($freePercent !== null && $freePercent < 10.0) {
            return [
                'key' => 'storage',
                'label' => 'Storage & Disk',
                'status' => 'warning',
                'message' => "Sisa disk rendah: {$freeGb} GB ({$freePercent}%).",
            ];
        }

        $diskLabel = $freeGb !== null ? "Sisa disk {$freeGb} GB ({$freePercent}%)." : 'Writable.';

        return [
            'key' => 'storage',
            'label' => 'Storage & Disk',
            'status' => 'ok',
            'message' => "Semua direktori writable. {$diskLabel}",
        ];
    }

    private function mailCheck(): array
    {
        $mailer = (string) config('mail.default', 'log');
        $fromAddress = (string) config('mail.from.address', '');

        if (app()->isProduction() && in_array($mailer, ['log', 'array'], true)) {
            return [
                'key' => 'mail',
                'label' => 'Konfigurasi Email',
                'status' => 'warning',
                'message' => "Mailer aktif '{$mailer}' tidak mengirim email sungguhan di production.",
            ];
        }

        if ($fromAddress === '') {
            return [
                'key' => 'mail',
                'label' => 'Konfigurasi Email',
                'status' => 'warning',
                'message' => "MAIL_FROM_ADDRESS belum disetel (mailer: {$mailer}).",
            ];
        }

        return [
            'key' => 'mail',
            'label' => 'Konfigurasi Email',
            'status' => 'ok',
            'message' => "Mailer: {$mailer} | Pengirim: {$fromAddress}",
        ];
    }

    private function schedulerCheck(): array
    {
        $lastRunRaw = Cache::get(self::SCHEDULER_HEARTBEAT_KEY);

        if (! is_string($lastRunRaw) || trim($lastRunRaw) === '') {
            return [
                'key' => 'scheduler',
                'label' => 'Cron Scheduler Heartbeat',
                'status' => 'warning',
                'message' => 'Belum ada heartbeat scheduler tercatat (pastikan cron schedule:run aktif).',
            ];
        }

        try {
            $lastRun = Carbon::parse($lastRunRaw);
            $minutesAgo = (int) $lastRun->diffInMinutes(now());

            if ($minutesAgo > 5) {
                return [
                    'key' => 'scheduler',
                    'label' => 'Cron Scheduler Heartbeat',
                    'status' => 'warning',
                    'message' => "Heartbeat terakhir {$minutesAgo} menit lalu ({$lastRun->format('H:i:s')}).",
                ];
            }

            return [
                'key' => 'scheduler',
                'label' => 'Cron Scheduler Heartbeat',
                'status' => 'ok',
                'message' => "Aktif (terakhir berjalan {$minutesAgo} menit lalu).",
            ];
        } catch (Throwable) {
            return [
                'key' => 'scheduler',
                'label' => 'Cron Scheduler Heartbeat',
                'status' => 'warning',
                'message' => 'Format timestamp heartbeat tidak valid.',
            ];
        }
    }

    private function extractDisplayName(string $payload): string
    {
        $decoded = json_decode($payload, true);
        if (is_array($decoded) && ! empty($decoded['displayName'])) {
            return (string) $decoded['displayName'];
        }

        return 'QueuedJob';
    }
}
