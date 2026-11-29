<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $target = $this->targetUser();

        return ($this->user()?->hasRole('superadmin') ?? false)
            && $target !== null
            && $this->user()->canManageAccount($target);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $target = $this->targetUser();

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::default()],
            'role' => ['required', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Prevent self-deactivation or changing one's own role.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->targetUser();
                if ($target === null || $target->id !== $this->user()?->id) {
                    return;
                }

                if (! $this->boolean('is_active')) {
                    $validator->errors()->add('is_active', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                }

                $currentRole = $target->roles->first()?->name;
                if ($currentRole !== null && $this->input('role') !== $currentRole) {
                    $validator->errors()->add('role', 'Anda tidak dapat mengubah role akun Anda sendiri.');
                }
            },
        ];
    }

    /**
     * Get validated user attributes for persistence.
     *
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        $data = [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'is_active' => $this->boolean('is_active'),
        ];

        if (filled($this->validated('password'))) {
            $data['password'] = (string) $this->validated('password');
        }

        return $data;
    }

    public function role(): string
    {
        return (string) $this->validated('role');
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'role.required' => 'Role wajib dipilih.',
            'role.exists' => 'Role yang dipilih tidak valid.',
            'is_active.required' => 'Status akun wajib dipilih.',
        ];
    }

    protected function targetUser(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }
}
