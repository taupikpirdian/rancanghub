<?php

namespace App\Services;

use App\Models\Permission;
use App\Repository\Interfaces\PermissionRepositoryInterface;
use App\Services\Interfaces\PermissionServiceInterface;
use Illuminate\Database\Eloquent\Collection;

class PermissionService implements PermissionServiceInterface
{
    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository,
    ) {}

    /**
     * Get all web guard permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection
    {
        return $this->permissionRepository->getAllPermissions();
    }

    /**
     * Create a new permission.
     */
    public function createPermission(string $name): Permission
    {
        return $this->permissionRepository->create($name);
    }

    /**
     * Update an existing permission.
     */
    public function updatePermission(Permission $permission, string $name): Permission
    {
        return $this->permissionRepository->update($permission, $name);
    }

    /**
     * Delete a permission.
     */
    public function deletePermission(Permission $permission): bool
    {
        return $this->permissionRepository->delete($permission);
    }
}
