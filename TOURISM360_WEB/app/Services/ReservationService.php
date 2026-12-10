<?php

namespace App\Services;

use App\Models\Destination;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class ReservationService
{
    public const HOLD_MINUTES = 15;

    public const MAX_QUANTITY = 50;

    /** @return Collection<int, stdClass> */
    public function availableSlots(Destination $destination): Collection
    {
        $now = CarbonImmutable::now('UTC');
        $allocations = $this->bookingsCountingAgainstQuota($now)
            ->selectRaw('service_slot_id, SUM(quantity) AS reserved_quantity')
            ->groupBy('service_slot_id');

        return DB::table('service_slots')
            ->join('products', 'products.id', '=', 'service_slots.product_id')
            ->leftJoinSub($allocations, 'allocations', 'allocations.service_slot_id', '=', 'service_slots.id')
            ->where('products.destination_id', $destination->id)
            ->where('products.active', true)
            ->where('service_slots.start_at', '>', $now)
            ->select('service_slots.id', 'service_slots.start_at', 'products.name', 'products.price')
            ->selectRaw('CAST(service_slots.quota AS DECIMAL(20,0)) - COALESCE(allocations.reserved_quantity, 0) AS available_quantity')
            ->orderBy('service_slots.start_at')
            ->get();
    }

    public function reserve(Destination $destination, int $userId, int $slotId, int $quantity, string $requestKey): int
    {
        return DB::transaction(function () use ($destination, $userId, $slotId, $quantity, $requestKey): int {
            // Serialize retries from the same user before synchronizing on the shared quota.
            DB::table('users')->where('id', $userId)->lockForUpdate()->sole(['id']);
            $slot = DB::table('service_slots')->where('id', $slotId)->lockForUpdate()->first();

            if ($slot === null) {
                throw ValidationException::withMessages(['service_slot_id' => 'Jadwal ini tidak tersedia.']);
            }

            $product = DB::table('products')
                ->where('id', $slot->product_id)
                ->where('destination_id', $destination->id)
                ->first();

            if ($product === null) {
                throw ValidationException::withMessages(['service_slot_id' => 'Jadwal ini tidak tersedia di destinasi ini.']);
            }

            $existing = DB::table('bookings')->where('user_id', $userId)->where('request_key', $requestKey)->first();
            if ($existing !== null) {
                if ((int) $existing->service_slot_id !== $slotId || (int) $existing->quantity !== $quantity) {
                    throw ValidationException::withMessages(['service_slot_id' => 'Muat ulang formulir untuk mengubah rincian reservasi ini.']);
                }

                return (int) $existing->id;
            }

            $now = CarbonImmutable::now('UTC');
            if (! $product->active || CarbonImmutable::parse($slot->start_at, 'UTC')->lte($now)) {
                throw ValidationException::withMessages(['service_slot_id' => 'Jadwal ini sudah ditutup. Pilih jadwal lain.']);
            }

            $reserved = $this->reservedQuantityForSlot($slotId, $now);
            if ($reserved + $quantity > $slot->quota) {
                throw ValidationException::withMessages(['quantity' => 'Kuota tidak mencukupi. Pilih jumlah atau jadwal lain.']);
            }

            $priceInCents = (int) round((float) $product->price * 100);
            $totalInCents = $priceInCents * $quantity;
            if ($totalInCents < 0 || $totalInCents > 99_999_999_999_999) {
                throw ValidationException::withMessages(['quantity' => 'Total reservasi di luar nilai yang dapat diproses.']);
            }

            return (int) DB::table('bookings')->insertGetId([
                'user_id' => $userId,
                'service_slot_id' => $slotId,
                'request_key' => $requestKey,
                'quantity' => $quantity,
                'total' => sprintf('%d.%02d', intdiv($totalInCents, 100), $totalInCents % 100),
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, attempts: 3);
    }

    public function simulatePayment(int $userId, int $bookingId, string $outcome): string
    {
        return DB::transaction(function () use ($userId, $bookingId, $outcome): string {
            $booking = DB::table('bookings')
                ->where('id', $bookingId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            abort_if($booking === null, 404);

            $existingOutcome = DB::table('payments')->where('booking_id', $bookingId)->value('status');
            if ($existingOutcome !== null) {
                return (string) $existingOutcome;
            }
            if ($booking->status !== 'pending') {
                return (string) $booking->status;
            }

            // Synchronize with new bookings before changing a quota hold or issuing tickets.
            $slot = DB::table('service_slots')->where('id', $booking->service_slot_id)->lockForUpdate()->sole();
            $now = CarbonImmutable::now('UTC');
            $booking->start_at = $slot->start_at;
            if ($this->holdEndsAt($booking)->lte($now)) {
                return 'expired';
            }

            DB::table('payments')->insert([
                'booking_id' => $bookingId,
                'amount' => $booking->total,
                'status' => $outcome,
                'simulated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $succeeded = $outcome === 'succeeded';
            DB::table('bookings')->where('id', $bookingId)->update([
                'status' => $succeeded ? 'confirmed' : 'cancelled',
                'updated_at' => $now,
            ]);

            if ($succeeded) {
                $tickets = [];
                for ($index = 0; $index < $booking->quantity; $index++) {
                    $token = bin2hex(random_bytes(32));
                    $tickets[] = [
                        'booking_id' => $bookingId,
                        'token_hash' => hash('sha256', $token),
                        'token_ciphertext' => Crypt::encryptString($token),
                        'status' => 'issued',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                DB::table('tickets')->insert($tickets);
            }

            return $outcome;
        }, attempts: 3);
    }

    public function status(stdClass $booking): string
    {
        if ($booking->status === 'pending' && $this->holdEndsAt($booking)->lte(CarbonImmutable::now('UTC'))) {
            return 'expired';
        }

        return $booking->status;
    }

    public function holdEndsAt(stdClass $booking): CarbonImmutable
    {
        $expiresAt = CarbonImmutable::parse($booking->created_at, 'UTC')->addMinutes(self::HOLD_MINUTES);

        return $expiresAt->min(CarbonImmutable::parse($booking->start_at, 'UTC'));
    }

    public function reservedQuantityForSlot(int $slotId, ?CarbonImmutable $now = null): int
    {
        return (int) $this->bookingsCountingAgainstQuota($now ?? CarbonImmutable::now('UTC'))
            ->where('service_slot_id', $slotId)
            ->sum('quantity');
    }

    private function bookingsCountingAgainstQuota(CarbonImmutable $now): Builder
    {
        return DB::table('bookings')->where(function (Builder $query) use ($now): void {
            $query->whereIn('status', ['confirmed', 'completed'])
                ->orWhere(function (Builder $query) use ($now): void {
                    $query->where('status', 'pending')
                        ->where('created_at', '>', $now->subMinutes(self::HOLD_MINUTES));
                });
        });
    }
}
