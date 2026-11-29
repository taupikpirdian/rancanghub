<?php

namespace App\Services\Interfaces;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

interface PermissionServiceInterface
{
    /**
     * Get all web guard permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection;

    /**
     * Create a new permission.
     */
    public function createPermission(string $name): Permission;

    /**
     * Update an existing permission.
     */
    public function updatePermission(Permission $permission, string $name): Permission;

    /**
     * Delete a permission.
     */
    public function deletePermission(Permission $permission): bool;
}
