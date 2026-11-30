<?php

namespace App\Http\Requests;

use App\Models\InfraSource;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateInfraSourceRequest extends StoreInfraSourceRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $source = $this->route('infraSource');
        $sourceId = $source instanceof InfraSource ? $source->id : null;

        return [
            'name' => ['required', 'string', 'max:150', Rule::unique('infra_sources', 'name')->ignore($sourceId)],
            'type' => ['required', 'string', Rule::in(InfraSource::TYPES)],
            'website' => ['nullable', 'string', 'url', 'max:255'],
            'status' => ['required', 'string', Rule::in(InfraSource::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
