<?php

namespace App\Livewire\Dashboard;

use App\Models\Partner;
use App\Models\User;
use App\Services\Tickets\CashPosService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class JualTiketOts extends Component
{
    #[Layout('layouts.unified')]
    #[Locked]
    public string $eventUid;

    public array $cashTransactionResult = [];

    public function mount(string $uid): void
    {
        $user = $this->authorizeTenant();
        $event = app(CashPosService::class)->findAuthorizedEventForPos($user, $uid);
        $this->eventUid = (string) $event->uid;
    }

    public function checkVoucherPos(string $code, string $eventUid, int $subtotal, array $selectedTicketIds = []): array
    {
        $user = $this->authorizeTenant();
        if ($eventUid !== $this->eventUid) {
            return ['valid' => false, 'message' => 'Event tidak valid.'];
        }

        return app(CashPosService::class)->checkVoucher($user, $code, $this->eventUid, $subtotal, $selectedTicketIds);
    }

    public function submitCashPos(array $payload): void
    {
        $user = $this->authorizeTenant();
        $this->resetErrorBag();

        try {
            $payload['event_uid'] = $this->eventUid;
            $result = app(CashPosService::class)->processCheckout($user, $payload);

            $this->cashTransactionResult = $result;
            $event = app(CashPosService::class)->findAuthorizedEventForPos($user, $this->eventUid);
            $this->dispatch('ots-event-updated', eventData: app(CashPosService::class)->formatEventForPos($event));
            $this->dispatch('open-modal', name: 'ots-success-modal');
        } catch (ValidationException $e) {
            $this->dispatch('ots-checkout-error', message: $e->validator->errors()->first());
            throw $e;
        } catch (Throwable $e) {
            Log::error('Gagal memproses penjualan OTS.', [
                'event_uid' => $this->eventUid,
                'user_uid' => $user->uid,
                'error' => $e->getMessage(),
            ]);

            $errorMessage = 'Terjadi kesalahan saat memproses transaksi cash. Silakan coba lagi.';
            session()->flash('error', $errorMessage);
            $this->dispatch('ots-checkout-error', message: $errorMessage);
        }
    }

    public function sellAnother(): void
    {
        $user = $this->authorizeTenant();
        $this->cashTransactionResult = [];
        $event = app(CashPosService::class)->findAuthorizedEventForPos($user, $this->eventUid);

        $this->dispatch('close-modal', name: 'ots-success-modal');
        $this->dispatch('ots-reset-form');
        $this->dispatch('ots-event-updated', eventData: app(CashPosService::class)->formatEventForPos($event));
    }

    public function render()
    {
        $user = $this->authorizeTenant();
        $service = app(CashPosService::class);
        $event = $service->findAuthorizedEventForPos($user, $this->eventUid);
        $eventPayload = $service->formatEventForPos($event);

        $availablePartners = Partner::query()
            ->where('user_uid', $service->ownerIdFor($user))
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['uid', 'name']);

        return view('livewire.dashboard.jual-tiket-ots', [
            'title' => 'Jual Tiket OTS - '.$event->event,
            'eventModel' => $event,
            'eventPayload' => $eventPayload,
            'availablePartners' => $availablePartners,
        ]);
    }

    private function authorizeTenant(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->role === 'penyewa', 403);

        return $user;
    }
}
