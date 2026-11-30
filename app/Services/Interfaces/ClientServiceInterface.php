<?php

namespace App\Services\Interfaces;

use App\Models\Client;

interface ClientServiceInterface
{
    /**
     * Paginate clients for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getClients(array $filters, int $perPage = 10): array;

    /**
     * Get available options for client filters and forms.
     *
     * @return array{types: array<int, array{value: string, label: string}>, statuses: array<int, array{value: string, label: string}>}
     */
    public function getFormOptions(): array;

    /**
     * Create a new client.
     *
     * @param  array<string, mixed>  $data
     */
    public function createClient(array $data): Client;

    /**
     * Update an existing client.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateClient(Client $client, array $data): Client;

    /**
     * Update the status of a client.
     */
    public function updateStatus(Client $client, string $status): Client;

    /**
     * Soft-delete a client.
     */
    public function deleteClient(Client $client): void;
}
