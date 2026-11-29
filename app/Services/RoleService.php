<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Repository\Interfaces\RoleRepositoryInterface;
use App\Services\Interfaces\RoleServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class RoleService implements RoleServiceInterface
{
    public function __construct(
        private readonly RoleRepositoryInterface $roleRepository,
    ) {}

    /**
     * Get all web guard roles with permissions and user count.
     *
     * @return Collection<int, Role>
     */
    public function getAllRolesWithPermissions(): Collection
    {
        return $this->roleRepository->getAllRolesWithPermissions();
    }

    /**
     * Get all available permissions.
     *
     * @return Collection<int, Permission>
     */
    public function getAllPermissions(): Collection
    {
        return $this->roleRepository->getAllPermissions();
    }

    /**
     * Create a new role with optional permissions.
     *
     * @param  array<int, string>  $permissions
     */
    public function createRole(string $name, array $permissions = []): Role
    {
        $role = $this->roleRepository->createRole($name);

        if (! empty($permissions)) {
            $this->roleRepository->syncPermissions($role, $permissions);
        }

        return $role;
    }

    /**
     * Update an existing role with permissions.
     *
     * @param  array<int, string>  $permissions
     */
    public function updateRole(Role $role, string $name, array $permissions = []): Role
    {
        $role = $this->roleRepository->updateRole($role, $name);
        $this->roleRepository->syncPermissions($role, $permissions);

        return $role;
    }

    /**
     * Delete a role with business validation check.
     *
     * @throws ValidationException
     */
    public function deleteRole(Role $role): void
    {
        if ($role->name === 'superadmin') {
            throw ValidationException::withMessages([
                'role' => 'Role superadmin tidak boleh dihapus.',
            ]);
        }

        $this->roleRepository->deleteRole($role);
    }
}
