<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ListingFormRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreListingRequest extends FormRequest
{
    use ListingFormRules;

    public function authorize(): bool
    {
        // Solo propietarios e inmobiliarias publican propiedades (HU-004).
        return $this->authorizedPublisher();
    }

    public function rules(): array
    {
        return [
            ...$this->listingRules(),
            'images'            => ['required', 'array', 'min:1', 'max:'.self::MAX_IMAGES],
            'cover_image_index' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return $this->listingMessages();
    }
}
