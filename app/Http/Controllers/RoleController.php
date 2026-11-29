<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\Interfaces\RoleServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleServiceInterface $roleService,
    ) {}

    /**
     * Display a listing of the roles.
     */
    public function index(): Response
    {
        return Inertia::render('Roles/Index', [
            'roles' => $this->roleService->getAllRolesWithPermissions(),
            'permissions' => $this->roleService->getAllPermissions(),
        ]);
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:125', Rule::unique('roles')->where('guard_name', 'web')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        $this->roleService->createRole($validated['name'], $validated['permissions'] ?? []);

        return redirect()->route('roles.index')->with('success', 'Role berhasil dibuat.');
    }

    /**
     * Update the specified role in storage.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:125', Rule::unique('roles')->where('guard_name', 'web')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')->where('guard_name', 'web')],
        ]);

        $this->roleService->updateRole($role, $validated['name'], $validated['permissions'] ?? []);

        return redirect()->route('roles.index')->with('success', 'Role berhasil diubah.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Role $role): RedirectResponse
    {
        abort_unless($role->guard_name === 'web', 404);

        try {
            $this->roleService->deleteRole($role);
        } catch (ValidationException $e) {
            return redirect()->route('roles.index')->with('error', $e->errors()['role'][0] ?? 'Role tidak boleh dihapus.');
        }

        return redirect()->route('roles.index')->with('success', 'Role berhasil dihapus.');
    }
}
