<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyUserRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Interfaces\UserServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserServiceInterface $userService,
    ) {}

    public function index(Request $request): Response
    {
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', '')), 0, 100),
            'role' => $role !== '' && Role::query()->where('name', $role)->where('guard_name', 'web')->exists() ? $role : null,
            'status' => in_array($status, ['active', 'inactive'], true) ? $status : null,
        ];

        return Inertia::render('Users/Index', [
            'users' => $this->userService->getUsers($filters, $request->user()),
            'filters' => array_map(fn (?string $value): string => $value ?? '', $filters),
            'options' => $this->userService->getFormOptions($request->user()),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userService->createUser($request->userData(), $request->role());

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil ditambahkan.");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->updateUser($user, $request->userData(), $request->role());

        return redirect()->route('users.index')->with('success', "Data user {$user->name} berhasil diperbarui.");
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $this->userService->updateStatus($user, $request->isActive());

        return back()->with('success', $request->isActive() ? "Akun {$user->name} diaktifkan." : "Akun {$user->name} dinonaktifkan.");
    }

    public function destroy(DestroyUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->deleteUser($user);

        return redirect()->route('users.index')->with('success', "User {$user->name} berhasil dihapus.");
    }
}
