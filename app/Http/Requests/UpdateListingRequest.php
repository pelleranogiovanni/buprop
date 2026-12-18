<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ListingFormRules;
use App\Models\Listing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateListingRequest extends FormRequest
{
    use ListingFormRules;

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('listing')) ?? false;
    }

    public function rules(): array
    {
        return [
            ...$this->listingRules(),
            'images'              => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            'removed_image_ids'   => ['array'],
            'removed_image_ids.*' => ['uuid'],
            // "existing:{image_id}" o "new:{índice}"
            'cover_image'         => ['nullable', 'string', 'regex:/^(existing:[0-9a-f-]{36}|new:\d+)$/'],
        ];
    }

    public function messages(): array
    {
        return $this->listingMessages();
    }

    /**
     * La publicación debe quedar con entre 1 y 5 imágenes.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Listing $listing */
                $listing = $this->route('listing');
                $removed = (array) $this->input('removed_image_ids', []);

                $remaining = $listing->property->images()
                    ->whereNotIn('image_id', $removed)
                    ->count();
                $total = $remaining + count((array) $this->file('images', []));

                if ($total < 1) {
                    $validator->errors()->add('images', 'La publicación debe tener al menos una imagen.');
                } elseif ($total > self::MAX_IMAGES) {
                    $validator->errors()->add('images', 'Podés tener hasta '.self::MAX_IMAGES.' imágenes.');
                }
            },
        ];
    }
}
