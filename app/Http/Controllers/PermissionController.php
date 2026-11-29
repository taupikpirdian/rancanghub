<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Services\Interfaces\PermissionServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionServiceInterface $permissionService,
    ) {}

    public function index(): Response
    {
        return Inertia::render('Permissions/Index', [
            'permissions' => $this->permissionService->getAllPermissions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:125', Rule::unique('permissions')->where('guard_name', 'web')],
        ]);

        $this->permissionService->createPermission($validated['name']);

        return redirect()->route('permissions.index')->with('success', 'Permission berhasil dibuat.');
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        abort_unless($permission->guard_name === 'web', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:125', Rule::unique('permissions')->where('guard_name', 'web')->ignore($permission->id)],
        ]);

        $this->permissionService->updatePermission($permission, $validated['name']);

        return redirect()->route('permissions.index')->with('success', 'Permission berhasil diubah.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        abort_unless($permission->guard_name === 'web', 404);

        $this->permissionService->deletePermission($permission);

        return redirect()->route('permissions.index')->with('success', 'Permission berhasil dihapus.');
    }
}
