<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/packages
     * Filters: destination, division, min_price, max_price, days, search, sort, page, per_page.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Package::query()
            ->where('is_active', true)
            ->with('destination:id,name,slug,division,image_url');

        if ($request->filled('destination')) {
            $slug = $request->string('destination')->toString();
            $query->whereHas('destination', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('division')) {
            $division = $request->string('division')->toString();
            $query->whereHas('destination', fn ($q) => $q->where('division', $division));
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->float('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->float('max_price'));
        }

        if ($request->filled('days')) {
            $query->where('duration_days', $request->integer('days'));
        }

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        match ($request->string('sort')->toString()) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'duration_asc' => $query->orderBy('duration_days'),
            'duration_desc' => $query->orderByDesc('duration_days'),
            default => $query->latest(),
        };

        $perPage = min(max($request->integer('per_page', 12), 1), 50);
        $packages = $query->paginate($perPage);

        return $this->success(
            $packages->items(),
            'Packages retrieved.',
            200,
            [
                'current_page' => $packages->currentPage(),
                'per_page' => $packages->perPage(),
                'total' => $packages->total(),
                'last_page' => $packages->lastPage(),
            ],
        );
    }

    /**
     * GET /api/v1/packages/{slug}
     * Eager loads destination, upcoming departures and reviews + average rating.
     */
    public function show(string $slug): JsonResponse
    {
        $package = Package::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with([
                'destination',
                'departures' => fn ($query) => $query
                    ->where('status', 'open')
                    ->whereDate('start_date', '>=', now()->toDateString())
                    ->orderBy('start_date'),
                'reviews' => fn ($query) => $query
                    ->where('is_published', true)
                    ->with('user:id,name')
                    ->latest(),
            ])
            ->first();

        if (! $package) {
            return $this->error('Package not found.', null, 404);
        }

        $payload = $package->toArray();
        $payload['average_rating'] = $package->reviews->isEmpty()
            ? null
            : round((float) $package->reviews->avg('rating'), 2);
        $payload['reviews_count'] = $package->reviews->count();

        return $this->success($payload, 'Package retrieved.');
    }
}
