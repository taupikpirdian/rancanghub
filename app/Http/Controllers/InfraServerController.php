<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInfraServerRequest;
use App\Http\Requests\UpdateInfraServerRequest;
use App\Http\Requests\UpdateInfraServerStatusRequest;
use App\Models\InfraServer;
use App\Services\Interfaces\InfraServerServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InfraServerController extends Controller
{
    public function __construct(
        private readonly InfraServerServiceInterface $infraServerService,
    ) {}

    public function index(Request $request): Response
    {
        $type = (string) $request->query('type', '');
        $source = (string) $request->query('source', '');
        $status = (string) $request->query('status', '');

        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 100),
            'type' => in_array($type, InfraServer::TYPES, true) ? $type : null,
            'source' => $source === 'none' || ctype_digit($source) ? $source : null,
            'status' => in_array($status, InfraServer::STATUSES, true) ? $status : null,
        ];

        return Inertia::render('Infra/Servers/Index', [
            'servers' => $this->infraServerService->getServers($filters),
            'filters' => array_map(fn (?string $value): string => $value ?? '', $filters),
            'options' => $this->infraServerService->getFormOptions(),
        ]);
    }

    public function store(StoreInfraServerRequest $request): RedirectResponse
    {
        $server = $this->infraServerService->createServer($request->serverData());

        return redirect()->route('infra.servers.index')->with('success', "Server {$server->name} berhasil ditambahkan.");
    }

    public function update(UpdateInfraServerRequest $request, InfraServer $infraServer): RedirectResponse
    {
        $this->infraServerService->updateServer($infraServer, $request->serverData());

        return redirect()->route('infra.servers.index')->with('success', "Server {$infraServer->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateInfraServerStatusRequest $request, InfraServer $infraServer): RedirectResponse
    {
        $this->infraServerService->updateStatus($infraServer, $request->serverStatus());

        return back()->with('success', $request->serverStatus() === InfraServer::STATUS_ACTIVE
            ? "Server {$infraServer->name} diaktifkan."
            : "Server {$infraServer->name} dinonaktifkan.");
    }

    public function destroy(InfraServer $infraServer): RedirectResponse
    {
        $name = $infraServer->name;

        try {
            $this->infraServerService->deleteServer($infraServer);
        } catch (ValidationException $exception) {
            return redirect()->route('infra.servers.index')->withErrors($exception->errors());
        }

        return redirect()->route('infra.servers.index')->with('success', "Server {$name} berhasil dihapus.");
    }
}
