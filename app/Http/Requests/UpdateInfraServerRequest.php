<?php

namespace App\Http\Requests;

use App\Models\InfraServer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class UpdateInfraServerRequest extends StoreInfraServerRequest
{
    /**
     * Prevent setting self or a descendant as the parent server.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $server = $this->route('infraServer');
                $parentId = $this->input('parent_id');

                if (! $server instanceof InfraServer || $parentId === null || $parentId === '') {
                    return;
                }

                $visited = [];
                $cursor = (int) $parentId;

                while ($cursor !== 0) {
                    if ($cursor === $server->id || isset($visited[$cursor])) {
                        $validator->errors()->add('parent_id', 'Parent server tidak boleh membentuk relasi melingkar.');

                        return;
                    }

                    $visited[$cursor] = true;
                    $cursor = (int) (InfraServer::query()->whereKey($cursor)->value('parent_id') ?? 0);
                }
            },
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
