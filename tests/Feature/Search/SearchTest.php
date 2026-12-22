<?php

use App\Models\City;
use App\Models\Country;
use App\Models\Listing;
use App\Models\Neighborhood;
use App\Models\Property;
use App\Models\Province;
use App\Models\SearchPreference;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['services.ollama.key' => null]);
    $this->seed(RolesAndPermissionsSeeder::class);

    $country = Country::create(['name' => 'Argentina']);
    $province = Province::create(['country_id' => $country->country_id, 'name' => 'Chaco']);
    $this->city = City::create(['province_id' => $province->province_id, 'name' => 'Villa Ángela']);
    $this->centro = Neighborhood::create(['city_id' => $this->city->city_id, 'name' => 'Centro']);
    $this->norte = Neighborhood::create(['city_id' => $this->city->city_id, 'name' => 'Barrio Norte']);

    $this->publisher = searchUser('owner');
});

function searchUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * Publicación publicada y disponible, con valores neutros que cada test ajusta.
 */
function searchListing(array $listing = [], array $property = []): Listing
{
    $test = test();

    $propertyModel = Property::factory()->create([
        'owner_id'        => $test->publisher->id,
        'city_id'         => $test->city->city_id,
        'neighborhood_id' => $test->centro->neighborhood_id,
        'property_type'   => 'house',
        'title'           => 'Propiedad de prueba',
        'rooms'           => 3,
        'bedrooms'        => 2,
        'bathrooms'       => 1,
        'covered_m2'      => 80,
        'total_m2'        => 100,
        'has_patio'       => false,
        'has_garage'      => false,
        'amenities'       => [],
        'map_url'         => null,
        ...$property,
    ]);

    return Listing::factory()->create([
        'property_id'         => $propertyModel->property_id,
        'publisher_id'        => $test->publisher->id,
        'operation_type'      => 'rent',
        'price'               => 200000,
        'currency'            => 'ARS',
        'availability_status' => 'available',
        'moderation_status'   => Listing::STATUS_PUBLISHED,
        'published_at'        => now(),
        'allows_pets'         => false,
        'allows_children'     => false,
        'available_from'      => null,
        ...$listing,
    ]);
}

/**
 * Ids de los resultados de /properties con esos parámetros.
 *
 * @return array<int, string>
 */
function searchIds(array $params = [], ?User $user = null): array
{
    $test = test();
    $request = $user ? $test->actingAs($user) : $test;
    $ids = [];

    $request->get(route('properties.index', $params))
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$ids) {
            $ids = collect($page->toArray()['props']['listings']['data'])->pluck('listing_id')->all();
        });

    return $ids;
}

function tenantWithPreferences(array $preferences = []): User
{
    $tenant = searchUser('tenant');
    SearchPreference::create(['user_id' => $tenant->id, ...$preferences]);

    return $tenant;
}

// ── HU-006 Preferencias ──────────────────────────────────────────────────────

it('HU-006.CA1 registra todos los criterios de preferencia del TFG', function () {
    $tenant = searchUser('tenant');

    $this->actingAs($tenant)->post(route('onboarding.preferences.store'), [
        'operation_type'         => 'rent',
        'property_type'          => 'house',
        'neighborhood_id'        => $this->centro->neighborhood_id,
        'min_price'              => 100000,
        'max_price'              => 300000,
        'currency'               => 'ARS',
        'rooms'                  => 3,
        'bedrooms'               => 2,
        'bathrooms'              => 1,
        'min_total_m2'           => 80,
        'amenities'              => ['patio', 'garage', 'pets', 'family'],
        'conditions'             => ['income_proof', 'guarantor'],
        'desired_available_from' => '2027-03-01',
        'notes'                  => 'Cerca de escuelas.',
    ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard'));

    $preference = $tenant->searchPreference()->first();

    expect($preference->operation_type)->toBe('rent')
        ->and($preference->property_type)->toBe('house')
        ->and($preference->neighborhood_id)->toBe($this->centro->neighborhood_id)
        ->and((float) $preference->min_price)->toBe(100000.0)
        ->and((float) $preference->max_price)->toBe(300000.0)
        ->and($preference->min_rooms)->toBe(3)
        ->and($preference->min_bedrooms)->toBe(2)
        ->and($preference->min_bathrooms)->toBe(1)
        ->and((float) $preference->min_total_m2)->toBe(80.0)
        ->and($preference->needs_patio)->toBeTrue()
        ->and($preference->needs_garage)->toBeTrue()
        ->and($preference->requires_pets_allowed)->toBeTrue()
        ->and($preference->requires_children_allowed)->toBeTrue()
        ->and($preference->has_income_proof)->toBeTrue()
        ->and($preference->has_guarantor)->toBeTrue()
        ->and($preference->desired_available_from->format('Y-m-d'))->toBe('2027-03-01')
        ->and($preference->notes)->toBe(['text' => 'Cerca de escuelas.', 'extras' => []]);
});

it('HU-006.CA1 guarda pileta, aire y amueblado dentro de notes, sin cambiar la BD', function () {
    $tenant = searchUser('tenant');

    $this->actingAs($tenant)->post(route('onboarding.preferences.store'), [
        'amenities' => ['patio', 'pool', 'air_conditioning', 'furnished'],
        'notes'     => 'Cerca de escuelas.',
    ])->assertSessionHasNoErrors();

    $preference = $tenant->searchPreference()->first();

    expect($preference->needs_patio)->toBeTrue()
        ->and($preference->extraAmenities())->toBe(['pool', 'air_conditioning', 'furnished'])
        ->and($preference->notes['text'])->toBe('Cerca de escuelas.')
        ->and(json_decode($preference->getRawOriginal('notes'), true))
        ->toBe(['text' => 'Cerca de escuelas.', 'extras' => ['pool', 'air_conditioning', 'furnished']]);

    $this->actingAs($tenant)->get(route('onboarding.preferences'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('preferences.amenities', ['patio', 'pool', 'air_conditioning', 'furnished'])
            ->where('preferences.notes', 'Cerca de escuelas.'));
});

it('HU-006.CA4 la pileta cuenta para ordenar por compatibilidad', function () {
    $tenant = tenantWithPreferences(['notes' => ['text' => null, 'extras' => ['pool']]]);
    $sin = searchListing([], ['amenities' => []]);
    $con = searchListing([], ['amenities' => ['piscina']]);

    $this->actingAs($tenant)->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listings.data.0.listing_id', $con->listing_id)
            ->where('listings.data.0.match.score', 1)
            ->where('listings.data.1.listing_id', $sin->listing_id));
});

it('HU-006.CA1 permite guardar "Ambas" operaciones (sin operación elegida)', function () {
    $tenant = searchUser('tenant');

    $this->actingAs($tenant)->post(route('onboarding.preferences.store'), ['operation_type' => '', 'bedrooms' => 2])
        ->assertSessionHasNoErrors();

    expect($tenant->searchPreference()->first()->operation_type)->toBeNull();
});

it('HU-006.CA2 sin preferencias la búsqueda y el comparador funcionan normalmente', function () {
    $tenant = searchUser('tenant');
    $a = searchListing(['created_at' => now()->subDay()]);
    $b = searchListing();

    expect(searchIds([], $tenant))->toBe([$b->listing_id, $a->listing_id]);

    $this->actingAs($tenant)->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('hasPreferences', false)
            ->where('filters.sort', 'newest')
            ->where('listings.data.0.match', null));

    $this->actingAs($tenant)->get(route('compare'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Compare')->where('aiEnabled', false));
});

it('HU-006.CA3 con preferencias parciales sólo se consideran los datos informados', function () {
    $tenant = tenantWithPreferences(['operation_type' => null, 'min_bedrooms' => 2, 'needs_patio' => true]);
    searchListing(['operation_type' => 'sale'], ['bedrooms' => 3, 'has_patio' => true]);

    $this->actingAs($tenant)->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listings.data.0.match.total', 2)
            ->where('listings.data.0.match.score', 2)
            ->where('listings.data.0.match.compatible', true));
});

it('HU-006.CA4 el panel del interesado muestra propiedades recomendadas según sus preferencias', function () {
    $tenant = tenantWithPreferences(['operation_type' => 'rent', 'needs_garage' => true]);
    $best = searchListing([], ['has_garage' => true, 'title' => 'Casa con garaje']);
    $partial = searchListing([], ['has_garage' => false]);
    searchListing(['operation_type' => 'sale'], ['has_garage' => false]);

    $this->actingAs($tenant)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Dashboard')
            ->has('recommended', 2)
            ->where('recommended.0.listing_id', $best->listing_id)
            ->where('recommended.1.listing_id', $partial->listing_id)
            ->has('preferences'));
});

it('HU-006.CA4 sin preferencias el panel invita a cargarlas y no recomienda', function () {
    $tenant = searchUser('tenant');
    searchListing();

    $this->actingAs($tenant)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Dashboard')
            ->where('preferences', null)
            ->has('recommended', 0));
});

it('HU-006.CA5 en búsquedas manuales los filtros mandan y las preferencias sólo ordenan', function () {
    $tenant = tenantWithPreferences(['property_type' => 'house', 'needs_patio' => true]);
    $newerApartment = searchListing(['created_at' => now()], ['property_type' => 'apartment']);
    $olderHouse = searchListing(['created_at' => now()->subDays(3)], ['property_type' => 'house', 'has_patio' => true]);
    searchListing(['operation_type' => 'sale'], ['property_type' => 'house', 'has_patio' => true]);

    // El filtro manual (alquiler) excluye la venta aunque coincida con las preferencias,
    // y la casa con patio sube primero aunque sea más vieja.
    expect(searchIds(['operation_type' => 'rent'], $tenant))->toBe([$olderHouse->listing_id, $newerApartment->listing_id]);
});

it('HU-006.CA6 modificar las preferencias actualiza el perfil y el formulario las precarga', function () {
    $tenant = tenantWithPreferences(['operation_type' => 'rent', 'max_price' => 200000, 'needs_patio' => true]);

    $this->actingAs($tenant)->get(route('onboarding.preferences'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Onboarding/Preferences')
            ->where('isOnboarding', false)
            ->where('preferences.operation_type', 'rent')
            ->where('preferences.max_price', '200000')
            ->where('preferences.amenities', ['patio']));

    $this->actingAs($tenant)->post(route('onboarding.preferences.store'), [
        'operation_type' => 'sale',
        'max_price'      => 50000000,
        'amenities'      => ['garage'],
    ])->assertSessionHasNoErrors();

    $preference = $tenant->searchPreference()->first();
    expect(SearchPreference::where('user_id', $tenant->id)->count())->toBe(1)
        ->and($preference->operation_type)->toBe('sale')
        ->and((float) $preference->max_price)->toBe(50000000.0)
        ->and($preference->needs_patio)->toBeFalse()
        ->and($preference->needs_garage)->toBeTrue();
});

it('HU-006.CA7 la comparación muestra una evaluación según las preferencias', function () {
    $tenant = tenantWithPreferences(['operation_type' => 'rent', 'max_price' => 250000, 'min_bedrooms' => 2]);
    $a = searchListing(['price' => 200000], ['bedrooms' => 2, 'title' => 'Casa dentro del presupuesto']);
    $b = searchListing(['price' => 400000], ['bedrooms' => 1, 'title' => 'Casa cara']);

    $this->actingAs($tenant)
        ->postJson(route('comparisons.analyze'), ['listing_ids' => [$a->listing_id, $b->listing_id]])
        ->assertOk()
        ->assertJsonPath('analysis.recommended_listing_id', $a->listing_id)
        ->assertJsonPath('analysis.source', 'fallback')
        ->assertJsonCount(2, 'structuredFit');
});

it('HU-006.CA7 cada tarjeta del comparador indica su ajuste con las preferencias', function () {
    $all = searchListing(['operation_type' => 'rent', 'price' => 200000], ['bedrooms' => 2]);
    $most = searchListing(['operation_type' => 'rent', 'price' => 400000], ['bedrooms' => 2]);
    $few = searchListing(['operation_type' => 'rent', 'price' => 400000], ['bedrooms' => 1]);
    $none = searchListing(['operation_type' => 'sale', 'price' => 400000], ['bedrooms' => 1]);
    $tenant = tenantWithPreferences(['operation_type' => 'rent', 'max_price' => 250000, 'min_bedrooms' => 2]);

    $alignments = fn (array $listings) => collect(
        $this->get(route('compare', ['ids' => collect($listings)->pluck('listing_id')->implode(',')]))
            ->viewData('page')['props']['properties']
    )->pluck('alignment')->all();

    expect($alignments([$all, $most]))->toBe([null, null]);

    $this->actingAs($tenant);
    expect($alignments([$all, $most, $few]))->toBe(['high', 'observations', 'partial'])
        ->and($alignments([$none]))->toBe([null]);
});

// ── HU-007 Búsqueda por filtros ──────────────────────────────────────────────

it('HU-007.CA1 filtra por tipo de operación', function () {
    $rent = searchListing(['operation_type' => 'rent']);
    searchListing(['operation_type' => 'sale']);

    expect(searchIds(['operation_type' => 'rent']))->toBe([$rent->listing_id]);
});

it('HU-007.CA2 filtra por barrio o zona', function () {
    searchListing();
    $norte = searchListing([], ['neighborhood_id' => $this->norte->neighborhood_id]);

    expect(searchIds(['neighborhood_id' => $this->norte->neighborhood_id]))->toBe([$norte->listing_id]);
});

it('HU-007.CA3 filtra por rango de precio', function () {
    searchListing(['price' => 90000]);
    $inside = searchListing(['price' => 150000]);
    searchListing(['price' => 400000]);

    expect(searchIds(['min_price' => 100000, 'max_price' => 200000]))->toBe([$inside->listing_id]);
});

it('HU-007.CA4 filtra por cantidad mínima de ambientes, dormitorios y baños', function () {
    $big = searchListing([], ['rooms' => 5, 'bedrooms' => 3, 'bathrooms' => 2]);
    searchListing([], ['rooms' => 5, 'bedrooms' => 3, 'bathrooms' => 1]);
    searchListing([], ['rooms' => 2, 'bedrooms' => 1, 'bathrooms' => 2]);

    expect(searchIds(['rooms' => 4, 'bedrooms' => 3, 'bathrooms' => 2]))->toBe([$big->listing_id]);
});

it('HU-007.CA5 aplica los filtros avanzados', function () {
    $match = searchListing(
        ['allows_pets' => true, 'allows_children' => true, 'available_from' => '2027-01-10'],
        ['has_patio' => true, 'has_garage' => true, 'total_m2' => 150, 'amenities' => ['piscina']]
    );
    searchListing(['allows_pets' => false, 'allows_children' => true], ['has_patio' => true, 'has_garage' => true, 'total_m2' => 150]);
    searchListing(['allows_pets' => true, 'allows_children' => true, 'available_from' => '2027-06-01'], ['has_patio' => true, 'has_garage' => true, 'total_m2' => 150, 'amenities' => ['piscina']]);
    searchListing(['allows_pets' => true, 'allows_children' => true], ['has_patio' => true, 'has_garage' => true, 'total_m2' => 60, 'amenities' => ['piscina']]);

    expect(searchIds([
        'features'       => ['pets', 'family', 'patio', 'garage', 'pool'],
        'min_m2'         => 100,
        'available_from' => '2027-02-01',
    ]))->toBe([$match->listing_id]);
});

it('HU-007.CA6 prioriza los filtros manuales y destaca las propiedades compatibles con las preferencias', function () {
    $tenant = tenantWithPreferences(['needs_garage' => true, 'requires_pets_allowed' => true]);
    $plain = searchListing(['created_at' => now()], ['bedrooms' => 2]);
    $compatible = searchListing(['allows_pets' => true, 'created_at' => now()->subWeek()], ['bedrooms' => 2, 'has_garage' => true]);
    searchListing(['allows_pets' => true], ['bedrooms' => 1, 'has_garage' => true]);

    $this->actingAs($tenant)->get(route('properties.index', ['bedrooms' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'relevance')
            ->has('listings.data', 2)
            ->where('listings.data.0.listing_id', $compatible->listing_id)
            ->where('listings.data.0.match.compatible', true)
            ->where('listings.data.1.listing_id', $plain->listing_id)
            ->where('listings.data.1.match.compatible', false));

    // El orden elegido por el usuario pisa al de relevancia.
    expect(searchIds(['bedrooms' => 2, 'sort' => 'newest'], $tenant))->toBe([$plain->listing_id, $compatible->listing_id]);
});

it('HU-007.CA7 sólo muestra publicaciones publicadas y disponibles', function () {
    $visible = searchListing();
    searchListing(['moderation_status' => Listing::STATUS_IN_REVIEW, 'published_at' => null]);
    searchListing(['moderation_status' => Listing::STATUS_REJECTED, 'published_at' => null]);
    searchListing(['availability_status' => 'reserved']);
    searchListing(['availability_status' => 'unavailable']);

    expect(searchIds())->toBe([$visible->listing_id]);
});

it('HU-007.CA8 sin coincidencias no devuelve resultados', function () {
    searchListing(['operation_type' => 'rent']);

    $this->get(route('properties.index', ['operation_type' => 'sale']))
        ->assertInertia(fn (Assert $page) => $page->where('listings.total', 0)->has('listings.data', 0));
});

it('ignora valores de filtro inválidos', function () {
    $listing = searchListing();

    expect(searchIds(['operation_type' => 'x', 'bedrooms' => 'muchos', 'features' => ['jacuzzi'], 'neighborhood_id' => 'abc']))
        ->toBe([$listing->listing_id]);
});

// ── HU-008 Lenguaje natural ──────────────────────────────────────────────────

it('HU-008.CA1 interpreta "alquiler de 2 dormitorios en el centro hasta $200000"', function () {
    $match = searchListing(['operation_type' => 'rent', 'price' => 180000], ['bedrooms' => 2]);
    searchListing(['operation_type' => 'rent', 'price' => 250000], ['bedrooms' => 2]);
    searchListing(['operation_type' => 'sale', 'price' => 150000], ['bedrooms' => 2]);
    searchListing(['operation_type' => 'rent', 'price' => 150000], ['bedrooms' => 2, 'neighborhood_id' => $this->norte->neighborhood_id]);
    searchListing(['operation_type' => 'rent', 'price' => 150000], ['bedrooms' => 1]);

    $this->get(route('properties.index', ['q' => 'alquiler de 2 dormitorios en el centro hasta $200000']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.understood', true)
            ->where('interpretation.source', 'rules')
            ->where('filters.operation_type', 'rent')
            ->where('filters.bedrooms', 2)
            ->where('filters.max_price', 200000)
            ->where('filters.neighborhood_id', $this->centro->neighborhood_id)
            ->has('listings.data', 1)
            ->where('listings.data.0.listing_id', $match->listing_id));
});

it('HU-008.CA1 entiende el precio con la moneda adelante', function (string $price) {
    $this->get(route('properties.index', ['q' => "Casa en alquiler con 2 dormitorios, patio y hasta {$price}"]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'rules')
            ->where('filters.bedrooms', 2)
            ->where('filters.max_price', 300000));
})->with(['AR$ 300.000', 'AR$300000', 'ARS 300.000', '$300.000', '300 mil']);

it('HU-007.CA3 informa el precio más alto publicado para la barra de precio', function () {
    searchListing(['price' => 180000]);
    searchListing(['price' => 450000]);
    searchListing(['price' => 900000, 'availability_status' => 'reserved']);

    $this->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page->where('maxListedPrice', 450000));
});

it('HU-008.CA1 interpreta "casa en venta con patio y garaje"', function () {
    $match = searchListing(['operation_type' => 'sale'], ['property_type' => 'house', 'has_patio' => true, 'has_garage' => true]);
    searchListing(['operation_type' => 'sale'], ['property_type' => 'house', 'has_patio' => true, 'has_garage' => false]);
    searchListing(['operation_type' => 'sale'], ['property_type' => 'apartment', 'has_patio' => true, 'has_garage' => true]);

    expect(searchIds(['q' => 'Casa en venta con patio y garaje']))->toBe([$match->listing_id]);
});

it('HU-008.CA2 considera ubicación, precio, tipo, ambientes, mascotas, garaje y patio', function () {
    $this->get(route('properties.index', ['q' => 'Departamento en Barrio Norte con 3 ambientes, cochera, patio, que acepte mascotas, desde 100 mil hasta 1,5 millones']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.property_type', 'apartment')
            ->where('filters.neighborhood_id', $this->norte->neighborhood_id)
            ->where('filters.rooms', 3)
            ->where('filters.min_price', 100000)
            ->where('filters.max_price', 1500000)
            ->where('filters.features', ['patio', 'garage', 'pets'])
            ->has('chips', 8));
});

it('HU-008.CA2 usa los criterios estructurados que devuelve Ollama y los valida', function () {
    config(['services.ollama.key' => 'test-key', 'services.ollama.url' => 'https://ollama.test/api/generate']);
    Http::fake(['ollama.test/*' => Http::response(['response' => json_encode([
        'operation_type' => 'rent',
        'property_type'  => 'castillo',
        'neighborhood'   => 'Barrio Norte',
        'max_price'      => 300000,
        'features'       => ['garage', 'helipuerto'],
    ])])]);

    $match = searchListing(['price' => 250000], ['neighborhood_id' => $this->norte->neighborhood_id, 'has_garage' => true]);
    searchListing(['price' => 250000], ['has_garage' => true]);

    $this->get(route('properties.index', ['q' => 'algo para alquilar por el norte con lugar para el auto']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'ai')
            ->where('filters.operation_type', 'rent')
            ->missing('filters.property_type')
            ->where('filters.features', ['garage'])
            ->has('listings.data', 1)
            ->where('listings.data.0.listing_id', $match->listing_id));

    Http::assertSentCount(1);
});

it('HU-008.CA2 funciona con un Ollama local sin API key', function () {
    config(['services.ollama.key' => null, 'services.ollama.url' => 'http://localhost:11434/api/generate']);
    Http::fake(['localhost:11434/*' => Http::response(['response' => json_encode(['property_type' => 'apartment'])])]);

    $this->get(route('properties.index', ['q' => 'un depto para vivir solo']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'ai')
            ->where('filters.property_type', 'apartment'));

    Http::assertSent(fn ($request) => ! $request->hasHeader('Authorization'));
});

it('HU-008.CA2 interpreta la respuesta de Ollama Cloud envuelta en un bloque markdown', function () {
    config(['services.ollama.key' => 'test-key', 'services.ollama.url' => 'https://ollama.test/api/generate']);
    // Respuesta real tomada del log de producción (22/12/2026).
    Http::fake(['ollama.test/*' => Http::response([
        'response' => "```json\n{\n  \"operation_type\": \"rent\",\n  \"property_type\": \"apartment\",\n  \"max_price\": 100000,\n  \"features\": [\"patio\", \"garage\"]\n}\n```",
    ])]);

    // "rent" sólo lo aporta la IA: las reglas no lo detectan en esta frase.
    $this->get(route('properties.index', ['q' => 'dpto de dos propiedades con patio y cochera, maximo 100 mil pesos mensual']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'ai')
            ->where('filters.operation_type', 'rent')
            ->where('filters.property_type', 'apartment')
            ->where('filters.max_price', 100000)
            ->where('filters.features', ['patio', 'garage']));
});

it('HU-008.CA2 decodifica el JSON de la IA aunque venga con texto alrededor', function (mixed $raw, ?array $expected) {
    expect(\App\Support\Ollama::decodeJson($raw))->toBe($expected);
})->with([
    'JSON limpio' => ['{"rooms": 2}', ['rooms' => 2]],
    'bloque markdown' => ["```json\n{\"rooms\": 2}\n```", ['rooms' => 2]],
    'texto alrededor' => ["Estos son los criterios:\n```\n{\"rooms\": 2}\n```\nEspero que sirva.", ['rooms' => 2]],
    'ya decodificado' => [['rooms' => 2], ['rooms' => 2]],
    'sin JSON' => ['No pude interpretar la frase.', null],
    'JSON cortado' => ["```json\n{\"rooms\": 2", null],
    'sin respuesta' => [null, null],
]);

it('HU-008.CA2 si Ollama falla usa las reglas de interpretación', function () {
    config(['services.ollama.key' => 'test-key', 'services.ollama.url' => 'https://ollama.test/api/generate']);
    Http::fake(['ollama.test/*' => Http::response('error', 500)]);

    $this->get(route('properties.index', ['q' => 'casa en alquiler con patio']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'rules')
            ->where('filters.property_type', 'house')
            ->where('filters.features', ['patio']));
});

it('HU-008.CA3 prioriza lo interpretado y usa las preferencias para ordenar', function () {
    $tenant = tenantWithPreferences(['needs_garage' => true]);
    $withoutGarage = searchListing(['operation_type' => 'rent', 'created_at' => now()]);
    $withGarage = searchListing(['operation_type' => 'rent', 'created_at' => now()->subWeek()], ['has_garage' => true]);
    searchListing(['operation_type' => 'sale'], ['has_garage' => true]);

    expect(searchIds(['q' => 'casa en alquiler'], $tenant))->toBe([$withGarage->listing_id, $withoutGarage->listing_id]);
});

it('HU-008.CA4 una frase que no se puede interpretar muestra ejemplos de uso', function () {
    searchListing();

    $this->get(route('properties.index', ['q' => 'hola qué tal']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.understood', false)
            ->has('interpretation.examples', 4)
            ->where('filters.q', 'hola qué tal'));
});

// ── HU-009 Detalle ───────────────────────────────────────────────────────────

it('HU-009.CA1 el detalle muestra fotos, datos, precio, ubicación, requisitos, condiciones y disponibilidad', function () {
    $listing = searchListing(['available_from' => '2027-01-15'], ['title' => 'Casa céntrica', 'description' => 'Linda casa']);

    $this->get(route('properties.show', $listing->listing_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('PropertyDetail')
            ->where('property.title', 'Casa céntrica')
            ->where('property.description', 'Linda casa')
            ->where('property.neighborhood_name', 'Centro')
            ->where('property.availability_status', 'available')
            ->has('property.images')
            ->has('property.requirements_list')
            ->has('property.conditions')
            ->where('isAvailable', true));
});

it('HU-009.CA2 con enlace de mapa cargado el detalle lo ofrece', function () {
    $listing = searchListing([], ['map_url' => 'https://maps.google.com/?q=-27.57,-60.71']);

    $this->get(route('properties.show', $listing->listing_id))
        ->assertInertia(fn (Assert $page) => $page->where('property.map_url', 'https://maps.google.com/?q=-27.57,-60.71'));
});

it('HU-009.CA3 una publicación reservada o no disponible muestra el aviso correspondiente', function () {
    $reserved = searchListing(['availability_status' => 'reserved']);
    $unavailable = searchListing(['availability_status' => 'unavailable']);

    $this->get(route('properties.show', $reserved->listing_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('isAvailable', false)->where('availabilityLabel', 'Reservada'));

    $this->get(route('properties.show', $unavailable->listing_id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('isAvailable', false)->where('availabilityLabel', 'No disponible'));
});

it('una publicación en revisión sigue sin ser pública', function () {
    $listing = searchListing(['moderation_status' => Listing::STATUS_IN_REVIEW, 'published_at' => null]);

    $this->get(route('properties.show', $listing->listing_id))->assertNotFound();
});

it('HU-008.CA2 el timeout de Ollama queda por debajo del límite de ejecución de PHP', function () {
    expect(\App\Support\Ollama::safeTimeout(60, 30, 2.0))->toBe(23)
        ->and(\App\Support\Ollama::safeTimeout(10, 30, 2.0))->toBe(10)
        ->and(\App\Support\Ollama::safeTimeout(60, 0, 2.0))->toBe(60)
        ->and(\App\Support\Ollama::safeTimeout(60, 30, 29.0))->toBe(1);
});

it('HU-010.CA3 los textos de la IA nombran las propiedades por su título, nunca por su id', function () {
    $id = '6121251d-de99-4897-92ed-a1aa4a08e557';
    $fit = [['listing_id' => $id, 'title' => 'Casa con patio', 'match_count' => 3, 'cells' => []]];

    $analysis = app(\App\Services\PropertyComparisonService::class)->normalizeAiAnalysis([
        'summary' => "La propiedad {$id} es la mejor.",
        'highlights' => [['listing_id' => $id, 'text' => "ID: {$id} tiene patio."]],
        'recommended_property_id' => $id,
        'recommendation' => "La propiedad con el ID {$id} es la más recomendada.",
    ], $fit);

    expect($analysis['recommendation'])->toBe('La propiedad "Casa con patio" es la más recomendada.')
        ->and($analysis['summary'])->toBe('La propiedad "Casa con patio" es la mejor.')
        ->and($analysis['highlights'][0]['text'])->toBe('"Casa con patio" tiene patio.')
        ->and($analysis['recommended_listing_id'])->toBe($id);
});

it('HU-008.CA2 descarta los criterios que Ollama agrega y la frase no menciona', function () {
    config(['services.ollama.key' => null, 'services.ollama.url' => 'http://localhost:11434/api/generate']);
    Http::fake(['localhost:11434/*' => Http::response(['response' => json_encode([
        'operation_type' => 'rent',
        'property_type'  => 'apartment',
        'neighborhood'   => 'Barrio Norte',
        'min_price'      => 200000,
        'max_price'      => 200000,
        'rooms'          => 2,
        'bedrooms'       => 2,
        'bathrooms'      => 1,
        'features'       => ['furnished'],
    ])])]);

    $this->get(route('properties.index', ['q' => 'depto 2 dormitorios x 200 mil mensual maximo']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'ai')
            ->where('filters.operation_type', 'rent')
            ->where('filters.property_type', 'apartment')
            ->where('filters.bedrooms', 2)
            ->where('filters.max_price', 200000)
            ->missing('filters.neighborhood_id')
            ->missing('filters.min_price')
            ->missing('filters.rooms')
            ->missing('filters.bathrooms')
            ->missing('filters.features'));
});

it('HU-008.CA2 lo que detectan las reglas corrige lo que interpreta mal la IA', function () {
    config(['services.ollama.key' => null, 'services.ollama.url' => 'http://localhost:11434/api/generate']);
    Http::fake(['localhost:11434/*' => Http::response(['response' => json_encode([
        'operation_type' => 'rent',
        'property_type'  => 'house',
        'max_price'      => 200000,
    ])])]);

    $this->get(route('properties.index', ['q' => 'depto 2 dormitorios x 200 mil mensual maximo']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interpretation.source', 'ai')
            ->where('filters.operation_type', 'rent')
            ->where('filters.property_type', 'apartment')
            ->where('filters.bedrooms', 2)
            ->where('filters.max_price', 200000));
});

it('HU-010.CA1 muestra hasta 3 propiedades seleccionadas en una misma vista, en el orden elegido', function () {
    $a = searchListing([], ['title' => 'Casa A']);
    $b = searchListing([], ['title' => 'Casa B']);
    $c = searchListing([], ['title' => 'Casa C']);

    $this->get(route('compare', ['ids' => "{$c->listing_id},{$a->listing_id},{$b->listing_id}"]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Compare')
            ->where('maxProperties', 3)
            ->where('limitMessage', null)
            ->has('properties', 3)
            ->where('properties.0.title', 'Casa C')
            ->where('properties.1.title', 'Casa A')
            ->where('properties.2.title', 'Casa B'));
});

it('HU-010.CA1 el comparador no muestra publicaciones que no están aprobadas', function () {
    $published = searchListing([], ['title' => 'Aprobada']);
    $inReview = searchListing(['moderation_status' => Listing::STATUS_IN_REVIEW, 'published_at' => null]);

    $this->get(route('compare', ['ids' => "{$published->listing_id},{$inReview->listing_id}"]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('properties', 1)
            ->where('properties.0.title', 'Aprobada'));
});

it('HU-010.CA2 presenta precio, ubicación, dimensiones, ambientes, dormitorios, baños, requisitos, condiciones y disponibilidad', function () {
    $a = searchListing([
        'price'               => 350000,
        'availability_status' => 'reserved',
        'requirements'        => ['documents' => ['payslip', 'guarantor'], 'other' => null],
        'conditions'          => ['payment_method' => 'transfer', 'services_included' => null, 'allowed_use' => null, 'availability_notes' => null, 'notes' => null],
    ], ['title' => 'Casa completa', 'address' => 'San Martín 123', 'rooms' => 4, 'bedrooms' => 3, 'bathrooms' => 2, 'covered_m2' => 120, 'total_m2' => 300]);
    $b = searchListing();

    $this->get(route('compare', ['ids' => "{$a->listing_id},{$b->listing_id}"]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('properties.0.price', fn ($price) => (float) $price === 350000.0)
            ->where('properties.0.currency', 'ARS')
            ->where('properties.0.address', 'San Martín 123')
            ->where('properties.0.city_name', 'Villa Ángela')
            ->where('properties.0.neighborhood_name', 'Centro')
            ->where('properties.0.covered_m2', fn ($m2) => (float) $m2 === 120.0)
            ->where('properties.0.total_m2', fn ($m2) => (float) $m2 === 300.0)
            ->where('properties.0.rooms', 4)
            ->where('properties.0.bedrooms', 3)
            ->where('properties.0.bathrooms', 2)
            ->where('properties.0.requirements', 'Recibo de sueldo, Garantía o garante')
            ->where('properties.0.conditions', 'Forma de pago: Transferencia')
            ->where('properties.0.availability_status', 'reserved')
            ->where('properties.0.availability_label', 'Reservada'));
});

it('HU-010.CA2 presenta patio, garaje, mascotas, grupo familiar y desde cuándo está disponible', function () {
    $a = searchListing(['allows_pets' => true, 'allows_children' => false, 'available_from' => now()->addMonth()], ['has_patio' => true, 'has_garage' => false]);
    $b = searchListing(['available_from' => null]);
    $c = searchListing(['available_from' => null, 'availability_status' => 'reserved']);

    $this->get(route('compare', ['ids' => "{$a->listing_id},{$b->listing_id},{$c->listing_id}"]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('properties.0.has_patio', true)
            ->where('properties.0.has_garage', false)
            ->where('properties.0.allows_pets', true)
            ->where('properties.0.allows_children', false)
            ->where('properties.0.available_from_label', now()->addMonth()->format('d/m/Y'))
            ->where('properties.1.available_from_label', 'Inmediata')
            ->where('properties.2.available_from_label', '—'));
});

it('HU-010.CA4 al pedir más de 3 propiedades muestra el mensaje de límite máximo y compara sólo 3', function () {
    $ids = collect(range(1, 4))->map(fn () => searchListing()->listing_id)->implode(',');

    $this->get(route('compare', ['ids' => $ids]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('properties', 3)
            ->where('limitMessage', \App\Services\PropertyComparisonService::LIMIT_MESSAGE));
});

it('HU-010.CA4 el análisis asistido rechaza más de 3 propiedades', function () {
    $tenant = tenantWithPreferences();
    $ids = collect(range(1, 4))->map(fn () => searchListing()->listing_id)->all();

    $this->actingAs($tenant)
        ->postJson(route('comparisons.analyze'), ['listing_ids' => $ids])
        ->assertStatus(422)
        ->assertJsonValidationErrors('listing_ids');
});
