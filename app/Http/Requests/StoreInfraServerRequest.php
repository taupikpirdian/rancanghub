<?php

namespace App\Http\Requests;

use App\Models\InfraServer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInfraServerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::in(InfraServer::TYPES)],
            'infra_source_id' => ['nullable', 'integer', Rule::exists('infra_sources', 'id')],
            'parent_id' => ['nullable', 'integer', Rule::exists('infra_servers', 'id')],
            'hostname' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'ip'],
            'management_ip' => ['nullable', 'ip'],
            'location' => ['nullable', 'string', 'max:150'],
            'operating_system' => ['nullable', 'string', 'max:150'],
            'external_reference' => ['nullable', 'string', 'max:150'],
            'cpu_model' => ['nullable', 'string', 'max:150'],
            'cpu_cores' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'ram_gb' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'storage_gb' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['required', 'string', Rule::in(InfraServer::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get validated server attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function serverData(): array
    {
        $ramGb = $this->validated('ram_gb');

        return [
            'name' => (string) $this->validated('name'),
            'type' => (string) $this->validated('type'),
            'infra_source_id' => $this->validated('infra_source_id') !== null ? (int) $this->validated('infra_source_id') : null,
            'parent_id' => $this->validated('parent_id') !== null ? (int) $this->validated('parent_id') : null,
            'hostname' => $this->validated('hostname') ?: null,
            'ip_address' => $this->validated('ip_address') ?: null,
            'management_ip' => $this->validated('management_ip') ?: null,
            'location' => $this->validated('location') ?: null,
            'operating_system' => $this->validated('operating_system') ?: null,
            'external_reference' => $this->validated('external_reference') ?: null,
            'cpu_model' => $this->validated('cpu_model') ?: null,
            'cpu_cores' => $this->validated('cpu_cores') !== null && $this->validated('cpu_cores') !== '' ? $this->validated('cpu_cores') : null,
            'ram_mb' => $ramGb !== null && $ramGb !== '' ? (int) round((float) $ramGb * 1024) : null,
            'storage_gb' => $this->validated('storage_gb') !== null && $this->validated('storage_gb') !== '' ? $this->validated('storage_gb') : null,
            'status' => (string) $this->validated('status'),
            'notes' => $this->validated('notes') ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama server wajib diisi.',
            'type.required' => 'Tipe server wajib dipilih.',
            'type.in' => 'Tipe server tidak valid.',
            'infra_source_id.exists' => 'Source yang dipilih tidak ditemukan.',
            'parent_id.exists' => 'Parent server yang dipilih tidak ditemukan.',
            'ip_address.ip' => 'Format IP Address tidak valid.',
            'management_ip.ip' => 'Format Management IP tidak valid.',
            'cpu_cores.numeric' => 'CPU / vCPU harus berupa angka.',
            'cpu_cores.min' => 'CPU / vCPU minimal 0.',
            'ram_gb.numeric' => 'RAM (GB) harus berupa angka.',
            'ram_gb.min' => 'RAM (GB) minimal 0.',
            'storage_gb.numeric' => 'Storage (GB) harus berupa angka.',
            'storage_gb.min' => 'Storage (GB) minimal 0.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
        ];
    }
}
