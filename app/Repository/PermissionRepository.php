<?php

namespace App\Repository;

use App\Models\Permission;
use App\Repository\Interfaces\PermissionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class PermissionRepository implements PermissionRepositoryInterface
{
    /**
     * Get all web guard permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name', 'created_at', 'updated_at']);
    }

    /**
     * Create a new web guard permission.
     */
    public function create(string $name): Permission
    {
        return Permission::create(['name' => $name, 'guard_name' => 'web']);
    }

    /**
     * Update the permission name.
     */
    public function update(Permission $permission, string $name): Permission
    {
        $permission->update(['name' => $name]);

        return $permission;
    }

    /**
     * Delete the permission.
     */
    public function delete(Permission $permission): bool
    {
        return (bool) $permission->delete();
    }
}
