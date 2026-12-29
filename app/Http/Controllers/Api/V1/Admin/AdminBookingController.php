<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/admin/bookings  (filter: status, search: code)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Booking::query()
            ->with(['user:id,name,email', 'departure.package.destination']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where('code', 'like', "%{$term}%");
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $bookings = $query->latest()->paginate($perPage);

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
     * GET /api/v1/admin/bookings/{code}
     */
    public function show(string $code): JsonResponse
    {
        $booking = Booking::query()
            ->where('code', $code)
            ->with(['user:id,name,email', 'departure.package.destination', 'payments'])
            ->first();

        if (! $booking) {
            return $this->error('Booking not found.', null, 404);
        }

        return $this->success($booking, 'Booking retrieved.');
    }
}
