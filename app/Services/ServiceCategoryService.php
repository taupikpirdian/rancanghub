<?php

namespace App\Services;

use App\Models\ServiceCategory;
use App\Repository\Interfaces\ServiceCategoryRepositoryInterface;
use App\Services\Interfaces\ServiceCategoryServiceInterface;
use Illuminate\Validation\ValidationException;

class ServiceCategoryService implements ServiceCategoryServiceInterface
{
    public const DELETE_BLOCKED_BY_CATALOGS = 'Kategori tidak dapat dihapus karena masih digunakan oleh layanan pada katalog.';

    public function __construct(
        private readonly ServiceCategoryRepositoryInterface $serviceCategoryRepository,
    ) {}

    /**
     * Get all service categories formatted for modal management.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCategories(): array
    {
        return $this->serviceCategoryRepository->allWithCatalogCounts()
            ->map(function (ServiceCategory $category): array {
                $catalogsCount = (int) ($category->catalogs_count ?? 0);

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'status' => $category->status,
                    'catalogs_count' => $catalogsCount,
                    'can_delete' => $catalogsCount === 0,
                    'delete_blocked_reason' => $catalogsCount > 0 ? self::DELETE_BLOCKED_BY_CATALOGS : null,
                    'created_at' => $category->created_at?->toIso8601String(),
                    'updated_at' => $category->updated_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * Create a new service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): ServiceCategory
    {
        return $this->serviceCategoryRepository->create($data);
    }

    /**
     * Update an existing service category.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(ServiceCategory $serviceCategory, array $data): ServiceCategory
    {
        return $this->serviceCategoryRepository->update($serviceCategory, $data);
    }

    /**
     * Update the status of a service category.
     */
    public function updateStatus(ServiceCategory $serviceCategory, string $status): ServiceCategory
    {
        return $this->serviceCategoryRepository->update($serviceCategory, ['status' => $status]);
    }

    /**
     * Delete a service category if unused by any catalog.
     *
     * @throws ValidationException
     */
    public function deleteCategory(ServiceCategory $serviceCategory): void
    {
        if ($this->serviceCategoryRepository->hasCatalogs($serviceCategory)) {
            throw ValidationException::withMessages([
                'category' => self::DELETE_BLOCKED_BY_CATALOGS,
            ]);
        }

        $this->serviceCategoryRepository->delete($serviceCategory);
    }
}
