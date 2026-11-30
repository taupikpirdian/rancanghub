<?php

namespace App\Repository;

use App\Models\InfraServer;
use App\Models\InfraSource;
use App\Repository\Interfaces\InfraServerRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class InfraServerRepository implements InfraServerRepositoryInterface
{
    /**
     * Paginate infrastructure servers matching the given filters, newest first.
     *
     * @param  array{search: string, type: ?string, source: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, InfraServer>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'];

        return InfraServer::query()
            ->with([
                'source:id,name,type',
                'parent:id,code,name,type',
                'children:id,parent_id,cpu_cores,ram_mb,storage_gb',
            ])
            ->withCount('children')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('code', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')
                ->orWhere('hostname', 'like', '%'.$search.'%')
                ->orWhere('ip_address', 'like', '%'.$search.'%')
                ->orWhere('management_ip', 'like', '%'.$search.'%')
                ->orWhere('operating_system', 'like', '%'.$search.'%')))
            ->when($filters['type'] !== null, fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['source'] === 'none', fn (Builder $query) => $query->whereNull('infra_source_id'))
            ->when($filters['source'] !== null && $filters['source'] !== 'none', fn (Builder $query) => $query->where('infra_source_id', (int) $filters['source']))
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get all sources ordered by name for select options.
     *
     * @return Collection<int, InfraSource>
     */
    public function getSources(): Collection
    {
        return InfraSource::query()
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'status']);
    }

    /**
     * Get potential parent servers ordered by name.
     *
     * @return Collection<int, InfraServer>
     */
    public function getParentCandidates(): Collection
    {
        return InfraServer::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type', 'infra_source_id']);
    }

    /**
     * Create a new infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InfraServer
    {
        return InfraServer::create($data);
    }

    /**
     * Update an existing infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(InfraServer $infraServer, array $data): InfraServer
    {
        $infraServer->update($data);

        return $infraServer;
    }

    /**
     * Check whether the server has child servers.
     */
    public function hasChildren(InfraServer $infraServer): bool
    {
        return $infraServer->children()->exists();
    }

    /**
     * Delete an infrastructure server.
     */
    public function delete(InfraServer $infraServer): bool
    {
        return (bool) $infraServer->delete();
    }
}
