<?php

namespace App\Repository\Interfaces;

use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ClientRepositoryInterface
{
    /**
     * Paginate clients matching the given filters.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Client>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Create a new client.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Client;

    /**
     * Update an existing client.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Client $client, array $data): Client;

    /**
     * Soft-delete a client.
     */
    public function delete(Client $client): bool;
}
