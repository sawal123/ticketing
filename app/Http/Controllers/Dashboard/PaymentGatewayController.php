<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\PaymentGateway;
use App\Services\Payments\PaymentConfigurationAuditService;
use App\Services\SecureImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentGatewayController extends Controller
{
    public function __construct(
        private SecureImageStorage $images,
        private PaymentConfigurationAuditService $auditService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $this->ensureAdmin();

        $payment = PaymentGateway::paginate(20);

        return view('backend.content.payment.payment-gateaway', compact('payment'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->ensureAdmin();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'payment' => 'required|string|max:100',
            'category' => 'required|string|max:100',
            'biaya' => 'required|numeric|min:0',
            'biaya_type' => 'required|in:rupiah,persen',
            'icon' => SecureImageStorage::rules(),
            'is_active' => 'required|boolean',
        ]);

        // Generate slug dari field 'payment'
        $validated['slug'] = Str::slug($validated['payment']);
        // Handle icon upload
        if ($request->hasFile('icon')) {
            $validated['icon'] = $this->images->store($request->file('icon'), 'payment-icons');
        }

        PaymentGateway::create($validated);

        return redirect()->back()->with('success', 'Payment Gateway berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(PaymentGateway $paymentGateway)
    {
        $this->ensureAdmin();
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PaymentGateway $paymentGateway)
    {
        $this->ensureAdmin();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PaymentGateway $paymentGateway)
    {
        $actor = $this->ensureAdmin();

        $validated = $request->validate([
            'payment' => 'required|string|max:100',
            'category' => 'nullable|string|max:100',
            'biaya' => 'required|numeric|min:0',
            'biaya_type' => 'required|in:rupiah,persen',
            'is_active' => 'required|boolean',
            'icon' => SecureImageStorage::rules(),
        ]);

        $oldIcon = null;
        if ($request->hasFile('icon')) {
            $oldIcon = $paymentGateway->icon;
            $validated['icon'] = $this->images->store($request->file('icon'), 'payment-icons');
        }

        DB::transaction(function () use ($actor, $paymentGateway, $validated) {
            $lockedGateway = PaymentGateway::query()->lockForUpdate()->findOrFail($paymentGateway->id);
            $oldValues = [
                'is_active' => (bool) $lockedGateway->is_active,
            ];

            $lockedGateway->payment = $validated['payment'];
            if (array_key_exists('category', $validated) && filled($validated['category'])) {
                $lockedGateway->category = $validated['category'];
            }
            $lockedGateway->biaya = $validated['biaya'];
            $lockedGateway->biaya_type = $validated['biaya_type'];
            $lockedGateway->is_active = (bool) $validated['is_active'];
            if (array_key_exists('icon', $validated)) {
                $lockedGateway->icon = $validated['icon'];
            }
            $lockedGateway->save();

            $newValues = [
                'is_active' => (bool) $lockedGateway->is_active,
            ];

            if ($this->auditService->changedKeys($oldValues, $newValues) !== []) {
                $this->auditService->record(
                    $actor,
                    'payment_gateway_status_updated',
                    $oldValues,
                    $newValues,
                    null,
                    $lockedGateway
                );
            }
        });

        $this->images->delete('payment-icons', $oldIcon);
        $this->images->delete('icon_payment', $oldIcon);

        return redirect()->back()->with('success', 'Data berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentGateway $paymentGateway)
    {
        $this->ensureAdmin();

        if (Cart::where('payment_type', $paymentGateway->slug)->exists()) {
            return redirect()->back()->with('error', 'Gagal: Payment Gateway ini memiliki riwayat transaksi dan tidak dapat dihapus.');
        }

        $this->images->delete('payment-icons', $paymentGateway->icon);
        $this->images->delete('icon_payment', $paymentGateway->icon);
        $paymentGateway->delete();

        return redirect()->back()->with('success', 'Data berhasil dihapus.');
    }

    private function ensureAdmin()
    {
        $actor = Auth::user();
        abort_unless($actor !== null && strtolower((string) $actor->role) === 'admin', 403);

        return $actor;
    }
}
