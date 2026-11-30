<?php

namespace App\Services;

use App\Models\InfraServer;
use App\Models\InfraSource;
use App\Repository\Interfaces\InfraServerRepositoryInterface;
use App\Services\Interfaces\InfraServerServiceInterface;
use Illuminate\Validation\ValidationException;

class InfraServerService implements InfraServerServiceInterface
{
    public const DELETE_BLOCKED_BY_CHILDREN = 'Server tidak dapat dihapus karena masih memiliki child instance.';

    public function __construct(
        private readonly InfraServerRepositoryInterface $infraServerRepository,
    ) {}

    /**
     * Paginate infrastructure servers for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, source: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getServers(array $filters, int $perPage = 10): array
    {
        $page = $this->infraServerRepository->paginate($filters, $perPage);

        return [
            'data' => $page->getCollection()->map(function (InfraServer $server): array {
                $childrenCount = (int) ($server->children_count ?? 0);
                $allocation = $childrenCount > 0 ? $server->allocationSummary() : null;

                return [
                    'id' => $server->id,
                    'code' => $server->code,
                    'name' => $server->name,
                    'type' => $server->type,
                    'infra_source_id' => $server->infra_source_id,
                    'source_name' => $server->source?->name,
                    'source_type' => $server->source?->type,
                    'parent_id' => $server->parent_id,
                    'parent_name' => $server->parent?->name,
                    'parent_code' => $server->parent?->code,
                    'hostname' => $server->hostname,
                    'ip_address' => $server->ip_address,
                    'management_ip' => $server->management_ip,
                    'location' => $server->location,
                    'operating_system' => $server->operating_system,
                    'external_reference' => $server->external_reference,
                    'cpu_model' => $server->cpu_model,
                    'cpu_cores' => $server->cpu_cores !== null ? (float) $server->cpu_cores : null,
                    'ram_mb' => $server->ram_mb,
                    'ram_gb' => $server->ram_mb !== null ? round($server->ram_mb / 1024, 2) : null,
                    'storage_gb' => $server->storage_gb !== null ? (float) $server->storage_gb : null,
                    'status' => $server->status,
                    'notes' => $server->notes,
                    'children_count' => $childrenCount,
                    'allocation' => $allocation !== null ? [
                        'vcpu' => $allocation['vcpu'],
                        'ram_gb' => round($allocation['ram_mb'] / 1024, 2),
                        'storage_gb' => $allocation['storage_gb'],
                        'cpu_overcommitted' => $allocation['cpu_overcommitted'],
                        'ram_overcommitted' => $allocation['ram_overcommitted'],
                    ] : null,
                    'can_delete' => $childrenCount === 0,
                    'delete_blocked_reason' => $childrenCount > 0 ? self::DELETE_BLOCKED_BY_CHILDREN : null,
                    'created_at' => $server->created_at?->toIso8601String(),
                    'updated_at' => $server->updated_at?->toIso8601String(),
                ];
            })->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
            ],
        ];
    }

    /**
     * Get available options for server filters and forms.
     *
     * @return array{
     *     types: array<int, array{value: string, label: string}>,
     *     statuses: array<int, array{value: string, label: string}>,
     *     sources: array<int, array{id: int, name: string, type: string, status: string}>,
     *     parents: array<int, array{id: int, code: string, name: string, type: string, infra_source_id: ?int}>
     * }
     */
    public function getFormOptions(): array
    {
        return [
            'types' => [
                ['value' => InfraServer::TYPE_PHYSICAL, 'label' => 'Physical / HomeServer'],
                ['value' => InfraServer::TYPE_VM, 'label' => 'VM'],
                ['value' => InfraServer::TYPE_LXC, 'label' => 'LXC'],
                ['value' => InfraServer::TYPE_DOCKER, 'label' => 'Docker'],
                ['value' => InfraServer::TYPE_VPS, 'label' => 'VPS'],
                ['value' => InfraServer::TYPE_SHARED_HOSTING, 'label' => 'Shared Hosting'],
            ],
            'statuses' => [
                ['value' => InfraServer::STATUS_PLANNED, 'label' => 'Planned'],
                ['value' => InfraServer::STATUS_ACTIVE, 'label' => 'Aktif'],
                ['value' => InfraServer::STATUS_INACTIVE, 'label' => 'Nonaktif'],
                ['value' => InfraServer::STATUS_RETIRED, 'label' => 'Retired'],
            ],
            'sources' => $this->infraServerRepository->getSources()
                ->map(fn (InfraSource $source): array => [
                    'id' => $source->id,
                    'name' => $source->name,
                    'type' => $source->type,
                    'status' => $source->status,
                ])
                ->all(),
            'parents' => $this->infraServerRepository->getParentCandidates()
                ->map(fn (InfraServer $server): array => [
                    'id' => $server->id,
                    'code' => $server->code,
                    'name' => $server->name,
                    'type' => $server->type,
                    'infra_source_id' => $server->infra_source_id,
                ])
                ->all(),
        ];
    }

    /**
     * Create a new infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function createServer(array $data): InfraServer
    {
        return $this->infraServerRepository->create($data);
    }

    /**
     * Update an existing infrastructure server.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateServer(InfraServer $infraServer, array $data): InfraServer
    {
        return $this->infraServerRepository->update($infraServer, $data);
    }

    /**
     * Update the status of an infrastructure server.
     */
    public function updateStatus(InfraServer $infraServer, string $status): InfraServer
    {
        return $this->infraServerRepository->update($infraServer, ['status' => $status]);
    }

    /**
     * Delete an infrastructure server.
     *
     * @throws ValidationException
     */
    public function deleteServer(InfraServer $infraServer): void
    {
        if ($this->infraServerRepository->hasChildren($infraServer)) {
            throw ValidationException::withMessages([
                'server' => self::DELETE_BLOCKED_BY_CHILDREN,
            ]);
        }

        $this->infraServerRepository->delete($infraServer);
    }
}
