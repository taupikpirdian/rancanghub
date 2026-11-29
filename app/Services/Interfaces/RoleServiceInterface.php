<?php

namespace App\Services\Interfaces;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

interface RoleServiceInterface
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
     * Create a new role with optional permissions.
     *
     * @param  array<int, string>  $permissions
     */
    public function createRole(string $name, array $permissions = []): Role;

    /**
     * Update an existing role with permissions.
     *
     * @param  array<int, string>  $permissions
     */
    public function updateRole(Role $role, string $name, array $permissions = []): Role;

    /**
     * Delete a role.
     *
     * @throws ValidationException
     */
    public function deleteRole(Role $role): void;
}
