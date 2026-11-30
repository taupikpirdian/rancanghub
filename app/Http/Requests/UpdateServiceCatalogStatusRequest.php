<?php

namespace App\Http\Requests;

use App\Models\ServiceCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceCatalogStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update service catalogs') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(ServiceCatalog::STATUSES)],
        ];
    }

    public function catalogStatus(): string
    {
        return (string) $this->validated('status');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status layanan wajib dipilih.',
            'status.in' => 'Status layanan harus Aktif atau Nonaktif.',
        ];
    }
}
