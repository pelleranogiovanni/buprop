<?php

namespace App\Services;

use App\Models\City;
use App\Models\Listing;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Alta y edición de publicaciones por propietarios e inmobiliarias (HU-004).
 * Toda alta o edición deja la publicación "en revisión" hasta que un administrador la apruebe.
 */
class ListingPublicationService
{
    private const DEFAULT_CITY = 'Villa Ángela';

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function publish(array $data, array $images, User $user): Listing
    {
        return $this->withImageCleanup(function (array &$storedPaths) use ($data, $images, $user) {
            $property = Property::create([
                ...$this->propertyAttributes($data),
                'owner_id' => $user->id,
                'city_id'  => City::where('name', self::DEFAULT_CITY)->value('city_id'),
            ]);

            $coverIndex = (int) ($data['cover_image_index'] ?? 0);
            $this->storeImages($property, $images, $storedPaths, fn (int $index) => $index === $coverIndex);

            return Listing::create([
                ...$this->listingAttributes($data),
                'property_id'       => $property->property_id,
                'publisher_id'      => $user->id,
                'moderation_status' => Listing::STATUS_IN_REVIEW,
                'allow_messages'    => true,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, string>  $removedImageIds
     */
    public function update(Listing $listing, array $data, array $newImages, array $removedImageIds, ?string $cover): Listing
    {
        if ($this->onlyAvailabilityChanged($listing, $data, $newImages, $removedImageIds, $cover)) {
            return $this->updateAvailability($listing, $data);
        }

        return $this->withImageCleanup(function (array &$storedPaths) use ($listing, $data, $newImages, $removedImageIds, $cover) {
            $property = $listing->property;
            $property->update($this->propertyAttributes($data));

            $removed = $property->images()->whereIn('image_id', $removedImageIds)->get();
            foreach ($removed as $image) {
                $image->forceDelete();
            }

            [$coverType, $coverValue] = array_pad(explode(':', (string) $cover, 2), 2, null);
            $startOrder = (int) $property->images()->max('sort_order');

            $this->storeImages(
                $property,
                $newImages,
                $storedPaths,
                fn (int $index) => $coverType === 'new' && (int) $coverValue === $index,
                $startOrder
            );

            if ($coverType === 'existing') {
                $property->images()->update(['is_cover' => false]);
                $property->images()->where('image_id', $coverValue)->update(['is_cover' => true]);
            }

            $this->ensureCoverImage($property);

            $listing->fill([
                ...$this->listingAttributes($data),
                'moderation_status' => Listing::STATUS_IN_REVIEW,
                'published_at'      => null,
            ]);
            $listing->rejected_at = null;
            $listing->save();

            DB::afterCommit(fn () => Storage::disk('public')->delete(
                $removed->map(fn ($image) => str_replace('/storage/', '', $image->url))->all()
            ));

            return $listing->refresh();
        });
    }

    /**
     * Una publicación ya publicada que sólo cambia su disponibilidad (estado, fecha u
     * observación) no vuelve a revisión: no hay contenido nuevo que moderar, y así el
     * aviso de "reservada" o "no disponible" llega al interesado (HU-009 CA3).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, string>  $removedImageIds
     */
    public function onlyAvailabilityChanged(Listing $listing, array $data, array $newImages, array $removedImageIds, ?string $cover): bool
    {
        if ($listing->moderation_status !== Listing::STATUS_PUBLISHED || $newImages !== [] || $removedImageIds !== []) {
            return false;
        }

        $listing->loadMissing('property.images');
        $currentCover = $listing->property->images->firstWhere('is_cover', true)?->image_id;
        if ($cover !== null && $cover !== '' && $cover !== 'existing:'.$currentCover) {
            return false;
        }

        $current = $this->formData($listing);
        $availabilityKeys = ['availability_status', 'available_from', 'availability_notes'];

        foreach ($data as $key => $value) {
            if (in_array($key, $availabilityKeys, true) || ! array_key_exists($key, $current)) {
                continue;
            }
            if (! $this->sameValue($current[$key], $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function updateAvailability(Listing $listing, array $data): Listing
    {
        $listing->availability_status = $data['availability_status'];
        $listing->available_from = $data['available_from'] ?? null;
        $listing->conditions = [
            ...$listing->conditions,
            'availability_notes' => $data['availability_notes'] ?? null,
        ];
        $listing->save();

        return $listing->refresh();
    }

    private function sameValue(mixed $current, mixed $new): bool
    {
        if (is_array($current) || is_array($new)) {
            $a = array_map('strval', (array) $current);
            $b = array_map('strval', (array) $new);
            sort($a);
            sort($b);

            return $a === $b;
        }

        if (is_bool($current) || is_bool($new)) {
            return (bool) $current === filter_var($new, FILTER_VALIDATE_BOOLEAN);
        }

        $current = $current === null ? '' : trim((string) $current);
        $new = $new === null ? '' : trim((string) $new);

        if (is_numeric($current) && is_numeric($new)) {
            return (float) $current === (float) $new;
        }

        return $current === $new;
    }

    /**
     * Datos del formulario de edición, con la misma forma que usa el alta.
     *
     * @return array<string, mixed>
     */
    public function formData(Listing $listing): array
    {
        $listing->loadMissing('property.images');
        $property = $listing->property;
        $amenities = (array) ($property->amenities ?? []);

        if ($property->has_patio) {
            $amenities[] = 'patio';
        }
        if ($property->has_garage) {
            $amenities[] = 'garage';
        }

        return [
            'listing_id'          => $listing->listing_id,
            'moderation_status'   => $listing->moderation_status,
            'rejection_reason'    => $listing->latestRejectionReason(),
            'rejection_action'    => $listing->latestRejection()?->action,
            'title'               => $property->title,
            'description'         => $property->description,
            'property_type'       => $property->property_type,
            'operation_type'      => $listing->operation_type,
            'price'               => (string) (float) $listing->price,
            'currency'            => $listing->currency,
            'neighborhood_id'     => $property->neighborhood_id,
            'address'             => $property->address,
            'map_url'             => $property->map_url,
            'latitude'            => $property->latitude !== null ? (string) (float) $property->latitude : '',
            'longitude'           => $property->longitude !== null ? (string) (float) $property->longitude : '',
            'rooms'               => (string) $property->rooms,
            'bedrooms'            => (string) $property->bedrooms,
            'bathrooms'           => (string) $property->bathrooms,
            'total_m2'            => (string) (float) $property->total_m2,
            'covered_m2'          => (string) (float) $property->covered_m2,
            'amenities'           => array_values(array_unique(array_intersect($amenities, ['patio', 'garage', 'piscina', 'aire_acondicionado', 'amoblado']))),
            'required_documents'  => $listing->requirements['documents'],
            'requirements_other'  => $listing->requirements['other'],
            'allows_pets'         => (bool) $listing->allows_pets,
            'allows_children'     => (bool) $listing->allows_children,
            'payment_method'      => $listing->conditions['payment_method'],
            'services_included'   => $listing->conditions['services_included'],
            'allowed_use'         => $listing->conditions['allowed_use'],
            'availability_status' => $listing->availability_status,
            'available_from'      => $listing->available_from?->toDateString(),
            'availability_notes'  => $listing->conditions['availability_notes'],
            'images'              => $property->images
                ->sortBy('sort_order')
                ->map(fn ($image) => [
                    'image_id' => $image->image_id,
                    'url'      => $image->url,
                    'is_cover' => (bool) $image->is_cover,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function propertyAttributes(array $data): array
    {
        $amenities = array_values(array_unique((array) ($data['amenities'] ?? [])));

        return [
            'neighborhood_id' => $data['neighborhood_id'],
            'property_type'   => $data['property_type'],
            'title'           => $data['title'],
            'description'     => $data['description'],
            'address'         => $data['address'],
            'map_url'         => $data['map_url'] ?? null,
            'latitude'        => $data['latitude'] ?? null,
            'longitude'       => $data['longitude'] ?? null,
            'bedrooms'        => $data['bedrooms'],
            'bathrooms'       => $data['bathrooms'],
            'rooms'           => $data['rooms'],
            'covered_m2'      => $data['covered_m2'],
            'total_m2'        => $data['total_m2'],
            'has_patio'       => in_array('patio', $amenities, true),
            'has_garage'      => in_array('garage', $amenities, true),
            'amenities'       => $amenities,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function listingAttributes(array $data): array
    {
        return [
            'operation_type'      => $data['operation_type'],
            'price'               => $data['price'],
            'currency'            => $data['currency'],
            'availability_status' => $data['availability_status'],
            'available_from'      => $data['available_from'] ?? null,
            'allows_pets'         => (bool) $data['allows_pets'],
            'allows_children'     => (bool) $data['allows_children'],
            'requirements'        => [
                'documents' => $data['required_documents'] ?? [],
                'other'     => $data['requirements_other'] ?? null,
            ],
            'conditions'          => [
                'payment_method'     => $data['payment_method'],
                'services_included'  => $data['services_included'],
                'allowed_use'        => $data['allowed_use'],
                'availability_notes' => $data['availability_notes'] ?? null,
            ],
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, string>  $storedPaths
     */
    private function storeImages(Property $property, array $images, array &$storedPaths, callable $isCover, int $startOrder = 0): void
    {
        foreach (array_values($images) as $index => $image) {
            $path = $image->store('properties', 'public');
            $storedPaths[] = $path;

            if ($isCover($index)) {
                $property->images()->update(['is_cover' => false]);
            }

            $property->images()->create([
                'url'        => '/storage/'.$path,
                'sort_order' => $startOrder + $index + 1,
                'is_cover'   => $isCover($index),
            ]);
        }
    }

    private function ensureCoverImage(Property $property): void
    {
        if (! $property->images()->where('is_cover', true)->exists()) {
            $property->images()->orderBy('sort_order')->limit(1)->update(['is_cover' => true]);
        }
    }

    /**
     * Ejecuta en transacción y, si falla, borra las imágenes ya subidas.
     */
    private function withImageCleanup(callable $callback): Listing
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($callback, &$storedPaths) {
                return $callback($storedPaths);
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }
    }
}
