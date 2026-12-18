<?php

use App\Models\City;
use App\Models\Country;
use App\Models\Listing;
use App\Models\Neighborhood;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesAndPermissionsSeeder::class);

    $country = Country::create(['name' => 'Argentina']);
    $province = Province::create(['country_id' => $country->country_id, 'name' => 'Chaco']);
    $city = City::create(['province_id' => $province->province_id, 'name' => 'Villa Ángela']);
    $this->neighborhood = Neighborhood::create(['city_id' => $city->city_id, 'name' => 'Centro']);
});

function validListingPayload(string $neighborhoodId, array $overrides = []): array
{
    return array_merge([
        'title'             => 'Casa en alquiler con patio',
        'description'       => 'Casa céntrica con dos dormitorios, patio y garaje.',
        'property_type'     => 'house',
        'address'           => 'Av. San Martín 1234',
        'neighborhood_id'   => $neighborhoodId,
        'bedrooms'          => 2,
        'bathrooms'         => 1,
        'rooms'             => 3,
        'covered_m2'        => 90,
        'total_m2'          => 120,
        'amenities'         => ['patio'],
        'operation_type'    => 'rent',
        'price'             => 280000,
        'currency'          => 'ARS',
        'requirements'      => 'Recibo de sueldo y garantía',
        'images'            => [UploadedFile::fake()->image('fachada.jpg', 800, 600)],
        'cover_image_index' => 0,
    ], $overrides);
}

it('HU-004.CA1 guarda la publicación en estado en revisión con título y descripción', function () {
    $owner = User::factory()->create();
    $owner->assignRole('owner');

    $this->actingAs($owner)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $listing = Listing::with('property.images')->sole();

    expect($listing->moderation_status)->toBe('pending')
        ->and($listing->publisher_id)->toBe($owner->id)
        ->and($listing->property->title)->toBe('Casa en alquiler con patio')
        ->and($listing->property->description)->toContain('dos dormitorios')
        ->and($listing->property->images)->toHaveCount(1);

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $listing->property->images->first()->url));
});

it('HU-004.CA2 indica los campos obligatorios faltantes', function () {
    $agency = User::factory()->create();
    $agency->assignRole('agency');

    $this->actingAs($agency)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, ['title' => '', 'description' => '']))
        ->assertSessionHasErrors(['title', 'description']);

    expect(Listing::count())->toBe(0);
});

it('HU-004.CA3 rechaza fotos con formato o tamaño inválido', function () {
    $owner = User::factory()->create();
    $owner->assignRole('owner');

    $this->actingAs($owner)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, [
            'images' => [
                UploadedFile::fake()->create('plano.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('enorme.jpg')->size(2048),
            ],
        ]))
        ->assertSessionHasErrors(['images.0', 'images.1']);

    expect(Listing::count())->toBe(0);
});

it('impide publicar a un interesado', function () {
    $tenant = User::factory()->create();
    $tenant->assignRole('tenant');

    $this->actingAs($tenant)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id))
        ->assertForbidden();

    expect(Listing::count())->toBe(0);
});
