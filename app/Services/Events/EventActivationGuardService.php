<?php

namespace App\Services\Events;

use App\Models\Agreement;
use App\Models\Event;
use App\Models\User;
use App\Services\Agreements\AgreementReviewService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use LogicException;

class EventActivationGuardService
{
    /**
     * @return array{can_activate: bool, message: string, blocking_reasons: array<int, string>}
     */
    public function evaluateForEvent(Event $event): array
    {
        if ($event->isLiteMou()) {
            return $this->evaluateLiteMouForEvent($event);
        }

        $review = app(AgreementReviewService::class)->activationPrerequisiteItemsForEvent($event);
        $failedReviewReason = collect($review)
            ->firstWhere('passed', false)['reason'] ?? null;

        if ($failedReviewReason) {
            return $this->blocked($failedReviewReason);
        }

        $pendingAddendum = Agreement::query()
            ->where('event_uid', $event->uid)
            ->where('type', Agreement::TYPE_ADDENDUM)
            ->whereNotIn('status', [Agreement::STATUS_COMPLETED, Agreement::STATUS_CANCELLED])
            ->first();

        if ($pendingAddendum) {
            return $this->blocked('Terdapat addendum yang belum selesai.');
        }

        $agreement = Agreement::query()
            ->where('event_uid', $event->uid)
            ->where('status', Agreement::STATUS_COMPLETED)
            ->orderByRaw("CASE WHEN type = 'addendum' THEN 2 ELSE 1 END DESC")
            ->orderByDesc('version')
            ->first();

        if (! $agreement) {
            return $this->blocked('MOU belum selesai.');
        }

        $documentLabel = $agreement->isAddendum() ? 'Addendum' : 'MOU';

        if ($agreement->signed_review_status !== Agreement::SIGNED_REVIEW_VERIFIED) {
            return $this->blocked($documentLabel.' bertanda tangan belum diverifikasi.');
        }

        $path = $agreement->signed_pdf_path;
        $disk = Storage::disk('local');

        if (! filled($path) || ! $disk->exists($path)) {
            return $this->blocked('Dokumen '.$documentLabel.' bertanda tangan belum tersedia.');
        }

        return [
            'can_activate' => true,
            'message' => 'Event dapat diaktifkan.',
            'blocking_reasons' => [],
        ];
    }

    /**
     * @return array{can_activate: bool, message: string, blocking_reasons: array<int, string>}
     */
    private function evaluateLiteMouForEvent(Event $event): array
    {
        $globalConfig = Event::globalLiteMouConfig();
        if (! $globalConfig['enabled']) {
            return $this->blocked('Skema MoU Ringan sedang dinonaktifkan. Silakan upgrade ke Full MoU.');
        }

        if ($event->lite_agreement_accepted_at === null) {
            return $this->blocked('Persetujuan digital MoU Ringan belum disetujui oleh penyelenggara.');
        }

        $event->loadMissing('bankAccount');
        $bank = $event->bankAccount;
        if (! $bank || ! filled($bank->bank_name) || ! filled($bank->account_number) || ! filled($bank->account_holder_name)) {
            return $this->blocked('Rekening bank pencairan belum dilengkapi.');
        }

        $review = collect(app(AgreementReviewService::class)->activationPrerequisiteItemsForEvent($event));
        foreach (['payment_configuration_valid', 'effective_active_gateway'] as $key) {
            $item = $review->firstWhere('key', $key);
            if ($item && ! ($item['passed'] ?? false)) {
                return $this->blocked((string) ($item['reason'] ?? 'Konfigurasi payment gateway belum siap.'));
            }
        }

        $totalQuota = $event->totalActiveTicketQuota();
        $maxLite = $event->effectiveLiteMaxTickets();
        if ($totalQuota <= 0) {
            return $this->blocked('Kategori tiket aktif belum memiliki kuota.');
        }
        if ($totalQuota > $maxLite) {
            return $this->blocked("Total kuota tiket ({$totalQuota}) melebihi batas Skema MoU Ringan ({$maxLite} tiket). Silakan upgrade ke Full MoU.");
        }

        return [
            'can_activate' => true,
            'message' => 'Event (MoU Ringan) dapat diaktifkan.',
            'blocking_reasons' => [],
        ];
    }

    public function activateForEvent(Event $event, string $actorUid, bool $confirm = false): Event
    {
        return DB::transaction(function () use ($event, $actorUid, $confirm) {
            $lockedEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->first();

            if (! $lockedEvent && filled($event->uid)) {
                $lockedEvent = Event::query()
                    ->where('uid', $event->uid)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $lockedEvent) {
                throw new LogicException('Event tidak ditemukan.');
            }

            $actor = $this->resolveAuthorizedActor($actorUid, $lockedEvent);

            if (strtolower((string) $lockedEvent->status) === 'active') {
                return $lockedEvent;
            }

            $evaluation = $this->evaluateForEvent($lockedEvent);

            if (! $evaluation['can_activate']) {
                throw new LogicException($evaluation['message']);
            }

            $lockedEvent->status = 'active';

            if ($confirm && strtolower((string) $actor->role) === 'admin') {
                $lockedEvent->konfirmasi = '1';
            }

            $lockedEvent->save();

            return $lockedEvent->fresh();
        });
    }

    private function resolveAuthorizedActor(string $actorUid, Event $event): User
    {
        $actor = User::query()
            ->where('uid', $actorUid)
            ->first();

        if (! $actor) {
            throw new LogicException('Hanya admin yang dapat mengaktifkan event.');
        }

        $role = strtolower((string) $actor->role);

        if ($role === 'admin') {
            return $actor;
        }

        if ($role !== 'staff'
            && (string) $event->user_uid === (string) $actor->uid
            && $event->konfirmasi !== null) {
            return $actor;
        }

        throw new LogicException('Hanya admin yang dapat mengaktifkan event.');
    }

    /**
     * @return array{can_activate: bool, message: string, blocking_reasons: array<int, string>}
     */
    private function blocked(string $reason): array
    {
        return [
            'can_activate' => false,
            'message' => 'Event belum dapat diaktifkan: '.$reason,
            'blocking_reasons' => [$reason],
        ];
    }
}
