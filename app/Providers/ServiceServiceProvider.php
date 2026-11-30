<?php

namespace App\Providers;

use App\Services\ClientService;
use App\Services\InfraServerService;
use App\Services\InfraSourceService;
use App\Services\Interfaces\ClientServiceInterface;
use App\Services\Interfaces\InfraServerServiceInterface;
use App\Services\Interfaces\InfraSourceServiceInterface;
use App\Services\Interfaces\PermissionServiceInterface;
use App\Services\Interfaces\RoleServiceInterface;
use App\Services\Interfaces\ServiceCatalogServiceInterface;
use App\Services\Interfaces\ServiceCategoryServiceInterface;
use App\Services\Interfaces\UserServiceInterface;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\ServiceCatalogService;
use App\Services\ServiceCategoryService;
use App\Services\UserService;
use Illuminate\Support\ServiceProvider;

class ServiceServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ClientServiceInterface::class => ClientService::class,
        InfraServerServiceInterface::class => InfraServerService::class,
        InfraSourceServiceInterface::class => InfraSourceService::class,
        PermissionServiceInterface::class => PermissionService::class,
        RoleServiceInterface::class => RoleService::class,
        ServiceCatalogServiceInterface::class => ServiceCatalogService::class,
        ServiceCategoryServiceInterface::class => ServiceCategoryService::class,
        UserServiceInterface::class => UserService::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
