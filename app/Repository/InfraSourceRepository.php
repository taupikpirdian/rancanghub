<?php

namespace App\Repository;

use App\Models\InfraSource;
use App\Repository\Interfaces\InfraSourceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class InfraSourceRepository implements InfraSourceRepositoryInterface
{
    /**
     * Paginate infrastructure sources matching the given filters, newest first.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, InfraSource>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'];

        return InfraSource::query()
            ->withCount('servers')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('website', 'like', '%'.$search.'%')
                ->orWhere('notes', 'like', '%'.$search.'%')))
            ->when($filters['type'] !== null, fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InfraSource
    {
        return InfraSource::create($data);
    }

    /**
     * Update an existing infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(InfraSource $infraSource, array $data): InfraSource
    {
        $infraSource->update($data);

        return $infraSource;
    }

    /**
     * Check whether the source is used by any server.
     */
    public function hasServers(InfraSource $infraSource): bool
    {
        return $infraSource->servers()->exists();
    }

    /**
     * Delete an infrastructure source.
     */
    public function delete(InfraSource $infraSource): bool
    {
        return (bool) $infraSource->delete();
    }
}
