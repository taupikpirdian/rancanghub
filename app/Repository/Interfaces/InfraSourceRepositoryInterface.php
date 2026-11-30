<?php

namespace App\Repository\Interfaces;

use App\Models\InfraSource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InfraSourceRepositoryInterface
{
    /**
     * Paginate infrastructure sources matching the given filters.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, InfraSource>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Create a new infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InfraSource;

    /**
     * Update an existing infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(InfraSource $infraSource, array $data): InfraSource;

    /**
     * Check whether the source is used by any server.
     */
    public function hasServers(InfraSource $infraSource): bool;

    /**
     * Delete an infrastructure source.
     */
    public function delete(InfraSource $infraSource): bool;
}
