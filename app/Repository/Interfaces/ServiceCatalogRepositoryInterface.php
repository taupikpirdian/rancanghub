<?php

namespace App\Repository\Interfaces;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ServiceCatalogRepositoryInterface
{
    /**
     * Paginate service catalogs matching the given filters.
     *
     * @param  array{search: string, category: ?string, billing_type: ?string, billing_cycle: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, ServiceCatalog>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Get all categories ordered by name for options.
     *
     * @return Collection<int, ServiceCategory>
     */
    public function getCategoryOptions(): Collection;

    /**
     * Create a new service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ServiceCatalog;

    /**
     * Update an existing service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ServiceCatalog $serviceCatalog, array $data): ServiceCatalog;

    /**
     * Soft-delete a service catalog.
     */
    public function delete(ServiceCatalog $serviceCatalog): bool;
}
