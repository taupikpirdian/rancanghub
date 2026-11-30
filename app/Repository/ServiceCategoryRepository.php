<?php

namespace App\Repository;

use App\Models\ServiceCategory;
use App\Repository\Interfaces\ServiceCategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ServiceCategoryRepository implements ServiceCategoryRepositoryInterface
{
    /**
     * Get all service categories ordered by name with catalog counts (including trashed).
     *
     * @return Collection<int, ServiceCategory>
     */
    public function allWithCatalogCounts(): Collection
    {
        return ServiceCategory::query()
            ->withCount([
                'catalogs as catalogs_count' => fn (Builder $query) => $query->withTrashed(),
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * Create a new service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ServiceCategory
    {
        return ServiceCategory::create($data);
    }

    /**
     * Update an existing service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ServiceCategory $serviceCategory, array $data): ServiceCategory
    {
        $serviceCategory->update($data);

        return $serviceCategory;
    }

    /**
     * Check whether the category is referenced by any catalog (including soft-deleted).
     */
    public function hasCatalogs(ServiceCategory $serviceCategory): bool
    {
        return $serviceCategory->catalogs()->withTrashed()->exists();
    }

    /**
     * Delete a service category.
     */
    public function delete(ServiceCategory $serviceCategory): bool
    {
        return (bool) $serviceCategory->delete();
    }
}
