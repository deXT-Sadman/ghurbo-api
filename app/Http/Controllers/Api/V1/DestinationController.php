<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/destinations  (optional ?featured=1)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Destination::query()->where('is_active', true);

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        $destinations = $query->orderBy('name')->get();

        return $this->success($destinations, 'Destinations retrieved.');
    }

    /**
     * GET /api/v1/destinations/{slug}
     */
    public function show(string $slug): JsonResponse
    {
        $destination = Destination::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'packages' => fn ($query) => $query->where('is_active', true)->orderBy('price'),
            ])
            ->first();

        if (! $destination) {
            return $this->error('Destination not found.', null, 404);
        }

        return $this->success($destination, 'Destination retrieved.');
    }
}
