<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreServiceCatalogRequest;
use App\Http\Requests\UpdateServiceCatalogRequest;
use App\Http\Requests\UpdateServiceCatalogStatusRequest;
use App\Models\ServiceCatalog;
use App\Services\Interfaces\ServiceCatalogServiceInterface;
use App\Services\Interfaces\ServiceCategoryServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceCatalogController extends Controller
{
    public function __construct(
        private readonly ServiceCatalogServiceInterface $serviceCatalogService,
        private readonly ServiceCategoryServiceInterface $serviceCategoryService,
    ) {}

    public function index(Request $request): Response
    {
        $category = (string) $request->query('category', '');
        $billingType = (string) $request->query('billing_type', '');
        $billingCycle = (string) $request->query('billing_cycle', '');
        $status = (string) $request->query('status', '');

        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 100),
            'category' => ctype_digit($category) ? $category : null,
            'billing_type' => in_array($billingType, ServiceCatalog::BILLING_TYPES, true) ? $billingType : null,
            'billing_cycle' => in_array($billingCycle, ServiceCatalog::BILLING_CYCLES, true) ? $billingCycle : null,
            'status' => in_array($status, ServiceCatalog::STATUSES, true) ? $status : null,
        ];

        return Inertia::render('Services/Catalogs/Index', [
            'catalogs' => $this->serviceCatalogService->getCatalogs($filters),
            'categories' => $this->serviceCategoryService->getCategories(),
            'filters' => array_map(fn (?string $value): string => $value ?? '', $filters),
            'options' => $this->serviceCatalogService->getFormOptions(),
        ]);
    }

    public function store(StoreServiceCatalogRequest $request): RedirectResponse
    {
        $catalog = $this->serviceCatalogService->createCatalog($request->catalogData());

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Layanan {$catalog->name} berhasil ditambahkan.");
    }

    public function update(UpdateServiceCatalogRequest $request, ServiceCatalog $serviceCatalog): RedirectResponse
    {
        $this->serviceCatalogService->updateCatalog($serviceCatalog, $request->catalogData());

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Layanan {$serviceCatalog->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateServiceCatalogStatusRequest $request, ServiceCatalog $serviceCatalog): RedirectResponse
    {
        $this->serviceCatalogService->updateStatus($serviceCatalog, $request->catalogStatus());

        return back()->with('success', $request->catalogStatus() === ServiceCatalog::STATUS_ACTIVE
            ? "Layanan {$serviceCatalog->name} diaktifkan."
            : "Layanan {$serviceCatalog->name} dinonaktifkan.");
    }

    public function destroy(ServiceCatalog $serviceCatalog): RedirectResponse
    {
        $name = $serviceCatalog->name;
        $this->serviceCatalogService->deleteCatalog($serviceCatalog);

        return redirect()
            ->route('services.catalogs.index')
            ->with('success', "Layanan {$name} berhasil dihapus.");
    }
}
