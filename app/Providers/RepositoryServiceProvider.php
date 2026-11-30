<?php

namespace App\Providers;

use App\Repository\ClientRepository;
use App\Repository\InfraServerRepository;
use App\Repository\InfraSourceRepository;
use App\Repository\Interfaces\ClientRepositoryInterface;
use App\Repository\Interfaces\InfraServerRepositoryInterface;
use App\Repository\Interfaces\InfraSourceRepositoryInterface;
use App\Repository\Interfaces\PermissionRepositoryInterface;
use App\Repository\Interfaces\RoleRepositoryInterface;
use App\Repository\Interfaces\ServiceCatalogRepositoryInterface;
use App\Repository\Interfaces\ServiceCategoryRepositoryInterface;
use App\Repository\Interfaces\UserRepositoryInterface;
use App\Repository\PermissionRepository;
use App\Repository\RoleRepository;
use App\Repository\ServiceCatalogRepository;
use App\Repository\ServiceCategoryRepository;
use App\Repository\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ClientRepositoryInterface::class => ClientRepository::class,
        InfraServerRepositoryInterface::class => InfraServerRepository::class,
        InfraSourceRepositoryInterface::class => InfraSourceRepository::class,
        PermissionRepositoryInterface::class => PermissionRepository::class,
        RoleRepositoryInterface::class => RoleRepository::class,
        ServiceCatalogRepositoryInterface::class => ServiceCatalogRepository::class,
        ServiceCategoryRepositoryInterface::class => ServiceCategoryRepository::class,
        UserRepositoryInterface::class => UserRepository::class,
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
