<?php

namespace App\Services\Interfaces;

use App\Models\User;

interface UserServiceInterface
{
    /**
     * Paginate users for the index table along with metadata.
     *
     * @param  array{search: string, role: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getUsers(array $filters, User $actor, int $perPage = 10): array;

    /**
     * Get available form and filter options for the actor.
     *
     * @return array{roles: array<int, string>, filterRoles: array<int, string>}
     */
    public function getFormOptions(User $actor): array;

    /**
     * Create a new user with a single assigned role.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data, string $role): User;

    /**
     * Update an existing user and their assigned role.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data, string $role): User;

    /**
     * Activate or deactivate a user account.
     */
    public function updateStatus(User $user, bool $isActive): User;

    /**
     * Deactivate and soft-delete a user account.
     */
    public function deleteUser(User $user): void;
}
