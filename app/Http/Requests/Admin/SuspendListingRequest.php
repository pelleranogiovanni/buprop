<?php

namespace App\Http\Requests\Admin;

/**
 * La suspensión de una publicación publicada también exige un motivo.
 */
class SuspendListingRequest extends RejectListingRequest
{
    public function messages(): array
    {
        return [
            'reason.required' => 'Indicá el motivo de la suspensión.',
            'reason.min'      => 'El motivo debe tener al menos 10 caracteres para que el publicador pueda corregirla.',
            'reason.max'      => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
