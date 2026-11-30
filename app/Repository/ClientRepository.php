<?php

namespace App\Repository;

use App\Models\Client;
use App\Repository\Interfaces\ClientRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ClientRepository implements ClientRepositoryInterface
{
    /**
     * Paginate clients matching the given filters, newest first.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, Client>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'];

        return Client::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('code', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')
                ->orWhere('pic_name', 'like', '%'.$search.'%')
                ->orWhere('phone', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('billing_email', 'like', '%'.$search.'%')))
            ->when($filters['type'] !== null, fn (Builder $query) => $query->where('type', $filters['type']))
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('status', $filters['status']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Create a new client.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Client
    {
        return Client::create($data);
    }

    /**
     * Update an existing client.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Client $client, array $data): Client
    {
        $client->update($data);

        return $client;
    }

    /**
     * Soft-delete a client.
     */
    public function delete(Client $client): bool
    {
        return (bool) $client->delete();
    }
}
