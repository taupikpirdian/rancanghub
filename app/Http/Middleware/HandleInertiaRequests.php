<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $isSuperAdmin = $user?->exists && $user->hasRole('superadmin');
        $canViewClients = $user?->exists && $user->can('view clients');
        $canCreateClients = $user?->exists && $user->can('create clients');
        $canUpdateClients = $user?->exists && $user->can('update clients');
        $canDeleteClients = $user?->exists && $user->can('delete clients');
        $canViewServiceCategories = $user?->exists && $user->can('view service categories');
        $canCreateServiceCategories = $user?->exists && $user->can('create service categories');
        $canUpdateServiceCategories = $user?->exists && $user->can('update service categories');
        $canDeleteServiceCategories = $user?->exists && $user->can('delete service categories');
        $canViewServiceCatalogs = $user?->exists && $user->can('view service catalogs');
        $canCreateServiceCatalogs = $user?->exists && $user->can('create service catalogs');
        $canUpdateServiceCatalogs = $user?->exists && $user->can('update service catalogs');
        $canDeleteServiceCatalogs = $user?->exists && $user->can('delete service catalogs');

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email']),
                'isSuperAdmin' => $isSuperAdmin,
                'canManagePermissions' => $isSuperAdmin,
                'canManageRoles' => $isSuperAdmin,
                'canManageUserManagement' => $isSuperAdmin,
                'canManageUsers' => $isSuperAdmin,
                'canManageMasterData' => $isSuperAdmin || $canViewClients,
                'canViewClients' => $canViewClients,
                'canCreateClients' => $canCreateClients,
                'canUpdateClients' => $canUpdateClients,
                'canDeleteClients' => $canDeleteClients,
                'canManageServices' => $canViewServiceCatalogs,
                'canViewServiceCategories' => $canViewServiceCategories,
                'canCreateServiceCategories' => $canCreateServiceCategories,
                'canUpdateServiceCategories' => $canUpdateServiceCategories,
                'canDeleteServiceCategories' => $canDeleteServiceCategories,
                'canViewServiceCatalogs' => $canViewServiceCatalogs,
                'canCreateServiceCatalogs' => $canCreateServiceCatalogs,
                'canUpdateServiceCatalogs' => $canUpdateServiceCatalogs,
                'canDeleteServiceCatalogs' => $canDeleteServiceCatalogs,
            ],
            'navigation' => [
                'home' => route('home', absolute: false),
                'about' => route('about', absolute: false),
                'clients' => route('clients.index', absolute: false),
                'infraSources' => route('infra.sources.index', absolute: false),
                'infraServers' => route('infra.servers.index', absolute: false),
                'serviceCatalogs' => route('services.catalogs.index', absolute: false),
                'serviceCategories' => route('services.categories.index', absolute: false),
                'login' => route('login', absolute: false),
                'logout' => route('logout', absolute: false),
                'users' => route('users.index', absolute: false),
                'roles' => route('roles.index', absolute: false),
                'permissions' => route('permissions.index', absolute: false),
            ],
        ];
    }
}
