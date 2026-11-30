<?php

namespace App\Services;

use App\Models\Client;
use App\Repository\Interfaces\ClientRepositoryInterface;
use App\Services\Interfaces\ClientServiceInterface;

class ClientService implements ClientServiceInterface
{
    public function __construct(
        private readonly ClientRepositoryInterface $clientRepository,
    ) {}

    /**
     * Paginate clients for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getClients(array $filters, int $perPage = 10): array
    {
        $page = $this->clientRepository->paginate($filters, $perPage);

        return [
            'data' => $page->getCollection()->map(fn (Client $client): array => [
                'id' => $client->id,
                'code' => $client->code,
                'name' => $client->name,
                'type' => $client->type,
                'pic_name' => $client->pic_name,
                'phone' => $client->phone,
                'email' => $client->email,
                'billing_email' => $client->billing_email,
                'address' => $client->address,
                'tax_number' => $client->tax_number,
                'status' => $client->status,
                'notes' => $client->notes,
                'created_at' => $client->created_at?->toIso8601String(),
                'updated_at' => $client->updated_at?->toIso8601String(),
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
     * Get available options for client filters and forms.
     *
     * @return array{types: array<int, array{value: string, label: string}>, statuses: array<int, array{value: string, label: string}>}
     */
    public function getFormOptions(): array
    {
        return [
            'types' => [
                ['value' => Client::TYPE_INDIVIDUAL, 'label' => 'Individual'],
                ['value' => Client::TYPE_COMPANY, 'label' => 'Company'],
            ],
            'statuses' => [
                ['value' => Client::STATUS_ACTIVE, 'label' => 'Aktif'],
                ['value' => Client::STATUS_INACTIVE, 'label' => 'Nonaktif'],
            ],
        ];
    }

    /**
     * Create a new client.
     *
     * @param  array<string, mixed>  $data
     */
    public function createClient(array $data): Client
    {
        return $this->clientRepository->create($data);
    }

    /**
     * Update an existing client.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateClient(Client $client, array $data): Client
    {
        return $this->clientRepository->update($client, $data);
    }

    /**
     * Update the status of a client.
     */
    public function updateStatus(Client $client, string $status): Client
    {
        return $this->clientRepository->update($client, ['status' => $status]);
    }

    /**
     * Soft-delete a client.
     */
    public function deleteClient(Client $client): void
    {
        $this->clientRepository->delete($client);
    }
}
