<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * Datos mínimos por tipo de cuenta (HU-001 CA3) y respaldatorios de inmobiliaria (CA4).
     */
    public function rules(): array
    {
        return [
            'first_name'     => ['required', 'string', 'max:100'],
            'last_name'      => ['required', 'string', 'max:100'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'          => ['required', 'string', 'max:30'],
            'role'           => ['required', 'in:owner,agency,tenant'],
            'password'       => ['required', 'string', Password::defaults(), 'confirmed'],
            'business_name'  => ['exclude_unless:role,agency', 'required', 'string', 'max:150'],
            'tax_id'         => ['exclude_unless:role,agency', 'required', 'string', 'regex:/^\d{2}-?\d{8}-?\d$/'],
            'license_number' => ['exclude_unless:role,agency', 'nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required'    => 'Ingresá tu nombre.',
            'last_name.required'     => 'Ingresá tu apellido.',
            'email.required'         => 'Ingresá tu email.',
            'email.email'            => 'Ingresá un email válido.',
            'email.unique'           => 'Ya existe una cuenta registrada con este email.',
            'phone.required'         => 'Ingresá un teléfono de contacto.',
            'role.required'          => 'Elegí el tipo de cuenta.',
            'role.in'                => 'El tipo de cuenta no es válido.',
            'password.required'      => 'Ingresá una contraseña.',
            'password.confirmed'     => 'Las contraseñas no coinciden.',
            'password.min'           => 'La contraseña debe tener al menos 8 caracteres.',
            'password.mixed'         => 'La contraseña debe tener al menos una mayúscula y una minúscula.',
            'password.numbers'       => 'La contraseña debe tener al menos un número.',
            'password.symbols'       => 'La contraseña debe tener al menos un carácter especial.',
            'business_name.required' => 'Ingresá el nombre comercial de la inmobiliaria.',
            'tax_id.required'        => 'Ingresá el CUIT de la inmobiliaria.',
            'tax_id.regex'           => 'El CUIT debe tener 11 dígitos (ej. 30-12345678-9).',
        ];
    }
}
