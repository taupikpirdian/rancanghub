<?php

namespace App\Repository;

use App\Models\Role;
use App\Models\User;
use App\Repository\Interfaces\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    /**
     * Paginate users matching the given filters, newest first, with their roles.
     *
     * @param  array{search: string, role: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $search = $filters['search'];

        return User::query()
            ->with(['roles:id,name'])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')))
            ->when($filters['role'] !== null, fn (Builder $query) => $query->role($filters['role']))
            ->when($filters['status'] !== null, fn (Builder $query) => $query->where('is_active', $filters['status'] === 'active'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Get all web guard roles ordered by name.
     *
     * @return Collection<int, Role>
     */
    public function getRoles(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $userData
     */
    public function create(array $userData): User
    {
        return User::create($userData);
    }

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $userData
     */
    public function update(User $user, array $userData): User
    {
        $user->update($userData);

        return $user;
    }

    /**
     * Assign a single role to the user.
     */
    public function setRole(User $user, string $role): void
    {
        $user->syncRoles([$role]);
    }

    /**
     * Delete the user.
     */
    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }
}
