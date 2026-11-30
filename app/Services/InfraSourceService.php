<?php

namespace App\Services;

use App\Models\InfraSource;
use App\Repository\Interfaces\InfraSourceRepositoryInterface;
use App\Services\Interfaces\InfraSourceServiceInterface;

class InfraSourceService implements InfraSourceServiceInterface
{
    public function __construct(
        private readonly InfraSourceRepositoryInterface $infraSourceRepository,
    ) {}

    /**
     * Paginate infrastructure sources for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getSources(array $filters, int $perPage = 10): array
    {
        $page = $this->infraSourceRepository->paginate($filters, $perPage);

        return [
            'data' => $page->getCollection()->map(function (InfraSource $source): array {
                return [
                    'id' => $source->id,
                    'name' => $source->name,
                    'type' => $source->type,
                    'website' => $source->website,
                    'notes' => $source->notes,
                    'status' => $source->status,
                    'created_at' => $source->created_at?->toIso8601String(),
                    'updated_at' => $source->updated_at?->toIso8601String(),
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
     * Get available options for source filters and forms.
     *
     * @return array{types: array<int, array{value: string, label: string}>, statuses: array<int, array{value: string, label: string}>}
     */
    public function getFormOptions(): array
    {
        return [
            'types' => [
                ['value' => InfraSource::TYPE_INTERNAL, 'label' => 'Internal'],
                ['value' => InfraSource::TYPE_EXTERNAL, 'label' => 'External'],
            ],
            'statuses' => [
                ['value' => InfraSource::STATUS_ACTIVE, 'label' => 'Aktif'],
                ['value' => InfraSource::STATUS_INACTIVE, 'label' => 'Nonaktif'],
            ],
        ];
    }

    /**
     * Create a new infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSource(array $data): InfraSource
    {
        return $this->infraSourceRepository->create($data);
    }

    /**
     * Update an existing infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSource(InfraSource $infraSource, array $data): InfraSource
    {
        return $this->infraSourceRepository->update($infraSource, $data);
    }

    /**
     * Update the status of an infrastructure source.
     */
    public function updateStatus(InfraSource $infraSource, string $status): InfraSource
    {
        return $this->infraSourceRepository->update($infraSource, ['status' => $status]);
    }

    /**
     * Delete an infrastructure source.
     */
    public function deleteSource(InfraSource $infraSource): void
    {
        $this->infraSourceRepository->delete($infraSource);
    }
}
