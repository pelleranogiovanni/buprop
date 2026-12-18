<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo propietarios e inmobiliarias publican propiedades (HU-004).
        return $this->user()?->hasAnyRole(['owner', 'agency']) ?? false;
    }

    public function rules(): array
    {
        return [
            'title'             => ['required', 'string', 'max:200'],
            'description'       => ['required', 'string', 'max:5000'],
            'property_type'     => ['required', 'in:house,apartment,commercial'],
            'address'           => ['required', 'string', 'max:140'],
            'neighborhood_id'   => ['required', 'exists:neighborhoods,neighborhood_id'],
            'bedrooms'          => ['required', 'integer', 'min:0'],
            'bathrooms'         => ['required', 'integer', 'min:1'],
            'rooms'             => ['required', 'integer', 'min:1'],
            'covered_m2'        => ['required', 'numeric', 'min:1'],
            'total_m2'          => ['required', 'numeric', 'min:1'],
            'amenities'         => ['array'],
            'amenities.*'       => ['string', 'max:50'],
            'operation_type'    => ['required', 'in:rent,sale'],
            'price'             => ['required', 'numeric', 'min:1'],
            'currency'          => ['required', 'in:ARS,USD'],
            'requirements'      => ['nullable', 'string', 'max:2000'],
            'images'            => ['required', 'array', 'min:1', 'max:5'],
            'images.*'          => ['image', 'mimes:jpeg,png,jpg,webp', 'max:1024'],
            'cover_image_index' => ['integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'       => 'El título de la publicación es obligatorio.',
            'title.max'            => 'El título no puede superar los 200 caracteres.',
            'description.required' => 'La descripción es obligatoria.',
            'images.required'      => 'Subí al menos una imagen de la propiedad.',
            'images.max'           => 'Podés subir hasta 5 imágenes.',
            'images.*.image'       => 'Cada archivo debe ser una imagen.',
            'images.*.mimes'       => 'Las imágenes deben ser JPG, PNG o WEBP.',
            'images.*.max'         => 'Cada imagen puede pesar hasta 1 MB.',
        ];
    }
}
