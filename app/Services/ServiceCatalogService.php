<?php

namespace App\Services;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use App\Repository\Interfaces\ServiceCatalogRepositoryInterface;
use App\Services\Interfaces\ServiceCatalogServiceInterface;

class ServiceCatalogService implements ServiceCatalogServiceInterface
{
    public function __construct(
        private readonly ServiceCatalogRepositoryInterface $serviceCatalogRepository,
    ) {}

    /**
     * Paginate service catalogs for the index table along with metadata.
     *
     * @param  array{search: string, category: ?string, billing_type: ?string, billing_cycle: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getCatalogs(array $filters, int $perPage = 10): array
    {
        $page = $this->serviceCatalogRepository->paginate($filters, $perPage);

        return [
            'data' => $page->getCollection()->map(fn (ServiceCatalog $catalog): array => [
                'id' => $catalog->id,
                'code' => $catalog->code,
                'service_category_id' => $catalog->service_category_id,
                'category_name' => $catalog->category?->name,
                'category_status' => $catalog->category?->status,
                'name' => $catalog->name,
                'description' => $catalog->description,
                'billing_type' => $catalog->billing_type,
                'billing_cycle' => $catalog->billing_cycle,
                'billing_unit' => $catalog->billing_unit,
                'default_price' => $catalog->default_price,
                'currency' => $catalog->currency,
                'status' => $catalog->status,
                'notes' => $catalog->notes,
                'maintenance_items' => $catalog->maintenance_items ?? [],
                'created_at' => $catalog->created_at?->toIso8601String(),
                'updated_at' => $catalog->updated_at?->toIso8601String(),
            ])->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ];
    }

    /**
     * Get available options for service catalog filters and forms.
     *
     * @return array{
     *     billing_types: array<int, array{value: string, label: string}>,
     *     billing_cycles: array<int, array{value: string, label: string}>,
     *     billing_units: array<int, string>,
     *     currencies: array<int, string>,
     *     statuses: array<int, array{value: string, label: string}>,
     *     categories: array<int, array{id: int, name: string, status: string}>
     * }
     */
    public function getFormOptions(): array
    {
        return [
            'billing_types' => [
                ['value' => ServiceCatalog::BILLING_TYPE_RECURRING, 'label' => 'Recurring'],
                ['value' => ServiceCatalog::BILLING_TYPE_ONE_TIME, 'label' => 'One Time'],
            ],
            'billing_cycles' => [
                ['value' => ServiceCatalog::BILLING_CYCLE_MONTHLY, 'label' => 'Monthly'],
                ['value' => ServiceCatalog::BILLING_CYCLE_QUARTERLY, 'label' => 'Quarterly'],
                ['value' => ServiceCatalog::BILLING_CYCLE_SEMI_ANNUALLY, 'label' => 'Every 6 Months'],
                ['value' => ServiceCatalog::BILLING_CYCLE_YEARLY, 'label' => 'Yearly'],
            ],
            'billing_units' => ServiceCatalog::DEFAULT_BILLING_UNITS,
            'currencies' => ServiceCatalog::SUPPORTED_CURRENCIES,
            'statuses' => [
                ['value' => ServiceCatalog::STATUS_ACTIVE, 'label' => 'Aktif'],
                ['value' => ServiceCatalog::STATUS_INACTIVE, 'label' => 'Nonaktif'],
            ],
            'categories' => $this->serviceCatalogRepository->getCategoryOptions()
                ->map(fn (ServiceCategory $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'status' => $category->status,
                ])
                ->all(),
        ];
    }

    /**
     * Create a new service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCatalog(array $data): ServiceCatalog
    {
        return $this->serviceCatalogRepository->create($data);
    }

    /**
     * Update an existing service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCatalog(ServiceCatalog $serviceCatalog, array $data): ServiceCatalog
    {
        return $this->serviceCatalogRepository->update($serviceCatalog, $data);
    }

    /**
     * Update the status of a service catalog.
     */
    public function updateStatus(ServiceCatalog $serviceCatalog, string $status): ServiceCatalog
    {
        return $this->serviceCatalogRepository->update($serviceCatalog, ['status' => $status]);
    }

    /**
     * Soft-delete a service catalog.
     */
    public function deleteCatalog(ServiceCatalog $serviceCatalog): void
    {
        $this->serviceCatalogRepository->delete($serviceCatalog);
    }
}
