<?php

namespace App\Http\Requests;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;

class UpdateServiceCatalogRequest extends StoreServiceCatalogRequest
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
        $catalog = $this->route('serviceCatalog');
        $currentCategoryId = $catalog instanceof ServiceCatalog ? $catalog->service_category_id : null;

        $rules = parent::rules();
        $rules['service_category_id'] = [
            'required',
            'integer',
            Rule::exists('service_categories', 'id')->where(function (Builder $query) use ($currentCategoryId): void {
                $query->where('status', ServiceCategory::STATUS_ACTIVE);

                if ($currentCategoryId !== null) {
                    $query->orWhere('id', $currentCategoryId);
                }
            }),
        ];

        return $rules;
    }
}
