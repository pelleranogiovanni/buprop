<?php

namespace App\Services;

use App\Models\City;
use App\Models\Listing;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ListingPublicationService
{
    private const DEFAULT_CITY = 'Villa Ángela';

    /**
     * Crea la propiedad, sus imágenes y la publicación en estado "en revisión" (HU-004).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function publish(array $data, array $images, User $user): Listing
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($data, $images, $user, &$storedPaths) {
                $cityId = City::where('name', self::DEFAULT_CITY)->value('city_id');

                $property = Property::create([
                    'owner_id'        => $user->id,
                    'city_id'         => $cityId,
                    'neighborhood_id' => $data['neighborhood_id'],
                    'property_type'   => $data['property_type'],
                    'title'           => $data['title'],
                    'description'     => $data['description'],
                    'address'         => $data['address'],
                    'bedrooms'        => $data['bedrooms'],
                    'bathrooms'       => $data['bathrooms'],
                    'rooms'           => $data['rooms'],
                    'covered_m2'      => $data['covered_m2'],
                    'total_m2'        => $data['total_m2'],
                    'amenities'       => $data['amenities'] ?? [],
                ]);

                $coverIndex = (int) ($data['cover_image_index'] ?? 0);

                foreach (array_values($images) as $index => $image) {
                    $path = $image->store('properties', 'public');
                    $storedPaths[] = $path;

                    $property->images()->create([
                        'url'        => '/storage/'.$path,
                        'sort_order' => $index + 1,
                        'is_cover'   => $index === $coverIndex,
                    ]);
                }

                return Listing::create([
                    'property_id'         => $property->property_id,
                    'publisher_id'        => $user->id,
                    'operation_type'      => $data['operation_type'],
                    'price'               => $data['price'],
                    'currency'            => $data['currency'],
                    'availability_status' => 'available',
                    'moderation_status'   => 'pending',
                    'requirements'        => ($data['requirements'] ?? null) ?: 'Sin requisitos específicos',
                    'available_from'      => now()->toDateString(),
                    'allow_messages'      => true,
                ]);
            });
        } catch (\Throwable $e) {
            // Si la transacción falla, no dejar imágenes huérfanas en disco.
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }
    }
}
