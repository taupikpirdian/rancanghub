<?php

namespace App\Repository;

use App\Models\Permission;
use App\Models\Role;
use App\Repository\Interfaces\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class RoleRepository implements RoleRepositoryInterface
{
    /**
     * Get all web guard roles with permissions and user count.
     *
     * @return Collection<int, Role>
     */
    public function getAllRolesWithPermissions(): Collection
    {
        return Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get(['id', 'name', 'guard_name', 'created_at', 'updated_at']);
    }

    /**
     * Get all available permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Create a new role.
     */
    public function createRole(string $name): Role
    {
        return Role::create([
            'name' => $name,
            'guard_name' => 'web',
        ]);
    }

    /**
     * Update an existing role.
     */
    public function updateRole(Role $role, string $name): Role
    {
        $role->update(['name' => $name]);

        return $role;
    }

    /**
     * Sync permissions for a role.
     *
     * @param  array<int, string>  $permissions
     */
    public function syncPermissions(Role $role, array $permissions): void
    {
        $role->syncPermissions($permissions);
    }

    /**
     * Delete the role.
     */
    public function deleteRole(Role $role): bool
    {
        return (bool) $role->delete();
    }
}
