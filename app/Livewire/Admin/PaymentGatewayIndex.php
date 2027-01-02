<?php

namespace App\Livewire\Admin;

use App\Models\Cart;
use App\Models\Event;
use App\Models\Landing;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentConfigurationAuditService;
use App\Services\SecureImageStorage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PaymentGatewayIndex extends Component
{
    use WithFileUploads, WithPagination;

    private const SUPPORTED_MIDTRANS_CODES = [
        'bca_va' => 'BCA Virtual Account',
        'bni_va' => 'BNI Virtual Account',
        'bri_va' => 'BRI Virtual Account',
        'cimb_va' => 'CIMB Virtual Account',
        'danamon_va' => 'Danamon Virtual Account',
        'bsi_va' => 'BSI Virtual Account',
        'permata_va' => 'Permata Virtual Account',
        'echannel' => 'Mandiri Bill Payment',
        'dana' => 'DANA',
        'ovo' => 'OVO',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'other_qris' => 'QRIS',
        'credit_card' => 'Credit Card',
        'alfamart' => 'Alfamart',
        'indomaret' => 'Indomaret',
    ];

    public $search = '';

    public $editingId = null;

    public $isModalOpen = false;

    // Form fields
    public $payment;

    public $category;

    public $biaya;

    public $biaya_type = 'rupiah';

    public $default_fee_fixed = 0;

    public $default_fee_percent = 0;

    public $midtrans_fee_fixed = 0;

    public $midtrans_fee_percent = 0;

    public $midtrans_code;

    public $icon;

    public $currentIcon;

    public $is_active = true;

    // Delete confirmation
    public $deletingId = null;

    // Master global cash (tunai) fee settings
    public $defaultCashFeeFixed = '0';

    public $defaultCashFeePercent = '0';

    public $cashPaymentActive = true;

    public function mount(): void
    {
        $this->ensureAdmin();

        $globalCash = Event::globalCashMasterConfig();
        $this->defaultCashFeeFixed = (string) $globalCash['fixed'];
        $this->defaultCashFeePercent = (string) $globalCash['percent'];
        $this->cashPaymentActive = (bool) $globalCash['active'];
    }

    protected function rules(): array
    {
        return [
            'payment' => 'required|string|max:100',
            'category' => 'required|string',
            'default_fee_fixed' => ['required', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'default_fee_percent' => ['required', 'regex:/^\d{1,4}(\.\d{1,4})?$/'],
            'midtrans_fee_fixed' => ['required', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'midtrans_fee_percent' => ['required', 'regex:/^\d{1,4}(\.\d{1,4})?$/'],
            'midtrans_code' => 'required|in:'.implode(',', array_keys(self::SUPPORTED_MIDTRANS_CODES)),
            'icon' => SecureImageStorage::rules(),
            'is_active' => 'boolean',
        ];
    }

    public function getMidtransCodeOptionsProperty(): array
    {
        return self::SUPPORTED_MIDTRANS_CODES;
    }

    public function updatedSearch()
    {
        $this->ensureAdmin();
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->ensureAdmin();
        $this->resetFields();
        $this->isModalOpen = true;
        $this->dispatch('open-modal', name: 'payment-gateway-modal');
    }

    public function resetFields()
    {
        $this->payment = '';
        $this->category = '';
        $this->biaya = '';
        $this->biaya_type = 'rupiah';
        $this->default_fee_fixed = 0;
        $this->default_fee_percent = 0;
        $this->midtrans_fee_fixed = 0;
        $this->midtrans_fee_percent = 0;
        $this->midtrans_code = '';
        $this->icon = null;
        $this->currentIcon = null;
        $this->is_active = true;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function edit($id)
    {
        $this->ensureAdmin();
        $this->resetFields();
        $gateway = PaymentGateway::findOrFail($id);
        $this->editingId = $id;
        $this->payment = $gateway->payment;
        $this->category = $gateway->category;
        $this->biaya = $gateway->biaya;
        $this->biaya_type = $gateway->biaya_type;
        $this->default_fee_fixed = $this->formatNumericInput($gateway->default_fee_fixed);
        $this->default_fee_percent = $this->formatNumericInput($gateway->default_fee_percent);
        $this->midtrans_fee_fixed = $this->formatNumericInput($gateway->midtrans_fee_fixed ?? 0);
        $this->midtrans_fee_percent = $this->formatNumericInput($gateway->midtrans_fee_percent ?? 0);
        $this->midtrans_code = $gateway->midtrans_code;
        $this->currentIcon = $gateway->icon;
        $this->is_active = $gateway->is_active;

        $this->isModalOpen = true;
        $this->dispatch('open-modal', name: 'payment-gateway-modal');
    }

    private function formatNumericInput(mixed $value): string
    {
        $str = trim((string) ($value ?? '0'));
        if ($str === '') {
            return '0';
        }

        if (str_contains($str, '.')) {
            $str = rtrim(rtrim($str, '0'), '.');
        }

        return $str === '' ? '0' : $str;
    }

    public function save()
    {
        $this->ensureAdmin();
        $this->validate();

        $data = [
            'payment' => $this->payment,
            'category' => $this->category,
            'default_fee_fixed' => $this->default_fee_fixed,
            'default_fee_percent' => $this->default_fee_percent,
            'midtrans_code' => $this->midtrans_code,
            'is_active' => $this->is_active,
            'slug' => Str::slug($this->payment),
        ];

        if (Schema::hasColumn('payment_gateways', 'midtrans_fee_fixed')) {
            $data['midtrans_fee_fixed'] = $this->midtrans_fee_fixed;
        }
        if (Schema::hasColumn('payment_gateways', 'midtrans_fee_percent')) {
            $data['midtrans_fee_percent'] = $this->midtrans_fee_percent;
        }

        $oldIcon = null;
        if ($this->icon) {
            $oldIcon = $this->editingId ? $this->currentIcon : null;
            $data['icon'] = app(SecureImageStorage::class)->store($this->icon, 'payment-icons');
        }

        if ($this->editingId) {
            $actor = Auth::user();
            abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

            DB::transaction(function () use ($actor, $data) {
                $gateway = PaymentGateway::query()->lockForUpdate()->findOrFail($this->editingId);
                $oldValues = $this->paymentAuditValues($gateway);

                $gateway->update($data);
                $gateway->refresh();

                $newValues = $this->paymentAuditValues($gateway);
                $actionKey = $this->resolvePaymentGatewayAuditActionKey($oldValues, $newValues);

                if ($actionKey !== null) {
                    [$auditOldValues, $auditNewValues] = $this->paymentGatewayAuditPayload(
                        $actionKey,
                        $oldValues,
                        $newValues
                    );

                    app(PaymentConfigurationAuditService::class)->record(
                        $actor,
                        $actionKey,
                        $auditOldValues,
                        $auditNewValues,
                        null,
                        $gateway
                    );
                }
            });

            session()->flash('message', 'Payment Gateway berhasil diperbarui.');
        } else {
            $data['biaya'] = 0;
            $data['biaya_type'] = 'rupiah';
            PaymentGateway::create($data);
            session()->flash('message', 'Payment Gateway berhasil ditambahkan.');
        }

        app(SecureImageStorage::class)->delete('payment-icons', $oldIcon);
        app(SecureImageStorage::class)->delete('icon_payment', $oldIcon);

        $this->dispatch('close-modal', name: 'payment-gateway-modal');
        $this->resetFields();
    }

    public function toggleStatus($id)
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        DB::transaction(function () use ($actor, $id) {
            $gateway = PaymentGateway::query()->lockForUpdate()->findOrFail($id);
            $oldValues = ['is_active' => (bool) $gateway->is_active];

            $gateway->is_active = ! $gateway->is_active;
            $gateway->save();
            $gateway->refresh();

            app(PaymentConfigurationAuditService::class)->record(
                $actor,
                'payment_gateway_status_updated',
                $oldValues,
                ['is_active' => (bool) $gateway->is_active],
                null,
                $gateway
            );
        });

        session()->flash('message', 'Status berhasil diperbarui.');
    }

    private function paymentAuditValues(PaymentGateway $gateway): array
    {
        return [
            'is_active' => (bool) $gateway->is_active,
            'default_fee_fixed' => $gateway->default_fee_fixed,
            'default_fee_percent' => $gateway->default_fee_percent,
            'midtrans_code' => $gateway->midtrans_code,
        ];
    }

    private function resolvePaymentGatewayAuditActionKey(array $oldValues, array $newValues): ?string
    {
        $changedKeys = app(PaymentConfigurationAuditService::class)->changedKeys($oldValues, $newValues);

        if ($changedKeys === []) {
            return null;
        }

        if ($changedKeys === ['is_active']) {
            return 'payment_gateway_status_updated';
        }

        if (count(array_diff($changedKeys, ['default_fee_fixed', 'default_fee_percent'])) === 0) {
            return 'payment_gateway_fee_updated';
        }

        if ($changedKeys === ['midtrans_code']) {
            return 'payment_gateway_midtrans_code_updated';
        }

        return 'payment_gateway_updated';
    }

    private function paymentGatewayAuditPayload(string $actionKey, array $oldValues, array $newValues): array
    {
        $keys = match ($actionKey) {
            'payment_gateway_status_updated' => ['is_active'],
            'payment_gateway_fee_updated' => ['default_fee_fixed', 'default_fee_percent'],
            'payment_gateway_midtrans_code_updated' => ['midtrans_code'],
            default => app(PaymentConfigurationAuditService::class)->changedKeys($oldValues, $newValues),
        };

        $oldPayload = [];
        $newPayload = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $oldValues)) {
                $oldPayload[$key] = $oldValues[$key];
            }

            if (array_key_exists($key, $newValues)) {
                $newPayload[$key] = $newValues[$key];
            }
        }

        return [$oldPayload, $newPayload];
    }

    public function confirmDelete($id)
    {
        $this->ensureAdmin();
        $this->deletingId = $id;
        $gateway = PaymentGateway::findOrFail($id);

        // Check if used in Cart
        $inUse = Cart::where('payment_type', $gateway->slug)->exists();

        if ($inUse) {
            $this->dispatch('open-modal', name: 'cannot-delete-gateway-modal');
        } else {
            $this->dispatch('open-modal', name: 'delete-gateway-modal');
        }
    }

    public function delete()
    {
        $this->ensureAdmin();
        if ($this->deletingId) {
            $gateway = PaymentGateway::findOrFail($this->deletingId);

            // double check
            $inUse = Cart::where('payment_type', $gateway->slug)->exists();
            if ($inUse) {
                session()->flash('error', 'Gagal: Payment Gateway ini memiliki riwayat transaksi dan tidak dapat dihapus.');
                $this->dispatch('close-modal', name: 'delete-gateway-modal');

                return;
            }

            app(SecureImageStorage::class)->delete('payment-icons', $gateway->icon);
            app(SecureImageStorage::class)->delete('icon_payment', $gateway->icon);
            $gateway->delete();
            $this->dispatch('close-modal', name: 'delete-gateway-modal');
            $this->deletingId = null;
            session()->flash('message', 'Payment Gateway berhasil dihapus.');
        }
    }

    public function saveCashMaster(): void
    {
        $actor = Auth::user();
        abort_unless($actor && strtolower((string) $actor->role) === 'admin', 403);

        $this->validate([
            'defaultCashFeeFixed' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'defaultCashFeePercent' => ['required', 'numeric', 'min:0', 'max:100'],
            'cashPaymentActive' => ['boolean'],
        ]);

        DB::transaction(function () {
            $landing = Landing::query()->lockForUpdate()->first();
            $payload = [
                'default_cash_fee_fixed' => (int) $this->defaultCashFeeFixed,
                'default_cash_fee_percent' => (float) $this->defaultCashFeePercent,
                'cash_payment_active' => (bool) $this->cashPaymentActive,
            ];

            if ($landing) {
                $landing->update($payload);
            } else {
                Landing::create(array_merge([
                    'description' => 'GoTik Ticketing',
                    'keyword' => 'tiket',
                    'logo' => '',
                    'icon' => '',
                ], $payload));
            }
        });

        $this->defaultCashFeeFixed = (string) (int) $this->defaultCashFeeFixed;
        $this->defaultCashFeePercent = (string) (float) $this->defaultCashFeePercent;

        session()->flash('message', 'Master global pembayaran Tunai (Cash POS) berhasil disimpan.');
    }

    public function render()
    {
        $this->ensureAdmin();

        $gateways = PaymentGateway::query()
            ->when($this->search, function ($query) {
                $query->where(function ($sub) {
                    $sub->where('payment', 'like', '%'.$this->search.'%')
                        ->orWhere('category', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('category')
            ->orderBy('payment')
            ->paginate(10);

        return view('livewire.admin.payment-gateway-index', [
            'gateways' => $gateways,
        ])->layout('admin.layout', ['title' => 'Payment Gateway']);
    }

    private function ensureAdmin(): void
    {
        abort_unless(strtolower((string) Auth::user()?->role) === 'admin', 403);
    }
}
