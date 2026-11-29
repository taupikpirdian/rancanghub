<?php

namespace App\Services;

use App\Models\User;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Services\Interfaces\UserServiceInterface;
use Illuminate\Support\Facades\DB;

class UserService implements UserServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
    ) {}

    /**
     * Paginate users for the index table along with metadata.
     *
     * @param  array{search: string, role: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getUsers(array $filters, User $actor, int $perPage = 10): array
    {
        $page = $this->userRepository->paginate($filters, $perPage);

        return [
            'data' => $page->getCollection()->map(function (User $user) use ($actor): array {
                $role = $user->roles->first()?->name;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_active' => $user->is_active,
                    'role' => $role,
                    'is_self' => $user->id === $actor->id,
                    'can_manage' => $actor->canManageAccount($user),
                    'can_delete' => $actor->canDeleteAccount($user),
                    'created_at' => $user->created_at?->toIso8601String(),
                    'updated_at' => $user->updated_at?->toIso8601String(),
                ];
            })->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ];
    }

    /**
     * Get available form and filter options for the actor.
     *
     * @return array{roles: array<int, string>, filterRoles: array<int, string>}
     */
    public function getFormOptions(User $actor): array
    {
        $roles = $this->userRepository->getRoles()->pluck('name');

        return [
            'roles' => $roles->filter(fn (string $role): bool => $actor->canAssignRole($role))->values()->all(),
            'filterRoles' => $roles->all(),
        ];
    }

    /**
     * Create a new user with a single assigned role.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUser(array $data, string $role): User
    {
        return DB::transaction(function () use ($data, $role): User {
            $user = $this->userRepository->create($data);
            $this->userRepository->setRole($user, $role);

            return $user;
        });
    }

    /**
     * Update an existing user and their assigned role.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data, string $role): User
    {
        return DB::transaction(function () use ($user, $data, $role): User {
            $this->userRepository->update($user, $data);
            $this->userRepository->setRole($user, $role);

            return $user;
        });
    }

    /**
     * Activate or deactivate a user account.
     */
    public function updateStatus(User $user, bool $isActive): User
    {
        return $this->userRepository->update($user, ['is_active' => $isActive]);
    }

    /**
     * Deactivate and soft-delete a user account.
     */
    public function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->userRepository->update($user, ['is_active' => false]);
            $this->userRepository->delete($user);
        });
    }
}
