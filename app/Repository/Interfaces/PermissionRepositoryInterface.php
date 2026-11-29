<?php

namespace App\Repository\Interfaces;

use App\Models\Permission;
use Illuminate\Database\Eloquent\Collection;

interface PermissionRepositoryInterface
{
    /**
     * Get all web guard permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection;

    /**
     * Create a new web guard permission.
     */
    public function create(string $name): Permission;

    /**
     * Update the permission name.
     */
    public function update(Permission $permission, string $name): Permission;

    /**
     * Delete the permission.
     */
    public function delete(Permission $permission): bool;
}
