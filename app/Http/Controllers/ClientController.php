<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Requests\UpdateClientStatusRequest;
use App\Models\Client;
use App\Services\Interfaces\ClientServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function __construct(
        private readonly ClientServiceInterface $clientService,
    ) {}

    public function index(Request $request): Response
    {
        $type = (string) $request->query('type', '');
        $status = (string) $request->query('status', '');

        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 100),
            'type' => in_array($type, Client::TYPES, true) ? $type : null,
            'status' => in_array($status, Client::STATUSES, true) ? $status : null,
        ];

        return Inertia::render('Clients/Index', [
            'clients' => $this->clientService->getClients($filters),
            'filters' => array_map(fn (?string $value): string => $value ?? '', $filters),
            'options' => $this->clientService->getFormOptions(),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = $this->clientService->createClient($request->clientData());

        return redirect()->route('clients.index')->with('success', "Client {$client->name} berhasil ditambahkan.");
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $this->clientService->updateClient($client, $request->clientData());

        return redirect()->route('clients.index')->with('success', "Client {$client->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateClientStatusRequest $request, Client $client): RedirectResponse
    {
        $this->clientService->updateStatus($client, $request->clientStatus());

        return back()->with('success', $request->clientStatus() === Client::STATUS_ACTIVE
            ? "Client {$client->name} diaktifkan."
            : "Client {$client->name} dinonaktifkan.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        $name = $client->name;
        $this->clientService->deleteClient($client);

        return redirect()->route('clients.index')->with('success', "Client {$name} berhasil dihapus.");
    }
}
