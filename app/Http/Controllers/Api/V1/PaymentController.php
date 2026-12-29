<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Services\BookingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly BookingService $bookings)
    {
    }

    /**
     * POST /api/v1/payments/initiate
     * Returns a simulated bKash / Nagad / SSLCommerz payload for the showcase.
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'booking_code' => ['required', 'string', 'exists:bookings,code'],
            'gateway' => ['required', 'string', 'in:bkash,nagad,sslcommerz'],
        ]);

        $booking = Booking::where('code', $validated['booking_code'])->first();

        if ($booking->user_id !== $request->user()->id && $request->user()->role !== User::ROLE_ADMIN) {
            return $this->error('Forbidden. You cannot pay for this booking.', null, 403);
        }

        if ($booking->status !== Booking::STATUS_PENDING_PAYMENT) {
            return $this->error('This booking is not awaiting payment.', ['status' => $booking->status], 422);
        }

        if ($booking->hold_expires_at && $booking->hold_expires_at->isPast()) {
            return $this->error('The payment window has expired. Please hold seats again.', null, 422);
        }

        $gateway = strtolower($validated['gateway']);
        $reference = strtoupper($gateway).'-'.Str::upper(Str::random(10));

        $payment = Payment::create([
            'booking_id' => $booking->id,
            'gateway' => $gateway,
            'trx_id' => $reference,
            'amount' => $booking->total_amount,
            'status' => 'pending',
            'payload' => [
                'simulated' => true,
                'gateway' => $gateway,
                'amount' => (float) $booking->total_amount,
            ],
        ]);

        return $this->success([
            'gateway' => $gateway,
            'reference' => $reference,
            'trx_id' => $reference,
            'amount' => (float) $booking->total_amount,
            'currency' => 'BDT',
            'booking_code' => $booking->code,
            'payment' => $payment,
            'redirect_url' => url('/api/v1/payments/webhook'),
            'simulated' => true,
            'next_step' => 'POST /api/v1/payments/webhook with { gateway, trx_id: "'.$reference.'", status: "paid" } to simulate the gateway callback.',
        ], 'Payment initiated.', 201);
    }

    /**
     * POST /api/v1/payments/webhook
     * Idempotent on (gateway, trx_id): a duplicate callback returns 200 without
     * double-confirming the booking.
     */
    public function webhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gateway' => ['required', 'string', 'in:bkash,nagad,sslcommerz'],
            'trx_id' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string'],
            'amount' => ['nullable', 'numeric'],
            'booking_code' => ['nullable', 'string', 'exists:bookings,code'],
            'payload' => ['nullable', 'array'],
        ]);

        $gateway = strtolower($validated['gateway']);
        $trxId = $validated['trx_id'];
        $status = strtolower($validated['status'] ?? 'paid');
        $isPaid = in_array($status, ['paid', 'success', 'completed'], true);

        $existing = Payment::where('gateway', $gateway)->where('trx_id', $trxId)->first();

        // Already settled -> idempotent success, no double-confirm.
        if ($existing && $existing->status === 'paid') {
            return $this->success([
                'payment' => $existing,
                'booking' => $existing->booking,
                'idempotent' => true,
            ], 'Payment already processed.');
        }

        $booking = $existing?->booking;

        if (! $booking && ! empty($validated['booking_code'])) {
            $booking = Booking::where('code', $validated['booking_code'])->first();
        }

        if (! $booking) {
            return $this->error('No booking found for this transaction.', ['trx_id' => $trxId], 404);
        }

        if (! $isPaid) {
            $payment = $existing ?? new Payment([
                'booking_id' => $booking->id,
                'gateway' => $gateway,
                'trx_id' => $trxId,
            ]);

            $payment->fill([
                'booking_id' => $booking->id,
                'amount' => $validated['amount'] ?? $booking->total_amount,
                'status' => 'failed',
                'payload' => $validated['payload'] ?? $payment->payload,
            ])->save();

            return $this->success([
                'payment' => $payment,
                'booking' => $booking,
            ], 'Payment failed. Booking not confirmed.');
        }

        $payment = $this->bookings->confirm(
            $booking,
            $gateway,
            $trxId,
            (float) ($validated['amount'] ?? $booking->total_amount),
            $validated['payload'] ?? [],
        );

        return $this->success([
            'payment' => $payment,
            'booking' => $booking->refresh(),
            'idempotent' => false,
        ], 'Payment received. Booking confirmed.');
    }
}
