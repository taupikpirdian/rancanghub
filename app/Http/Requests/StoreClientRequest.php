<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create clients') ?? false;
    }

    /**
     * Trim string inputs before running validation rules.
     */
    protected function prepareForValidation(): void
    {
        $fields = [
            'name',
            'type',
            'pic_name',
            'phone',
            'email',
            'billing_email',
            'address',
            'tax_number',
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
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', Rule::in(Client::TYPES)],
            'pic_name' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'billing_email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', Rule::in(Client::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Get validated client attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function clientData(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'type' => (string) $this->validated('type'),
            'pic_name' => $this->nullableTrimmedString('pic_name'),
            'phone' => $this->nullableTrimmedString('phone'),
            'email' => $this->nullableTrimmedString('email'),
            'billing_email' => $this->nullableTrimmedString('billing_email'),
            'address' => $this->nullableTrimmedString('address'),
            'tax_number' => $this->nullableTrimmedString('tax_number'),
            'status' => (string) $this->validated('status'),
            'notes' => $this->nullableTrimmedString('notes'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama client wajib diisi.',
            'name.max' => 'Nama client maksimal 150 karakter.',
            'type.required' => 'Tipe client wajib dipilih.',
            'type.in' => 'Tipe client harus Individual atau Company.',
            'pic_name.max' => 'Nama PIC maksimal 150 karakter.',
            'phone.max' => 'Nomor telepon / WhatsApp maksimal 30 karakter.',
            'email.email' => 'Format email utama tidak valid.',
            'email.max' => 'Email utama maksimal 255 karakter.',
            'billing_email.email' => 'Format email penagihan tidak valid.',
            'billing_email.max' => 'Email penagihan maksimal 255 karakter.',
            'address.max' => 'Alamat maksimal 2000 karakter.',
            'tax_number.max' => 'Nomor NPWP / pajak maksimal 50 karakter.',
            'status.required' => 'Status client wajib dipilih.',
            'status.in' => 'Status client harus Aktif atau Nonaktif.',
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
}
