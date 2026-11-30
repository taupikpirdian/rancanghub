<?php

namespace App\Http\Requests;

use App\Models\ServiceCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create service categories') ?? false;
    }

    /**
     * Trim string inputs before validation.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'description', 'status'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $trimmed = trim($this->input($field));
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'string', Rule::in(ServiceCategory::STATUSES)],
        ];
    }

    /**
     * Get validated service category attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function categoryData(): array
    {
        $description = $this->validated('description');

        return [
            'name' => trim((string) $this->validated('name')),
            'description' => $description !== null ? trim((string) $description) : null,
            'status' => (string) $this->validated('status'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'description.max' => 'Deskripsi maksimal 2000 karakter.',
            'status.required' => 'Status kategori wajib dipilih.',
            'status.in' => 'Status kategori harus Aktif atau Nonaktif.',
        ];
    }
}
