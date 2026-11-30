<?php

namespace App\Services\Interfaces;

use App\Models\ServiceCatalog;

interface ServiceCatalogServiceInterface
{
    /**
     * Paginate service catalogs for the index table along with metadata.
     *
     * @param  array{search: string, category: ?string, billing_type: ?string, billing_cycle: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getCatalogs(array $filters, int $perPage = 10): array;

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
    public function getFormOptions(): array;

    /**
     * Create a new service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCatalog(array $data): ServiceCatalog;

    /**
     * Update an existing service catalog.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCatalog(ServiceCatalog $serviceCatalog, array $data): ServiceCatalog;

    /**
     * Update the status of a service catalog.
     */
    public function updateStatus(ServiceCatalog $serviceCatalog, string $status): ServiceCatalog;

    /**
     * Soft-delete a service catalog.
     */
    public function deleteCatalog(ServiceCatalog $serviceCatalog): void;
}
