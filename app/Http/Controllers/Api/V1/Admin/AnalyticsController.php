<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Payment;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/admin/analytics
     */
    public function index(): JsonResponse
    {
        $topDestinations = Destination::query()
            ->join('packages', 'packages.destination_id', '=', 'destinations.id')
            ->join('package_departures', 'package_departures.package_id', '=', 'packages.id')
            ->join('bookings', 'bookings.departure_id', '=', 'package_departures.id')
            ->where('bookings.status', Booking::STATUS_CONFIRMED)
            ->groupBy('destinations.id', 'destinations.name', 'destinations.slug')
            ->orderByDesc('seats_sold')
            ->limit(5)
            ->get([
                'destinations.id',
                'destinations.name',
                'destinations.slug',
                DB::raw('COUNT(bookings.id) as bookings_count'),
                DB::raw('COALESCE(SUM(bookings.seats), 0) as seats_sold'),
                DB::raw('COALESCE(SUM(bookings.total_amount), 0) as revenue'),
            ]);

        return $this->success([
            'total_revenue' => (float) Payment::where('status', 'paid')->sum('amount'),
            'confirmed_bookings' => Booking::where('status', Booking::STATUS_CONFIRMED)->count(),
            'seats_sold' => (int) Booking::where('status', Booking::STATUS_CONFIRMED)->sum('seats'),
            'total_bookings' => Booking::count(),
            'pending_bookings' => Booking::where('status', Booking::STATUS_PENDING_PAYMENT)->count(),
            'cancelled_bookings' => Booking::where('status', Booking::STATUS_CANCELLED)->count(),
            'top_destinations' => $topDestinations,
        ], 'Analytics retrieved.');
    }
}
