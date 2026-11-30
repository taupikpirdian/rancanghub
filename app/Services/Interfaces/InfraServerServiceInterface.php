<?php

namespace App\Services\Interfaces;

use App\Models\InfraServer;
use Illuminate\Validation\ValidationException;

interface InfraServerServiceInterface
{
    /**
     * Paginate infrastructure servers for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, source: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getServers(array $filters, int $perPage = 10): array;

    /**
     * Get available options for server filters and forms.
     *
     * @return array{
     *     types: array<int, array{value: string, label: string}>,
     *     statuses: array<int, array{value: string, label: string}>,
     *     sources: array<int, array{id: int, name: string, type: string, status: string}>,
     *     parents: array<int, array{id: int, code: string, name: string, type: string, infra_source_id: ?int}>
     * }
     */
    public function getFormOptions(): array;

    /**
     * Create a new infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function createServer(array $data): InfraServer;

    /**
     * Update an existing infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateServer(InfraServer $infraServer, array $data): InfraServer;

    /**
     * Update the status of an infrastructure server.
     */
    public function updateStatus(InfraServer $infraServer, string $status): InfraServer;

    /**
     * Delete an infrastructure server.
     *
     * @throws ValidationException
     */
    public function deleteServer(InfraServer $infraServer): void;
}
