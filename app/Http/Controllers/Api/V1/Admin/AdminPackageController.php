<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminPackageController extends Controller
{
    use ApiResponse;

    /**
     * GET /api/v1/admin/packages
     */
    public function index(Request $request): JsonResponse
    {
        $query = Package::query()->with('destination:id,name,slug');

        if ($request->filled('destination')) {
            $slug = $request->string('destination')->toString();
            $query->whereHas('destination', fn ($q) => $q->where('slug', $slug));
        }

        if ($request->filled('search')) {
            $term = $request->string('search')->toString();
            $query->where('title', 'like', "%{$term}%");
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $packages = $query->latest()->paginate($perPage);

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
     * POST /api/v1/admin/packages
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'integer', 'exists:destinations,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:packages,slug'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'cover_image_url' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? $this->uniqueSlug($validated['title']);

        $package = Package::create($validated);

        return $this->success($package->load('destination'), 'Package created.', 201);
    }

    /**
     * GET /api/v1/admin/packages/{package}
     */
    public function show(Package $package): JsonResponse
    {
        return $this->success($package->load(['destination', 'departures']), 'Package retrieved.');
    }

    /**
     * PUT/PATCH /api/v1/admin/packages/{package}
     */
    public function update(Request $request, Package $package): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => ['sometimes', 'integer', 'exists:destinations,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', Rule::unique('packages', 'slug')->ignore($package->id)],
            'description' => ['nullable', 'string'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'duration_days' => ['nullable', 'integer', 'min:1'],
            'cover_image_url' => ['nullable', 'string', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $package->update($validated);

        return $this->success($package->fresh()->load('destination'), 'Package updated.');
    }

    /**
     * DELETE /api/v1/admin/packages/{package}
     */
    public function destroy(Package $package): JsonResponse
    {
        $package->delete();

        return $this->success(null, 'Package deleted.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'package';
        $slug = $base;
        $i = 1;

        while (Package::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
