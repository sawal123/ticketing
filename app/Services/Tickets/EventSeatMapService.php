<?php

namespace App\Services\Tickets;

use App\Models\Cart;
use App\Models\Event;
use App\Models\EventSeat;
use App\Models\Harga;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventSeatMapService
{
    public function isEnabledForEvent(Event $event): bool
    {
        return (bool) ($event->seat_map_enabled ?? false)
            && Schema::hasTable('event_seats')
            && EventSeat::where('event_uid', $event->uid)->exists();
    }

    public function hasLockedSeatTransactions(Event $event): bool
    {
        if (! Schema::hasTable('event_seats')) {
            return false;
        }

        if (EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereIn('status', [EventSeat::STATUS_RESERVED, EventSeat::STATUS_SOLD])
            ->exists()) {
            return true;
        }

        $seatedHargaIds = EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereNotNull('harga_id')
            ->distinct()
            ->pluck('harga_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($seatedHargaIds === []) {
            return false;
        }

        return Cart::query()
            ->where('event_uid', $event->uid)
            ->whereIn('status', [
                Cart::STATUS_SUCCESS,
                Cart::STATUS_RESERVED,
                Cart::STATUS_PENDING,
                Cart::STATUS_PAYMENT_REVIEW,
                Cart::STATUS_UNPAID,
            ])
            ->where(function ($query) use ($seatedHargaIds) {
                $query->whereHas('seats')
                    ->orWhereHas('hargaCarts', fn ($hc) => $hc->whereIn('harga_id', $seatedHargaIds));
            })
            ->exists();
    }

    /**
     * @return array<int, int>
     */
    public function seatedHargaIds(Event $event): array
    {
        if (! $this->isEnabledForEvent($event)) {
            return [];
        }

        return EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereNotNull('harga_id')
            ->distinct()
            ->pluck('harga_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $rowLabels
     * @param  int|array<int, int|string>  $seatsPerRow
     * @return array{section: string, prefix: string, rows: Collection<int, string>, counts: array<int, int>}
     */
    private function normalizeSectionPlan(Event $event, Harga $harga, string $section, array $rowLabels, int|array $seatsPerRow): array
    {
        if ((string) $harga->uid !== (string) $event->uid) {
            throw ValidationException::withMessages([
                'harga_id' => 'Kategori tiket bukan milik event ini.',
            ]);
        }

        $cleanSection = Str::upper(trim(preg_replace('/\s+/', ' ', $section) ?? ''));
        $sectionPrefix = Str::slug($cleanSection, '');
        if ($cleanSection === '' || $sectionPrefix === '') {
            throw ValidationException::withMessages([
                'section' => 'Nama zona/section harus diisi.',
            ]);
        }

        $normalizedRows = collect($rowLabels)
            ->map(fn ($label) => Str::upper(trim((string) $label)))
            ->filter()
            ->unique()
            ->values();

        if ($normalizedRows->isEmpty()) {
            throw ValidationException::withMessages([
                'rows' => 'Minimal 1 label baris kursi wajib diisi.',
            ]);
        }

        if (is_array($seatsPerRow)) {
            $parsedCounts = collect($seatsPerRow)
                ->filter(fn ($value) => $value !== null && trim((string) $value) !== '')
                ->map(fn ($value) => max(1, min(50, (int) $value)))
                ->values();

            if ($parsedCounts->isEmpty()) {
                throw ValidationException::withMessages([
                    'seatsPerRow' => 'Jumlah kursi per baris wajib diisi.',
                ]);
            }

            if ($parsedCounts->count() === 1) {
                $rowCounts = array_fill(0, $normalizedRows->count(), $parsedCounts->first());
            } elseif ($parsedCounts->count() !== $normalizedRows->count()) {
                throw ValidationException::withMessages([
                    'seatsPerRow' => 'Jumlah nilai kursi per baris harus sama dengan jumlah baris ('.$normalizedRows->count().') atau isi 1 angka untuk semua baris.',
                ]);
            } else {
                $rowCounts = $parsedCounts->all();
            }
        } else {
            $uniformCount = max(1, min(50, $seatsPerRow));
            $rowCounts = array_fill(0, $normalizedRows->count(), $uniformCount);
        }

        return [
            'section' => $cleanSection,
            'prefix' => $sectionPrefix,
            'rows' => $normalizedRows,
            'counts' => $rowCounts,
        ];
    }

    /**
     * @param  array<int, string>  $rowLabels
     * @param  int|array<int, int|string>  $seatsPerRow
     */
    public function generateSectionSeats(
        Event $event,
        Harga $harga,
        string $section,
        array $rowLabels,
        int|array $seatsPerRow
    ): int {
        $plan = $this->normalizeSectionPlan($event, $harga, $section, $rowLabels, $seatsPerRow);
        $cleanSection = $plan['section'];
        $sectionPrefix = $plan['prefix'];
        $normalizedRows = $plan['rows'];
        $rowCounts = $plan['counts'];

        $createdCount = 0;

        DB::transaction(function () use ($event, $harga, $cleanSection, $sectionPrefix, $normalizedRows, $rowCounts, &$createdCount) {
            $nextY = ((int) EventSeat::where('event_uid', $event->uid)->max('pos_y')) + 1;

            foreach ($normalizedRows as $rowOffset => $rowLabel) {
                $y = $nextY + $rowOffset;
                $rowSeatCount = $rowCounts[$rowOffset];

                for ($seatNum = 1; $seatNum <= $rowSeatCount; $seatNum++) {
                    $seatCode = Str::upper("{$sectionPrefix}-{$rowLabel}{$seatNum}");
                    $existing = EventSeat::query()
                        ->where('event_uid', $event->uid)
                        ->where('seat_code', $seatCode)
                        ->lockForUpdate()
                        ->first();

                    if ($existing) {
                        if ($existing->status === EventSeat::STATUS_AVAILABLE) {
                            $existing->update([
                                'harga_id' => $harga->id,
                                'section' => $cleanSection,
                                'row_label' => $rowLabel,
                                'seat_number' => $seatNum,
                            ]);
                        }

                        continue;
                    }

                    EventSeat::create([
                        'event_uid' => $event->uid,
                        'harga_id' => $harga->id,
                        'section' => $cleanSection,
                        'row_label' => $rowLabel,
                        'seat_number' => $seatNum,
                        'seat_code' => $seatCode,
                        'pos_x' => $seatNum,
                        'pos_y' => $y,
                        'status' => EventSeat::STATUS_AVAILABLE,
                    ]);
                    $createdCount++;
                }
            }
        }, 3);

        return $createdCount;
    }

    /**
     * @param  array<int, string>  $rowLabels
     * @param  int|array<int, int|string>  $seatsPerRow
     * @return array{total: int, added: int, removed: int}
     */
    public function updateSectionSeats(
        Event $event,
        string $originalSection,
        Harga $harga,
        string $newSection,
        array $rowLabels,
        int|array $seatsPerRow
    ): array {
        $plan = $this->normalizeSectionPlan($event, $harga, $newSection, $rowLabels, $seatsPerRow);
        $cleanSection = $plan['section'];
        $sectionPrefix = $plan['prefix'];
        $normalizedRows = $plan['rows'];
        $rowCounts = $plan['counts'];

        $added = 0;
        $removed = 0;
        $total = 0;

        DB::transaction(function () use ($event, $originalSection, $harga, $cleanSection, $sectionPrefix, $normalizedRows, $rowCounts, &$added, &$removed, &$total) {
            $existingSeats = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->where('section', $originalSection)
                ->orderBy('pos_y')
                ->orderBy('pos_x')
                ->lockForUpdate()
                ->get();

            if ($existingSeats->isEmpty()) {
                throw ValidationException::withMessages([
                    'section' => 'Zona kursi tidak ditemukan.',
                ]);
            }

            $lockedSeats = $existingSeats->whereIn('status', [EventSeat::STATUS_RESERVED, EventSeat::STATUS_SOLD]);
            $currentHargaId = (int) ($existingSeats->first()?->harga_id ?? 0);

            if ($lockedSeats->isNotEmpty() && ($cleanSection !== $originalSection || (int) $harga->id !== $currentHargaId)) {
                throw ValidationException::withMessages([
                    'section' => 'Nama zona dan kategori tiket tidak dapat diubah karena sudah ada kursi yang direservasi atau terjual.',
                ]);
            }

            $baseY = (int) $existingSeats->min('pos_y');
            $desiredSlots = [];
            $desiredByRowNum = [];

            foreach ($normalizedRows as $rowOffset => $rowLabel) {
                $y = $baseY + $rowOffset;
                $rowSeatCount = $rowCounts[$rowOffset];

                for ($seatNum = 1; $seatNum <= $rowSeatCount; $seatNum++) {
                    $key = "{$rowLabel}|{$seatNum}";
                    $seatCode = Str::upper("{$sectionPrefix}-{$rowLabel}{$seatNum}");
                    $slot = [
                        'key' => $key,
                        'row_label' => $rowLabel,
                        'seat_number' => $seatNum,
                        'seat_code' => $seatCode,
                        'pos_x' => $seatNum,
                        'pos_y' => $y,
                    ];
                    $desiredSlots[] = $slot;
                    $desiredByRowNum[$key] = $slot;
                }
            }

            $missingLocked = $lockedSeats->filter(fn (EventSeat $seat) => ! isset($desiredByRowNum["{$seat->row_label}|{$seat->seat_number}"]));
            if ($missingLocked->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'seatsPerRow' => 'Kursi yang sedang direservasi atau terjual ('.$missingLocked->pluck('seat_code')->implode(', ').') tidak dapat dihapus.',
                ]);
            }

            $desiredCodes = collect($desiredSlots)->pluck('seat_code')->all();
            $conflictingSeat = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->where('section', '!=', $originalSection)
                ->whereIn('seat_code', $desiredCodes)
                ->lockForUpdate()
                ->first();

            if ($conflictingSeat) {
                throw ValidationException::withMessages([
                    'section' => "Kode kursi {$conflictingSeat->seat_code} sudah digunakan oleh zona lain.",
                ]);
            }

            $existingByRowNum = $existingSeats->keyBy(fn (EventSeat $seat) => "{$seat->row_label}|{$seat->seat_number}");
            $seatsToDelete = $existingSeats->filter(fn (EventSeat $seat) => ! isset($desiredByRowNum["{$seat->row_label}|{$seat->seat_number}"]));

            if ($seatsToDelete->isNotEmpty()) {
                $removed = EventSeat::query()
                    ->whereIn('id', $seatsToDelete->pluck('id')->all())
                    ->delete();
            }

            foreach ($desiredSlots as $slot) {
                /** @var EventSeat|null $existing */
                $existing = $existingByRowNum->get($slot['key']);

                if ($existing) {
                    $existing->update([
                        'harga_id' => $harga->id,
                        'section' => $cleanSection,
                        'seat_code' => $slot['seat_code'],
                        'pos_x' => $slot['pos_x'],
                        'pos_y' => $slot['pos_y'],
                    ]);
                } else {
                    EventSeat::create([
                        'event_uid' => $event->uid,
                        'harga_id' => $harga->id,
                        'section' => $cleanSection,
                        'row_label' => $slot['row_label'],
                        'seat_number' => $slot['seat_number'],
                        'seat_code' => $slot['seat_code'],
                        'pos_x' => $slot['pos_x'],
                        'pos_y' => $slot['pos_y'],
                        'status' => EventSeat::STATUS_AVAILABLE,
                    ]);
                    $added++;
                }
            }

            $total = count($desiredSlots);
        }, 3);

        return [
            'total' => $total,
            'added' => $added,
            'removed' => $removed,
        ];
    }

    public function toggleSeatAvailability(Event $event, int $seatId): EventSeat
    {
        return DB::transaction(function () use ($event, $seatId) {
            $seat = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->whereKey($seatId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($seat->status, [EventSeat::STATUS_RESERVED, EventSeat::STATUS_SOLD], true)) {
                throw ValidationException::withMessages([
                    'seat' => 'Kursi yang sedang direservasi atau sudah terjual tidak dapat dinonaktifkan.',
                ]);
            }

            $seat->status = $seat->status === EventSeat::STATUS_DISABLED
                ? EventSeat::STATUS_AVAILABLE
                : EventSeat::STATUS_DISABLED;
            $seat->save();

            return $seat;
        }, 3);
    }

    public function clearSectionSeats(Event $event, string $section): int
    {
        return DB::transaction(function () use ($event, $section) {
            $hasLockedSeats = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->where('section', $section)
                ->whereIn('status', [EventSeat::STATUS_RESERVED, EventSeat::STATUS_SOLD])
                ->exists();

            if ($hasLockedSeats) {
                throw ValidationException::withMessages([
                    'section' => 'Zona tidak dapat dihapus karena masih memiliki kursi direservasi/terjual.',
                ]);
            }

            $sectionHargaIds = EventSeat::query()
                ->where('event_uid', $event->uid)
                ->where('section', $section)
                ->whereNotNull('harga_id')
                ->distinct()
                ->pluck('harga_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($sectionHargaIds as $hargaId) {
                $hasRemainingOtherSection = EventSeat::query()
                    ->where('event_uid', $event->uid)
                    ->where('section', '!=', $section)
                    ->where('harga_id', $hargaId)
                    ->exists();

                if (! $hasRemainingOtherSection) {
                    $hasCartTx = Cart::query()
                        ->where('event_uid', $event->uid)
                        ->whereIn('status', [
                            Cart::STATUS_SUCCESS,
                            Cart::STATUS_RESERVED,
                            Cart::STATUS_PENDING,
                            Cart::STATUS_PAYMENT_REVIEW,
                            Cart::STATUS_UNPAID,
                        ])
                        ->whereHas('hargaCarts', fn ($hc) => $hc->where('harga_id', $hargaId))
                        ->exists();

                    if ($hasCartTx) {
                        throw ValidationException::withMessages([
                            'section' => 'Zona tidak dapat dihapus karena kategori tiket ini sudah memiliki transaksi pada denah kursi.',
                        ]);
                    }
                }
            }

            return EventSeat::query()
                ->where('event_uid', $event->uid)
                ->where('section', $section)
                ->delete();
        }, 3);
    }

    public function resolveItemsFromSeatIds(Event $event, array $seatIds): array
    {
        $cleanIds = collect($seatIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($cleanIds->isEmpty()) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Pilih minimal 1 kursi pada denah kursi event ini.',
            ]);
        }

        $seats = EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereIn('id', $cleanIds)
            ->get();

        if ($seats->count() !== $cleanIds->count()) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Sebagian kursi yang dipilih tidak valid untuk event ini.',
            ]);
        }

        $grouped = $seats->groupBy('harga_id');
        $items = [];
        $order = 1;

        foreach ($grouped as $hargaId => $group) {
            if (! $hargaId) {
                throw ValidationException::withMessages([
                    'seat_ids' => 'Kursi yang dipilih belum terhubung ke kategori tiket.',
                ]);
            }

            $items[] = [
                'harga_id' => (int) $hargaId,
                'quantity' => $group->count(),
                'order_by' => $order++,
            ];
        }

        return $items;
    }

    /**
     * Merge selected seat IDs (for seated categories) with manual quantity items (for non-seated categories).
     *
     * @param  array<int, int|string>  $seatIds
     * @param  array<int, array{harga_id: int, quantity: int, order_by?: int}>  $manualItems
     * @return array<int, array{harga_id: int, quantity: int, order_by: int}>
     */
    public function mergeHybridCheckoutItems(Event $event, array $seatIds, array $manualItems): array
    {
        $seatedHargaIds = $this->seatedHargaIds($event);

        $cleanSeatIds = collect($seatIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        foreach ($manualItems as $item) {
            if ((int) ($item['quantity'] ?? 0) > 0 && in_array((int) $item['harga_id'], $seatedHargaIds, true)) {
                throw ValidationException::withMessages([
                    'seat_ids' => 'Kategori tiket yang memiliki denah kursi wajib dipilih langsung dari denah kursi.',
                ]);
            }
        }

        $seatedItems = $cleanSeatIds->isNotEmpty()
            ? $this->resolveItemsFromSeatIds($event, $cleanSeatIds->all())
            : [];

        $merged = collect($seatedItems)
            ->merge($manualItems)
            ->filter(fn (array $item) => (int) ($item['quantity'] ?? 0) > 0)
            ->values();

        if ($merged->isEmpty()) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Harap pilih minimal 1 tiket atau kursi.',
            ]);
        }

        return $merged
            ->map(fn (array $item, int $index) => [
                'harga_id' => (int) $item['harga_id'],
                'quantity' => (int) $item['quantity'],
                'order_by' => (int) ($item['order_by'] ?? ($index + 1)),
            ])
            ->values()
            ->all();
    }

    /**
     * Lock selected seats inside an active DB transaction while reserving tickets.
     *
     * @param  array<int, int|string>  $seatIds
     * @param  array<int, array{harga_id: int, quantity: int, order_by?: int}>  $items
     */
    public function lockSeatsForCartLocked(Event $event, Cart $cart, array $seatIds, array $items): Collection
    {
        $seatedHargaIds = $this->seatedHargaIds($event);
        if ($seatedHargaIds === []) {
            return collect();
        }

        $seatedItems = collect($items)
            ->filter(fn (array $item) => in_array((int) ($item['harga_id'] ?? 0), $seatedHargaIds, true))
            ->values();

        $cleanIds = collect($seatIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->unique()
            ->values();

        if ($seatedItems->isEmpty()) {
            if ($cleanIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'seat_ids' => 'Kursi yang dipilih tidak sesuai dengan daftar kategori tiket.',
                ]);
            }

            return collect();
        }

        if ($cleanIds->isEmpty()) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Silakan pilih kursi pada denah kursi terlebih dahulu.',
            ]);
        }

        $seats = EventSeat::query()
            ->where('event_uid', $event->uid)
            ->whereIn('id', $cleanIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($seats->count() !== $cleanIds->count()) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Kursi yang dipilih tidak ditemukan pada denah event ini.',
            ]);
        }

        $unavailable = $seats->first(fn (EventSeat $seat) => $seat->status !== EventSeat::STATUS_AVAILABLE);
        if ($unavailable) {
            throw ValidationException::withMessages([
                'seat_ids' => "Kursi {$unavailable->seat_code} sudah dipesan atau tidak tersedia.",
            ]);
        }

        $expectedCounts = $seatedItems
            ->mapWithKeys(fn (array $item) => [(int) $item['harga_id'] => (int) $item['quantity']])
            ->all();
        $seatCounts = $seats->groupBy('harga_id')
            ->map(fn (Collection $group) => $group->count())
            ->all();

        if ($expectedCounts != $seatCounts) {
            throw ValidationException::withMessages([
                'seat_ids' => 'Jumlah kursi yang dipilih harus sesuai dengan jumlah tiket kategori berkursi masing-masing.',
            ]);
        }

        EventSeat::query()
            ->whereIn('id', $cleanIds)
            ->update([
                'status' => EventSeat::STATUS_RESERVED,
                'cart_uid' => $cart->uid,
                'reserved_until' => $cart->expires_at,
                'updated_at' => now(),
            ]);

        return $seats->fresh();
    }

    public function releaseSeatsForCartLocked(Cart $cart): void
    {
        if (! Schema::hasTable('event_seats')) {
            return;
        }

        EventSeat::query()
            ->where('event_uid', $cart->event_uid)
            ->where('cart_uid', $cart->uid)
            ->where('status', EventSeat::STATUS_RESERVED)
            ->update([
                'status' => EventSeat::STATUS_AVAILABLE,
                'cart_uid' => null,
                'reserved_until' => null,
                'updated_at' => now(),
            ]);
    }

    public function markSeatsSoldForCartLocked(Cart $cart): void
    {
        if (! Schema::hasTable('event_seats')) {
            return;
        }

        EventSeat::query()
            ->where('event_uid', $cart->event_uid)
            ->where('cart_uid', $cart->uid)
            ->whereIn('status', [EventSeat::STATUS_RESERVED, EventSeat::STATUS_AVAILABLE])
            ->update([
                'status' => EventSeat::STATUS_SOLD,
                'reserved_until' => null,
                'updated_at' => now(),
            ]);
    }
}
