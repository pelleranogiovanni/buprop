<?php

use App\Models\City;
use App\Models\ContactRequest;
use App\Models\Country;
use App\Models\Listing;
use App\Models\ModerationLog;
use App\Models\Neighborhood;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesAndPermissionsSeeder::class);

    $country = Country::create(['name' => 'Argentina']);
    $province = Province::create(['country_id' => $country->country_id, 'name' => 'Chaco']);
    $city = City::create(['province_id' => $province->province_id, 'name' => 'Villa Ángela']);
    $this->neighborhood = Neighborhood::create(['city_id' => $city->city_id, 'name' => 'Centro']);
});

function publisherUser(string $role = 'owner'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function validListingPayload(string $neighborhoodId, array $overrides = []): array
{
    return array_merge([
        'title'               => 'Casa en alquiler con patio',
        'description'         => 'Casa céntrica con dos dormitorios, patio y garaje.',
        'property_type'       => 'house',
        'operation_type'      => 'rent',
        'price'               => 280000,
        'currency'            => 'ARS',
        'neighborhood_id'     => $neighborhoodId,
        'address'             => 'Av. San Martín 1234',
        'map_url'             => 'https://maps.google.com/?q=-27.57,-60.71',
        'latitude'            => -27.57,
        'longitude'           => -60.71,
        'rooms'               => 3,
        'bedrooms'            => 2,
        'bathrooms'           => 1,
        'total_m2'            => 120,
        'covered_m2'          => 90,
        'amenities'           => ['patio', 'garage'],
        'required_documents'  => ['payslip', 'guarantor', 'advance'],
        'requirements_other'  => 'Referencias del último alquiler',
        'allows_pets'         => '1',
        'allows_children'     => '1',
        'payment_method'      => 'transfer',
        'services_included'   => 'partial',
        'allowed_use'         => 'residential',
        'availability_status' => 'available',
        'available_from'      => '2027-01-15',
        'availability_notes'  => 'Disponible desde mediados de enero.',
        'images'              => [UploadedFile::fake()->image('fachada.jpg', 800, 600)],
        'cover_image_index'   => 0,
    ], $overrides);
}

function publishListing($test, User $user, array $overrides = []): Listing
{
    $response = $test->actingAs($user)
        ->post('/publicar', validListingPayload($test->neighborhood->neighborhood_id, $overrides))
        ->assertSessionHasNoErrors();

    return Listing::with('property.images')->findOrFail($response->getSession()->get('submittedListing')['listing_id']);
}

it('HU-004.CA1 guarda la publicación en revisión y muestra la confirmación en el panel', function () {
    $owner = publisherUser();

    $this->actingAs($owner)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('submittedListing.title', 'Casa en alquiler con patio');

    $listing = Listing::with('property.images')->sole();

    expect($listing->moderation_status)->toBe('in_review')
        ->and($listing->publisher_id)->toBe($owner->id)
        ->and($listing->published_at)->toBeNull()
        ->and($listing->property->title)->toBe('Casa en alquiler con patio')
        ->and($listing->property->has_patio)->toBeTrue()
        ->and($listing->property->has_garage)->toBeTrue()
        ->and($listing->property->images)->toHaveCount(1)
        ->and($listing->property->images->first()->is_cover)->toBeTrue();

    Storage::disk('public')->assertExists(str_replace('/storage/', '', $listing->property->images->first()->url));
});

it('HU-004.CA2 indica los campos obligatorios faltantes', function () {
    $this->actingAs(publisherUser('agency'))
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, [
            'title' => '', 'description' => '', 'price' => '', 'neighborhood_id' => '', 'payment_method' => '', 'images' => [],
        ]))
        ->assertSessionHasErrors([
            'title'           => 'El título de la publicación es obligatorio.',
            'description'     => 'La descripción es obligatoria.',
            'price'           => 'Ingresá el precio.',
            'neighborhood_id' => 'Elegí el barrio o zona.',
            'payment_method'  => 'Elegí la forma de pago.',
            'images'          => 'Subí al menos una imagen de la propiedad.',
        ]);

    expect(Listing::count())->toBe(0);
});

it('HU-004.CA3 rechaza fotos con formato inválido o de más de 5 MB', function () {
    $this->actingAs(publisherUser())
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, [
            'images' => [
                UploadedFile::fake()->create('plano.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->image('enorme.jpg')->size(5121),
                UploadedFile::fake()->image('animada.gif'),
            ],
        ]))
        ->assertSessionHasErrors([
            'images.0' => 'Las imágenes deben ser JPG o PNG.',
            'images.1' => 'Cada imagen puede pesar hasta 5 MB.',
            'images.2' => 'Las imágenes deben ser JPG o PNG.',
        ]);

    expect(Listing::count())->toBe(0);
});

it('HU-004.CA3 acepta hasta 5 fotos JPG o PNG de hasta 5 MB y rechaza la sexta', function () {
    $owner = publisherUser();
    $images = fn (int $count) => collect(range(1, $count))
        ->map(fn ($i) => UploadedFile::fake()->image("foto{$i}.png")->size(5120))
        ->all();

    $this->actingAs($owner)
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, ['images' => $images(6)]))
        ->assertSessionHasErrors(['images' => 'Podés subir hasta 5 imágenes.']);

    $listing = publishListing($this, $owner, ['images' => $images(5), 'cover_image_index' => 2]);

    expect($listing->property->images)->toHaveCount(5)
        ->and($listing->property->images->where('is_cover', true)->sole()->sort_order)->toBe(3);
});

it('HU-004.CA4 guarda los requisitos para avanzar y los muestra en el detalle', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);

    expect($listing->requirements)->toBe([
        'documents' => ['payslip', 'guarantor', 'advance'],
        'other'     => 'Referencias del último alquiler',
    ])->and($listing->requirementsText())
        ->toBe('Recibo de sueldo, Garantía o garante, Mes de adelanto, Referencias del último alquiler');

    // La columna del DER sigue siendo TEXT: se guarda como JSON.
    expect(json_decode($listing->getRawOriginal('requirements'), true)['documents'])->toContain('payslip');

    $this->actingAs($owner)
        ->get(route('properties.show', $listing->listing_id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('property.requirements_list', ['Recibo de sueldo', 'Garantía o garante', 'Mes de adelanto', 'Referencias del último alquiler']));

    $this->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, ['required_documents' => ['pasaporte']]))
        ->assertSessionHasErrors('required_documents.0');
});

it('HU-004.CA5 guarda las condiciones de mascotas, grupo familiar, pago, servicios y uso', function () {
    $listing = publishListing($this, publisherUser(), ['allows_pets' => '0']);

    expect($listing->allows_pets)->toBeFalse()
        ->and($listing->allows_children)->toBeTrue()
        ->and($listing->conditions['payment_method'])->toBe('transfer')
        ->and($listing->conditions['services_included'])->toBe('partial')
        ->and($listing->conditions['allowed_use'])->toBe('residential')
        ->and($listing->conditionsText())->toContain('Forma de pago: Transferencia')
        ->and($listing->conditionsText())->toContain('Servicios: parcialmente incluidos');

    $this->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, [
        'allows_pets' => null, 'services_included' => 'a veces', 'allowed_use' => 'industrial',
    ]))->assertSessionHasErrors(['allows_pets', 'services_included', 'allowed_use']);
});

it('HU-004.CA6 guarda la disponibilidad con fecha opcional', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner, ['availability_status' => 'reserved']);

    expect($listing->availability_status)->toBe('reserved')
        ->and($listing->available_from->toDateString())->toBe('2027-01-15')
        ->and($listing->conditions['availability_notes'])->toBe('Disponible desde mediados de enero.');

    $withoutDate = publishListing($this, $owner, ['availability_status' => 'unavailable', 'available_from' => '']);
    expect($withoutDate->available_from)->toBeNull();

    $this->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, ['availability_status' => 'rented']))
        ->assertSessionHasErrors('availability_status');
});

it('HU-004.CA7 guarda la ubicación con barrio, dirección y enlace de mapa opcional', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);

    expect($listing->property->neighborhood_id)->toBe($this->neighborhood->neighborhood_id)
        ->and($listing->property->city->name)->toBe('Villa Ángela')
        ->and($listing->property->address)->toBe('Av. San Martín 1234')
        ->and($listing->property->map_url)->toBe('https://maps.google.com/?q=-27.57,-60.71');

    $withoutMap = publishListing($this, $owner, ['map_url' => '', 'latitude' => '', 'longitude' => '']);
    expect($withoutMap->property->map_url)->toBeNull();

    $this->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id, ['map_url' => 'no es un link', 'address' => '']))
        ->assertSessionHasErrors(['map_url', 'address']);
});

it('HU-004.CA8 el publicador ve en su panel el estado de cada publicación', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);
    publishListing($this, publisherUser('agency')); // de otro publicador: no debe aparecer

    ContactRequest::create([
        'listing_id' => $listing->listing_id, 'requester_id' => publisherUser('tenant')->id,
        'message' => '¿Sigue disponible?', 'status' => 'sent',
    ]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Publisher/Dashboard')
            ->where('stats', ['total' => 1, 'in_review' => 1, 'published' => 0, 'rejected' => 0])
            ->has('listings.data', 1)
            ->where('listings.data.0.listing_id', $listing->listing_id)
            ->where('listings.data.0.moderation_status', 'in_review')
            ->where('listings.data.0.contacts_count', 1)
            ->has('recentContacts', 1));

    $this->get(route('dashboard', ['status' => 'published']))
        ->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));

    $this->get(route('dashboard', ['search' => 'san martín']))
        ->assertInertia(fn (Assert $page) => $page->has('listings.data', 1));
});

it('HU-004.CA8 el publicador ve el motivo de rechazo al editar y al reenviar vuelve a revisión', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);
    $listing->update(['moderation_status' => 'rejected', 'rejected_at' => now()]);

    ModerationLog::create([
        'listing_id' => $listing->listing_id,
        'admin_id'   => publisherUser('admin')->id,
        'action'     => 'rejected',
        'reason'     => 'Las fotos no corresponden a la propiedad.',
    ]);

    $this->actingAs($owner)
        ->get(route('listings.edit', $listing->listing_id))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Listings/Form')
            ->where('listing.moderation_status', 'rejected')
            ->where('listing.rejection_reason', 'Las fotos no corresponden a la propiedad.')
            ->where('listing.required_documents', ['payslip', 'guarantor', 'advance']));

    $oldImage = $listing->property->images->first();

    $this->put(route('listings.update', $listing->listing_id), validListingPayload($this->neighborhood->neighborhood_id, [
        'title'             => 'Casa con patio (fotos actualizadas)',
        'images'            => [UploadedFile::fake()->image('nueva.jpg')],
        'removed_image_ids' => [$oldImage->image_id],
        'cover_image'       => 'new:0',
    ]))->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

    $listing->refresh()->load('property.images');

    expect($listing->moderation_status)->toBe('in_review')
        ->and($listing->rejected_at)->toBeNull()
        ->and($listing->latestRejectionReason())->toBeNull()
        ->and($listing->property->title)->toBe('Casa con patio (fotos actualizadas)')
        ->and($listing->property->images)->toHaveCount(1)
        ->and($listing->property->images->first()->is_cover)->toBeTrue();

    Storage::disk('public')->assertMissing(str_replace('/storage/', '', $oldImage->url));
});

it('HU-004.CA8 editar una publicación aprobada la vuelve a revisión', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);
    $listing->update(['moderation_status' => 'published', 'published_at' => now()]);

    $this->actingAs($owner)
        ->put(route('listings.update', $listing->listing_id), validListingPayload($this->neighborhood->neighborhood_id, [
            'price' => 300000, 'images' => [],
        ]))->assertSessionHasNoErrors();

    $listing->refresh();

    expect($listing->moderation_status)->toBe('in_review')
        ->and($listing->published_at)->toBeNull()
        ->and((float) $listing->price)->toBe(300000.0)
        ->and($listing->property->images)->toHaveCount(1);
});

it('no permite dejar una publicación sin fotos al editar', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);

    $this->actingAs($owner)
        ->put(route('listings.update', $listing->listing_id), validListingPayload($this->neighborhood->neighborhood_id, [
            'images' => [], 'removed_image_ids' => [$listing->property->images->first()->image_id],
        ]))->assertSessionHasErrors(['images' => 'La publicación debe tener al menos una imagen.']);
});

it('sólo quien publicó puede editar la publicación', function () {
    $listing = publishListing($this, publisherUser());
    $other = publisherUser('agency');

    $this->actingAs($other)->get(route('listings.edit', $listing->listing_id))->assertForbidden();
    $this->actingAs($other)
        ->put(route('listings.update', $listing->listing_id), validListingPayload($this->neighborhood->neighborhood_id))
        ->assertForbidden();
});

it('HU-004.CA9 sólo las publicaciones aprobadas son visibles en el listado y el detalle público', function () {
    $owner = publisherUser();
    $pending = publishListing($this, $owner, ['title' => 'Pendiente']);
    $approved = publishListing($this, $owner, ['title' => 'Aprobada']);
    $approved->update(['moderation_status' => 'published', 'published_at' => now()]);

    auth()->logout();

    $this->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.listing_id', $approved->listing_id));

    $this->get(route('properties.show', $approved->listing_id))->assertOk();
    $this->get(route('properties.show', $pending->listing_id))->assertNotFound();

    // El publicador puede ver su publicación pendiente como vista previa.
    $this->actingAs($owner)
        ->get(route('properties.show', $pending->listing_id))
        ->assertInertia(fn (Assert $page) => $page->where('isPreview', true));
});

it('impide publicar a un interesado', function () {
    $this->actingAs(publisherUser('tenant'))
        ->post('/publicar', validListingPayload($this->neighborhood->neighborhood_id))
        ->assertForbidden();

    expect(Listing::count())->toBe(0);
});

it('HU-009.CA3 cambiar sólo la disponibilidad deja la publicación visible, con el aviso', function () {
    $owner = publisherUser();
    $listing = publishListing($this, $owner);
    $listing->update(['moderation_status' => 'published', 'published_at' => now()]);

    $this->actingAs($owner)
        ->put(route('listings.update', $listing->listing_id), validListingPayload($this->neighborhood->neighborhood_id, [
            'images'              => [],
            'availability_status' => 'reserved',
            'available_from'      => '2027-03-01',
            'availability_notes'  => 'Reservada hasta fin de mes.',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $listing->refresh();

    expect($listing->moderation_status)->toBe('published')
        ->and($listing->published_at)->not->toBeNull()
        ->and($listing->availability_status)->toBe('reserved')
        ->and($listing->available_from->format('Y-m-d'))->toBe('2027-03-01')
        ->and($listing->conditions['availability_notes'])->toBe('Reservada hasta fin de mes.');

    $this->get(route('properties.index'))->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));
    $this->get(route('properties.show', $listing->listing_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('isAvailable', false)->where('availabilityLabel', 'Reservada'));
});
