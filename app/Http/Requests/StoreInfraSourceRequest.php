<?php

namespace App\Http\Requests;

use App\Models\InfraSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInfraSourceRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150', Rule::unique('infra_sources', 'name')],
            'type' => ['required', 'string', Rule::in(InfraSource::TYPES)],
            'website' => ['nullable', 'string', 'url', 'max:255'],
            'status' => ['required', 'string', Rule::in(InfraSource::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get validated source attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function sourceData(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'type' => (string) $this->validated('type'),
            'website' => $this->validated('website') ?: null,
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
            'name.required' => 'Nama source wajib diisi.',
            'name.unique' => 'Nama source sudah terdaftar.',
            'type.required' => 'Tipe source wajib dipilih.',
            'type.in' => 'Tipe source harus Internal atau External.',
            'website.url' => 'Format URL website tidak valid.',
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status tidak valid.',
        ];
    }
}
