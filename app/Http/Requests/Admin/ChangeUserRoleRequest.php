<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\UserManagementService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cambio de rol (HU-003 CA1). Si pasa a inmobiliaria y no tiene nombre comercial, se pide.
 */
class ChangeUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $needsBusinessName = $this->input('role') === 'agency' && blank($target?->business_name);

        return [
            'role'          => ['required', Rule::in(UserManagementService::ROLES)],
            'business_name' => [$needsBusinessName ? 'required' : 'nullable', 'string', 'max:150'],
            'tax_id'        => ['nullable', 'string', 'regex:/^\d{2}-?\d{8}-?\d$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.required'          => 'Elegí el nuevo rol.',
            'role.in'                => 'El rol elegido no es válido.',
            'business_name.required' => 'Para pasar a inmobiliaria, ingresá el nombre comercial.',
            'tax_id.regex'           => 'El CUIT debe tener 11 dígitos (ej. 30-12345678-9).',
        ];
    }
}
