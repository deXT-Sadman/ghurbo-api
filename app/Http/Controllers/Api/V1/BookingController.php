<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly BookingService $bookings)
    {
    }

    /**
     * POST /api/v1/bookings/hold
     * Holds seats for 15 minutes (status: pending_payment).
     */
    public function hold(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'departure_id' => ['required', 'integer', 'exists:package_departures,id'],
            'seats' => ['required', 'integer', 'min:1', 'max:20'],
            'traveler_details' => ['required', 'array', 'min:1'],
        ]);

        $booking = $this->bookings->hold(
            $request->user(),
            (int) $validated['departure_id'],
            (int) $validated['seats'],
            $validated['traveler_details'],
        );

        return $this->success(
            $booking->load('departure.package.destination'),
            'Booking held for '.BookingService::HOLD_MINUTES.' minutes.',
            201,
        );
    }

    /**
     * GET /api/v1/bookings
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 50);

        $bookings = $request->user()->bookings()
            ->with('departure.package.destination')
            ->latest()
            ->paginate($perPage);

        return $this->success(
            $bookings->items(),
            'Bookings retrieved.',
            200,
            [
                'current_page' => $bookings->currentPage(),
                'per_page' => $bookings->perPage(),
                'total' => $bookings->total(),
                'last_page' => $bookings->lastPage(),
            ],
        );
    }

    /**
     * GET /api/v1/bookings/{code}
     */
    public function show(Request $request, string $code): JsonResponse
    {
        $booking = Booking::query()
            ->where('code', $code)
            ->with(['departure.package.destination', 'payments'])
            ->first();

        if (! $booking) {
            return $this->error('Booking not found.', null, 404);
        }

        if (! $this->canAccess($request, $booking)) {
            return $this->error('Forbidden. You cannot view this booking.', null, 403);
        }

        return $this->success($booking, 'Booking retrieved.');
    }

    /**
     * POST /api/v1/bookings/{code}/cancel
     */
    public function cancel(Request $request, string $code): JsonResponse
    {
        $booking = Booking::where('code', $code)->first();

        if (! $booking) {
            return $this->error('Booking not found.', null, 404);
        }

        if (! $this->canAccess($request, $booking)) {
            return $this->error('Forbidden. You cannot cancel this booking.', null, 403);
        }

        $booking = $this->bookings->cancel($booking);

        return $this->success($booking->load('departure.package.destination'), 'Booking cancelled and seats released.');
    }

    /**
     * A booking is visible to its owner or an admin.
     */
    private function canAccess(Request $request, Booking $booking): bool
    {
        $user = $request->user();

        return $user->id === $booking->user_id || $user->role === User::ROLE_ADMIN;
    }
}
