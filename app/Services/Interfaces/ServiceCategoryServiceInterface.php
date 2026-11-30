<?php

namespace App\Services\Interfaces;

use App\Models\ServiceCategory;

interface ServiceCategoryServiceInterface
{
    /**
     * Get all service categories formatted for modal management.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array;

    /**
     * Create a new service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): ServiceCategory;

    /**
     * Update an existing service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(ServiceCategory $serviceCategory, array $data): ServiceCategory;

    /**
     * Update the status of a service category.
     */
    public function updateStatus(ServiceCategory $serviceCategory, string $status): ServiceCategory;

    /**
     * Delete a service category if unused by any catalog.
     */
    public function deleteCategory(ServiceCategory $serviceCategory): void;
}
