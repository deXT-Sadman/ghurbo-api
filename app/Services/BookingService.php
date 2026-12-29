<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\PackageDeparture;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Booking engine.
 *
 * All seat mutations (hold / release / confirm) live here so the controllers
 * stay thin and every seat change happens inside a DB transaction with a
 * row-level lock on the departure (lockForUpdate) to prevent overselling.
 */
class BookingService
{
    /** Seat hold lifetime, in minutes, while a booking is "pending_payment". */
    public const HOLD_MINUTES = 15;

    /**
     * Hold seats for a departure and create a "pending_payment" booking.
     *
     * @param  array<int, mixed>  $travelerDetails
     */
    public function hold(User $user, int $departureId, int $seats, array $travelerDetails = []): Booking
    {
        return DB::transaction(function () use ($user, $departureId, $seats, $travelerDetails) {
            // Row lock: concurrent holds on the same departure wait here.
            $departure = PackageDeparture::whereKey($departureId)->lockForUpdate()->first();

            if (! $departure) {
                throw ValidationException::withMessages([
                    'departure_id' => ['The selected departure does not exist.'],
                ]);
            }

            if ($departure->status !== 'open') {
                throw ValidationException::withMessages([
                    'departure_id' => ['This departure is not open for booking.'],
                ]);
            }

            if ($departure->seats_available < $seats) {
                throw ValidationException::withMessages([
                    'seats' => ["Only {$departure->seats_available} seat(s) remaining for this departure."],
                ]);
            }

            $departure->seats_available -= $seats;
            $departure->save();

            $unitPrice = $departure->price ?? $departure->package->price;

            return Booking::create([
                'code' => $this->generateCode(),
                'user_id' => $user->id,
                'departure_id' => $departure->id,
                'status' => Booking::STATUS_PENDING_PAYMENT,
                'seats' => $seats,
                'traveler_details' => $travelerDetails,
                'total_amount' => round(((float) $unitPrice) * $seats, 2),
                'hold_expires_at' => now()->addMinutes(self::HOLD_MINUTES),
            ]);
        });
    }

    /**
     * Cancel a booking and release its seats back to the departure.
     */
    public function cancel(Booking $booking): Booking
    {
        if (! $booking->isCancellable()) {
            throw ValidationException::withMessages([
                'booking' => ['This booking can no longer be cancelled.'],
            ]);
        }

        return DB::transaction(function () use ($booking) {
            $departure = PackageDeparture::whereKey($booking->departure_id)->lockForUpdate()->first();

            if ($departure) {
                $departure->seats_available = min(
                    $departure->seats_total,
                    $departure->seats_available + $booking->seats,
                );
                $departure->save();
            }

            $booking->status = Booking::STATUS_CANCELLED;
            $booking->save();

            return $booking->refresh();
        });
    }

    /**
     * Mark a payment as paid and confirm the booking (idempotent per gateway+trx).
     *
     * @param  array<string, mixed>  $payload
     */
    public function confirm(
        Booking $booking,
        string $gateway,
        string $trxId,
        float $amount,
        array $payload = [],
    ): Payment {
        return DB::transaction(function () use ($booking, $gateway, $trxId, $amount, $payload) {
            $payment = Payment::firstOrCreate(
                ['gateway' => $gateway, 'trx_id' => $trxId],
                [
                    'booking_id' => $booking->id,
                    'amount' => $amount,
                    'status' => 'paid',
                    'payload' => $payload,
                    'paid_at' => now(),
                ],
            );

            if (! $payment->wasRecentlyCreated) {
                $payment->fill([
                    'booking_id' => $payment->booking_id ?: $booking->id,
                    'amount' => $amount,
                    'status' => 'paid',
                    'payload' => $payload ?: $payment->payload,
                    'paid_at' => $payment->paid_at ?: now(),
                ])->save();
            }

            if ($booking->status === Booking::STATUS_PENDING_PAYMENT) {
                $booking->status = Booking::STATUS_CONFIRMED;
                $booking->hold_expires_at = null;
                $booking->save();
            }

            return $payment;
        });
    }

    /**
     * Unique human-friendly booking code, e.g. GHB-7K2Q9Z.
     */
    private function generateCode(): string
    {
        do {
            $code = 'GHB-'.Str::upper(Str::random(6));
        } while (Booking::where('code', $code)->exists());

        return $code;
    }
}
