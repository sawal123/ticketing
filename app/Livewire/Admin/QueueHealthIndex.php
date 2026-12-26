<?php

namespace App\Livewire\Admin;

use App\Services\System\SystemHealthService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class QueueHealthIndex extends Component
{
    public array $report = [];

    public function mount(): void
    {
        $this->ensureAdmin();
        $this->refreshReport();
    }

    public function refreshReport(): void
    {
        $this->ensureAdmin();
        $this->report = app(SystemHealthService::class)->collectReport();
    }

    public function retryFailedJob(string $uuid): void
    {
        $this->ensureAdmin();

        if (! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            session()->flash('error', 'Failed job tidak ditemukan.');
            $this->refreshReport();

            return;
        }

        Artisan::call('queue:retry', ['id' => [$uuid]]);
        session()->flash('message', 'Job gagal telah dimasukkan kembali ke antrean.');
        $this->refreshReport();
    }

    public function retryAllFailedJobs(): void
    {
        $this->ensureAdmin();

        if (! Schema::hasTable('failed_jobs') || DB::table('failed_jobs')->count() === 0) {
            session()->flash('message', 'Tidak ada failed job untuk dicoba ulang.');
            $this->refreshReport();

            return;
        }

        Artisan::call('queue:retry', ['id' => ['all']]);
        session()->flash('message', 'Semua failed job dimasukkan kembali ke antrean.');
        $this->refreshReport();
    }

    public function deleteFailedJob(string $uuid): void
    {
        $this->ensureAdmin();

        if (! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('uuid', $uuid)->exists()) {
            session()->flash('error', 'Failed job tidak ditemukan.');
            $this->refreshReport();

            return;
        }

        Artisan::call('queue:forget', ['id' => $uuid]);
        session()->flash('message', 'Failed job berhasil dihapus.');
        $this->refreshReport();
    }

    public function flushFailedJobs(): void
    {
        $this->ensureAdmin();

        if (Schema::hasTable('failed_jobs')) {
            Artisan::call('queue:flush');
        }

        $this->dispatch('close-modal', name: 'flush-failed-jobs-modal');
        session()->flash('message', 'Seluruh catatan failed jobs berhasil dibersihkan.');
        $this->refreshReport();
    }

    public function runQueueOnce(): void
    {
        $this->ensureAdmin();

        Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 3,
            '--timeout' => 30,
        ]);

        session()->flash('message', 'Antrean database berhasil diproses hingga kosong.');
        $this->refreshReport();
    }

    public function render()
    {
        $this->ensureAdmin();

        if ($this->report === []) {
            $this->report = app(SystemHealthService::class)->collectReport();
        }

        return view('livewire.admin.queue-health-index', [
            'report' => $this->report,
        ])->layout('admin.layout', ['title' => 'Queue Email & Health Check']);
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }
}
