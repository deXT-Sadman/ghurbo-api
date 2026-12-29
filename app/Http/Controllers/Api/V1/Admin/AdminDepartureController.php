<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\PackageDeparture;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminDepartureController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/admin/departures  (filter: package_id, status)
     */
    public function index(Request $request): JsonResponse
    {
        $query = PackageDeparture::query()->with('package:id,title,slug');

        if ($request->filled('package_id')) {
            $query->where('package_id', $request->integer('package_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $departures = $query->orderBy('start_date')->paginate($perPage);

        return $this->success(
            $departures->items(),
            'Departures retrieved.',
            200,
            [
                'current_page' => $departures->currentPage(),
                'per_page' => $departures->perPage(),
                'total' => $departures->total(),
                'last_page' => $departures->lastPage(),
            ],
        );
    }

    /**
     * POST /api/v1/admin/departures
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'seats_total' => ['required', 'integer', 'min:1'],
            'seats_available' => ['nullable', 'integer', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:open,closed,sold_out'],
        ]);

        // Default remaining seats to the full capacity on creation.
        $validated['seats_available'] = $validated['seats_available'] ?? $validated['seats_total'];
        $validated['status'] = $validated['status'] ?? 'open';

        if ($validated['seats_available'] > $validated['seats_total']) {
            return $this->error('Validation failed.', [
                'seats_available' => ['The available seats may not be greater than the total seats.'],
            ], 422);
        }

        $departure = PackageDeparture::create($validated);

        return $this->success($departure->load('package'), 'Departure created.', 201);
    }

    /**
     * GET /api/v1/admin/departures/{departure}
     */
    public function show(PackageDeparture $departure): JsonResponse
    {
        return $this->success($departure->load('package'), 'Departure retrieved.');
    }

    /**
     * PUT/PATCH /api/v1/admin/departures/{departure}
     */
    public function update(Request $request, PackageDeparture $departure): JsonResponse
    {
        $validated = $request->validate([
            'package_id' => ['sometimes', 'integer', 'exists:packages,id'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'seats_total' => ['sometimes', 'integer', 'min:1'],
            'seats_available' => ['sometimes', 'integer', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['sometimes', 'string', 'in:open,closed,sold_out'],
        ]);

        $departure->update($validated);

        return $this->success($departure->fresh()->load('package'), 'Departure updated.');
    }

    /**
     * DELETE /api/v1/admin/departures/{departure}
     */
    public function destroy(PackageDeparture $departure): JsonResponse
    {
        $departure->delete();

        return $this->success(null, 'Departure deleted.');
    }
}
