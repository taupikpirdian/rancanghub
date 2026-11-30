<?php

namespace App\Repository\Interfaces;

use App\Models\InfraServer;
use App\Models\InfraSource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InfraServerRepositoryInterface
{
    /**
     * Paginate infrastructure servers matching the given filters.
     *
     * @param  array{search: string, type: ?string, source: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, InfraServer>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Get all sources ordered by name for select options.
     *
     * @return Collection<int, InfraSource>
     */
    public function getSources(): Collection;

    /**
     * Get potential parent servers ordered by name.
     *
     * @return Collection<int, InfraServer>
     */
    public function getParentCandidates(): Collection;

    /**
     * Create a new infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InfraServer;

    /**
     * Update an existing infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(InfraServer $infraServer, array $data): InfraServer;

    /**
     * Check whether the server has child servers.
     */
    public function hasChildren(InfraServer $infraServer): bool;

    /**
     * Delete an infrastructure server.
     */
    public function delete(InfraServer $infraServer): bool;
}
