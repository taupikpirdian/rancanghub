<?php

namespace App\Services\Interfaces;

use App\Models\InfraSource;

interface InfraSourceServiceInterface
{
    /**
     * Paginate infrastructure sources for the index table along with metadata.
     *
     * @param  array{search: string, type: ?string, status: ?string}  $filters
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function getSources(array $filters, int $perPage = 10): array;

    /**
     * Get available options for source filters and forms.
     *
     * @return array{types: array<int, array{value: string, label: string}>, statuses: array<int, array{value: string, label: string}>}
     */
    public function getFormOptions(): array;

    /**
     * Create a new infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSource(array $data): InfraSource;

    /**
     * Update an existing infrastructure source.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSource(InfraSource $infraSource, array $data): InfraSource;

    /**
     * Update the status of an infrastructure source.
     */
    public function updateStatus(InfraSource $infraSource, string $status): InfraSource;

    /**
     * Delete an infrastructure source.
     */
    public function deleteSource(InfraSource $infraSource): void;
}
