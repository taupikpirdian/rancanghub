<?php

namespace App\Repository\Interfaces;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;

interface RoleRepositoryInterface
{
    /**
     * Get all web guard roles with permissions and user count.
     *
     * @return Collection<int, Role>
     */
    public function getAllRolesWithPermissions(): Collection;

    /**
     * Get all available permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection;

    /**
     * Create a new role.
     */
    public function createRole(string $name): Role;

    /**
     * Update an existing role.
     */
    public function updateRole(Role $role, string $name): Role;

    /**
     * Sync permissions for a role.
     *
     * @param  array<int, string>  $permissions
     */
    public function syncPermissions(Role $role, array $permissions): void;

    /**
     * Delete the role.
     */
    public function deleteRole(Role $role): bool;
}
