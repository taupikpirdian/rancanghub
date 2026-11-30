<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInfraSourceRequest;
use App\Http\Requests\UpdateInfraSourceRequest;
use App\Http\Requests\UpdateInfraSourceStatusRequest;
use App\Models\InfraSource;
use App\Services\Interfaces\InfraSourceServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InfraSourceController extends Controller
{
    public function __construct(
        private readonly InfraSourceServiceInterface $infraSourceService,
    ) {}

    public function index(Request $request): Response
    {
        $type = (string) $request->query('type', '');
        $status = (string) $request->query('status', '');

        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 100),
            'type' => in_array($type, InfraSource::TYPES, true) ? $type : null,
            'status' => in_array($status, InfraSource::STATUSES, true) ? $status : null,
        ];

        return Inertia::render('Infra/Sources/Index', [
            'sources' => $this->infraSourceService->getSources($filters),
            'filters' => array_map(fn (?string $value): string => $value ?? '', $filters),
            'options' => $this->infraSourceService->getFormOptions(),
        ]);
    }

    public function store(StoreInfraSourceRequest $request): RedirectResponse
    {
        $source = $this->infraSourceService->createSource($request->sourceData());

        return redirect()->route('infra.sources.index')->with('success', "Source {$source->name} berhasil ditambahkan.");
    }

    public function update(UpdateInfraSourceRequest $request, InfraSource $infraSource): RedirectResponse
    {
        $this->infraSourceService->updateSource($infraSource, $request->sourceData());

        return redirect()->route('infra.sources.index')->with('success', "Source {$infraSource->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateInfraSourceStatusRequest $request, InfraSource $infraSource): RedirectResponse
    {
        $this->infraSourceService->updateStatus($infraSource, $request->sourceStatus());

        return back()->with('success', $request->sourceStatus() === InfraSource::STATUS_ACTIVE
            ? "Source {$infraSource->name} diaktifkan."
            : "Source {$infraSource->name} dinonaktifkan.");
    }

    public function destroy(InfraSource $infraSource): RedirectResponse
    {
        $name = $infraSource->name;

        try {
            $this->infraSourceService->deleteSource($infraSource);
        } catch (ValidationException $exception) {
            return redirect()->route('infra.sources.index')->withErrors($exception->errors());
        }

        return redirect()->route('infra.sources.index')->with('success', "Source {$name} berhasil dihapus.");
    }
}
