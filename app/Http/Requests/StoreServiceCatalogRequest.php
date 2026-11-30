<?php

namespace App\Http\Requests;

use App\Models\ServiceCatalog;
use App\Models\ServiceCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceCatalogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create service catalogs') ?? false;
    }

    /**
     * Trim string inputs before running validation rules.
     */
    protected function prepareForValidation(): void
    {
        $fields = [
            'name',
            'description',
            'billing_type',
            'billing_cycle',
            'billing_unit',
            'default_price',
            'currency',
            'status',
            'notes',
        ];

        $normalized = [];

        foreach ($fields as $field) {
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
            'service_category_id' => [
                'required',
                'integer',
                Rule::exists('service_categories', 'id')->where('status', ServiceCategory::STATUS_ACTIVE),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'billing_type' => ['required', 'string', Rule::in(ServiceCatalog::BILLING_TYPES)],
            'billing_cycle' => [
                Rule::requiredIf(fn (): bool => $this->input('billing_type') === ServiceCatalog::BILLING_TYPE_RECURRING),
                Rule::prohibitedIf(fn (): bool => $this->input('billing_type') === ServiceCatalog::BILLING_TYPE_ONE_TIME),
                'nullable',
                'string',
                Rule::in(ServiceCatalog::BILLING_CYCLES),
            ],
            'billing_unit' => ['required', 'string', 'max:50'],
            'default_price' => ['nullable', 'numeric', 'min:0', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'currency' => ['required', 'string', 'size:3', 'uppercase', Rule::in(ServiceCatalog::SUPPORTED_CURRENCIES)],
            'status' => ['required', 'string', Rule::in(ServiceCatalog::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'maintenance_items' => ['nullable', 'array', 'list', 'max:50'],
            'maintenance_items.*' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * Get validated service catalog attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function catalogData(): array
    {
        $billingType = (string) $this->validated('billing_type');

        return [
            'service_category_id' => (int) $this->validated('service_category_id'),
            'name' => trim((string) $this->validated('name')),
            'description' => $this->nullableTrimmedString('description'),
            'billing_type' => $billingType,
            'billing_cycle' => $billingType === ServiceCatalog::BILLING_TYPE_ONE_TIME
                ? null
                : (string) $this->validated('billing_cycle'),
            'billing_unit' => trim((string) $this->validated('billing_unit')),
            'default_price' => $this->normalizedPrice($this->validated('default_price')),
            'currency' => (string) $this->validated('currency'),
            'status' => (string) $this->validated('status'),
            'notes' => $this->nullableTrimmedString('notes'),
            'maintenance_items' => array_map(
                static fn (string $item): string => trim($item),
                $this->validated('maintenance_items') ?? [],
            ),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'maintenance_items.array' => 'Detail maintenance harus berupa daftar.',
            'maintenance_items.list' => 'Detail maintenance harus berupa daftar berurutan.',
            'maintenance_items.max' => 'Detail maintenance maksimal 50 item.',
            'maintenance_items.*.required' => 'Detail maintenance wajib diisi atau hapus baris yang kosong.',
            'maintenance_items.*.string' => 'Detail maintenance harus berupa teks.',
            'maintenance_items.*.max' => 'Setiap detail maintenance maksimal 2000 karakter.',
            'service_category_id.required' => 'Kategori layanan wajib dipilih.',
            'service_category_id.exists' => 'Kategori layanan tidak ditemukan atau tidak aktif.',
            'name.required' => 'Nama layanan wajib diisi.',
            'name.max' => 'Nama layanan maksimal 150 karakter.',
            'description.max' => 'Deskripsi maksimal 2000 karakter.',
            'billing_type.required' => 'Tipe penagihan wajib dipilih.',
            'billing_type.in' => 'Tipe penagihan tidak valid.',
            'billing_cycle.required' => 'Siklus penagihan wajib dipilih untuk layanan Recurring.',
            'billing_cycle.prohibited' => 'Siklus penagihan harus dikosongkan untuk layanan One Time.',
            'billing_cycle.in' => 'Siklus penagihan tidak valid.',
            'billing_unit.required' => 'Satuan penagihan wajib diisi.',
            'billing_unit.max' => 'Satuan penagihan maksimal 50 karakter.',
            'default_price.numeric' => 'Harga referensi harus berupa angka.',
            'default_price.min' => 'Harga referensi tidak boleh bernilai negatif.',
            'default_price.regex' => 'Harga referensi maksimal 16 digit dan 2 angka di belakang koma.',
            'currency.required' => 'Mata uang wajib dipilih.',
            'currency.size' => 'Kode mata uang harus terdiri dari 3 karakter.',
            'currency.uppercase' => 'Kode mata uang harus menggunakan huruf kapital.',
            'currency.in' => 'Mata uang tidak didukung.',
            'status.required' => 'Status layanan wajib dipilih.',
            'status.in' => 'Status layanan harus Aktif atau Nonaktif.',
            'notes.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }

    private function nullableTrimmedString(string $key): ?string
    {
        $value = $this->validated($key);

        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizedPrice(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $raw = trim((string) $value);

        if (! str_contains($raw, '.')) {
            return $raw.'.00';
        }

        [$integer, $fraction] = explode('.', $raw, 2);
        $integer = $integer === '' ? '0' : $integer;

        return $integer.'.'.str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
