<?php

namespace App\Repository\Interfaces;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    /**
     * Paginate users matching the given filters.
     *
     * @param  array{search: string, role: ?string, status: ?string}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Get all web guard roles ordered by name.
     *
     * @return Collection<int, Role>
     */
    public function getRoles(): Collection;

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $userData
     */
    public function create(array $userData): User;

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $userData
     */
    public function update(User $user, array $userData): User;

    /**
     * Assign a single role to the user.
     */
    public function setRole(User $user, string $role): void;

    /**
     * Delete the user.
     */
    public function delete(User $user): bool;
}
