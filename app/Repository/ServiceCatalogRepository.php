<?php

namespace App\Repository;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use App\Repository\Interfaces\ServiceCatalogRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ServiceCatalogRepository implements ServiceCatalogRepositoryInterface
{
    /**
     * Paginate service catalogs matching the given filters, newest first.
     *
     * @param  array{search: string, category: ?string, billing_type: ?string, billing_cycle: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, ServiceCatalog>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'];

        return ServiceCatalog::query()
            ->with(['category:id,name,status'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('code', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')
                ->orWhere('description', 'like', '%'.$search.'%')
                ->orWhereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', '%'.$search.'%'))))
            ->when($filters['category'] !== null, fn (Builder $query) => $query->where('service_category_id', (int) $filters['category']))
            ->when($filters['billing_type'] !== null, fn (Builder $query) => $query->where('billing_type', $filters['billing_type']))
            ->when($filters['billing_cycle'] !== null, fn (Builder $query) => $query->where('billing_cycle', $filters['billing_cycle']))
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get all categories ordered by name for options.
     *
     * @return Collection<int, ServiceCategory>
     */
    public function getCategoryOptions(): Collection
    {
        return ServiceCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'status']);
    }

    /**
     * Create a new service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ServiceCatalog
    {
        return ServiceCatalog::create($data);
    }

    /**
     * Update an existing service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ServiceCatalog $serviceCatalog, array $data): ServiceCatalog
    {
        $serviceCatalog->update($data);

        return $serviceCatalog;
    }

    /**
     * Soft-delete a service catalog.
     */
    public function delete(ServiceCatalog $serviceCatalog): bool
    {
        return (bool) $serviceCatalog->delete();
    }
}
