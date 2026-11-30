<?php

namespace App\Repository\Interfaces;

use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Collection;

interface ServiceCategoryRepositoryInterface
{
    /**
     * Get all service categories ordered by name with catalog counts (including trashed).
     *
     * @return Collection<int, ServiceCategory>
     */
    public function allWithCatalogCounts(): Collection;

    /**
     * Create a new service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ServiceCategory;

    /**
     * Update an existing service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ServiceCategory $serviceCategory, array $data): ServiceCategory;

    /**
     * Check whether the category is referenced by any catalog (including soft-deleted).
     */
    public function hasCatalogs(ServiceCategory $serviceCategory): bool;

    /**
     * Delete a service category.
     */
    public function delete(ServiceCategory $serviceCategory): bool;
}
