<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * El rechazo exige un motivo (HU-005 CA3).
 */
class RejectListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Indicá el motivo del rechazo.',
            'reason.min'      => 'El motivo debe tener al menos 10 caracteres para que el publicador pueda corregirla.',
            'reason.max'      => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
