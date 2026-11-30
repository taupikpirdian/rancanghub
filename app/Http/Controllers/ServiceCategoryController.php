<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceCategoryRequest;
use App\Http\Requests\UpdateServiceCategoryRequest;
use App\Http\Requests\UpdateServiceCategoryStatusRequest;
use App\Models\ServiceCategory;
use App\Services\Interfaces\ServiceCategoryServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ServiceCategoryController extends Controller
{
    public function __construct(
        private readonly ServiceCategoryServiceInterface $serviceCategoryService,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'categories' => $this->serviceCategoryService->getCategories(),
        ]);
    }

    public function store(StoreServiceCategoryRequest $request): RedirectResponse
    {
        $category = $this->serviceCategoryService->createCategory($request->categoryData());

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function update(UpdateServiceCategoryRequest $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->serviceCategoryService->updateCategory($serviceCategory, $request->categoryData());

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Kategori {$serviceCategory->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateServiceCategoryStatusRequest $request, ServiceCategory $serviceCategory): RedirectResponse
    {
        $this->serviceCategoryService->updateStatus($serviceCategory, $request->categoryStatus());

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', $request->categoryStatus() === ServiceCategory::STATUS_ACTIVE
                ? "Kategori {$serviceCategory->name} diaktifkan."
                : "Kategori {$serviceCategory->name} dinonaktifkan.");
    }

    public function destroy(ServiceCategory $serviceCategory): RedirectResponse
    {
        $name = $serviceCategory->name;

        try {
            $this->serviceCategoryService->deleteCategory($serviceCategory);
        } catch (ValidationException $exception) {
            return redirect()->route('services.catalogs.index')->withErrors($exception->errors());
        }

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Kategori {$name} berhasil dihapus.");
    }
}
