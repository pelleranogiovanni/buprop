<?php

use App\Models\City;
use App\Models\Country;
use App\Models\Listing;
use App\Models\ModerationLog;
use App\Models\Neighborhood;
use App\Models\Property;
use App\Models\Province;
use App\Models\User;
use App\Notifications\ListingApproved;
use App\Notifications\ListingRejected;
use App\Notifications\ListingSuspended;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $country = Country::create(['name' => 'Argentina']);
    $province = Province::create(['country_id' => $country->country_id, 'name' => 'Chaco']);
    $this->city = City::create(['province_id' => $province->province_id, 'name' => 'Villa Ángela']);
    $this->neighborhood = Neighborhood::create(['city_id' => $this->city->city_id, 'name' => 'Centro']);

    $this->admin = moderationUser('admin');
});

function moderationUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role);

    return $user;
}

function listingFor(User $publisher, array $listing = [], array $property = []): Listing
{
    $test = test();

    $propertyModel = Property::factory()->create([
        'owner_id'        => $publisher->id,
        'city_id'         => $test->city->city_id,
        'neighborhood_id' => $test->neighborhood->neighborhood_id,
        'title'           => 'Casa en alquiler con patio',
        ...$property,
    ]);
    $propertyModel->images()->create(['url' => '/storage/properties/a.jpg', 'sort_order' => 1, 'is_cover' => true]);

    return Listing::factory()->create([
        'property_id'         => $propertyModel->property_id,
        'publisher_id'        => $publisher->id,
        'operation_type'      => 'rent',
        'availability_status' => 'available',
        'moderation_status'   => Listing::STATUS_IN_REVIEW,
        'published_at'        => null,
        ...$listing,
    ]);
}

it('HU-005.CA1 el admin ve el panel con título, operación, publicador, fecha y estado', function () {
    $agency = moderationUser('agency', ['name' => 'Ana Gómez', 'business_name' => 'Inmobiliaria Centro']);
    $inReview = listingFor($agency);
    listingFor($agency, ['moderation_status' => Listing::STATUS_PUBLISHED, 'published_at' => now()], ['title' => 'Departamento céntrico']);

    $this->actingAs($this->admin)
        ->get(route('admin.listings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Listings/Index')
            ->where('stats', ['in_review' => 1, 'published' => 1, 'rejected' => 0, 'reviewed' => 1])
            ->has('listings.data', 2)
            // Lo que espera revisión va primero.
            ->where('listings.data.0.listing_id', $inReview->listing_id)
            ->where('listings.data.0.title', 'Casa en alquiler con patio')
            ->where('listings.data.0.operation_type', 'rent')
            ->where('listings.data.0.publisher.name', 'Inmobiliaria Centro')
            ->where('listings.data.0.publisher.type', 'agency')
            ->where('listings.data.0.moderation_status', 'in_review')
            ->where('listings.data.0.created_at', $inReview->created_at->toDateString()));

    $this->get(route('admin.listings.show', $inReview))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Listings/Show')
            ->where('listing.title', 'Casa en alquiler con patio')
            ->where('listing.publisher.name', 'Inmobiliaria Centro')
            ->has('listing.checklist', 6));
});

it('HU-005.CA1 sólo el administrador accede al panel de revisión', function () {
    $listing = listingFor(moderationUser('owner'));

    foreach (['owner', 'agency', 'tenant'] as $role) {
        $user = moderationUser($role);
        $this->actingAs($user)->get(route('admin.listings.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.listings.approve', $listing))->assertForbidden();
        $this->actingAs($user)->post(route('admin.listings.reject', $listing), ['reason' => 'Motivo de prueba suficiente'])->assertForbidden();
    }

    expect($listing->refresh()->moderation_status)->toBe(Listing::STATUS_IN_REVIEW);

    $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('admin.listings.index'));
});

it('HU-005.CA2 aprobar publica, hace visible el anuncio, registra la acción y notifica al publicador', function () {
    $owner = moderationUser('owner');
    $listing = listingFor($owner);

    $this->get(route('properties.show', $listing))->assertNotFound();

    $this->actingAs($this->admin)
        ->post(route('admin.listings.approve', $listing))
        ->assertRedirect(route('admin.listings.show', $listing))
        ->assertSessionHas('moderationResult', 'published');

    $listing->refresh();
    expect($listing->moderation_status)->toBe(Listing::STATUS_PUBLISHED)
        ->and($listing->published_at)->not->toBeNull()
        ->and($listing->rejected_at)->toBeNull();

    $log = ModerationLog::sole();
    expect($log->action)->toBe('approved')
        ->and($log->admin_id)->toBe($this->admin->id)
        ->and($log->listing_id)->toBe($listing->listing_id);

    Notification::assertSentTo($owner, ListingApproved::class, fn ($notification) => $notification->listing->is($listing));

    auth()->logout();
    $this->get(route('properties.show', $listing))->assertOk();
});

it('HU-004.CA9 al aprobar la publicación pasa a publicada y aparece en el listado', function () {
    $listing = listingFor(moderationUser('agency'));

    $this->get(route('properties.index'))->assertInertia(fn (Assert $page) => $page->has('listings.data', 0));

    $this->actingAs($this->admin)->post(route('admin.listings.approve', $listing));
    auth()->logout();

    $this->get(route('properties.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('listings.data', 1)
            ->where('listings.data.0.listing_id', $listing->listing_id));
});

it('HU-005.CA3 rechazar exige motivo, cambia a rechazada y notifica al publicador con el motivo', function () {
    $owner = moderationUser('owner');
    $listing = listingFor($owner);

    $this->actingAs($this->admin)
        ->post(route('admin.listings.reject', $listing), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Indicá el motivo del rechazo.']);

    expect($listing->refresh()->moderation_status)->toBe(Listing::STATUS_IN_REVIEW);
    Notification::assertNothingSent();

    $reason = 'Las fotos no corresponden a la propiedad publicada.';

    $this->post(route('admin.listings.reject', $listing), ['reason' => $reason])
        ->assertRedirect(route('admin.listings.show', $listing))
        ->assertSessionHas('moderationResult', 'rejected');

    $listing->refresh();
    expect($listing->moderation_status)->toBe(Listing::STATUS_REJECTED)
        ->and($listing->rejected_at)->not->toBeNull()
        ->and($listing->published_at)->toBeNull()
        ->and($listing->latestRejectionReason())->toBe($reason);

    expect(ModerationLog::sole())
        ->action->toBe('rejected')
        ->reason->toBe($reason);

    Notification::assertSentTo($owner, ListingRejected::class, fn ($notification) => $notification->reason === $reason);

    // El publicador ve el motivo al editarla.
    $this->actingAs($owner)
        ->get(route('listings.edit', $listing))
        ->assertInertia(fn (Assert $page) => $page->where('listing.rejection_reason', $reason));
});

it('sólo se moderan publicaciones en revisión', function () {
    $listing = listingFor(moderationUser('owner'), ['moderation_status' => Listing::STATUS_PUBLISHED, 'published_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('admin.listings.reject', $listing), ['reason' => 'Motivo de prueba suficiente'])
        ->assertSessionHasErrors('moderation');

    expect($listing->refresh()->moderation_status)->toBe(Listing::STATUS_PUBLISHED);
    expect(ModerationLog::count())->toBe(0);
});

it('HU-005.CA4 filtra por usuario, tipo de operación y fecha', function () {
    $ana = moderationUser('agency', ['name' => 'Ana', 'business_name' => 'Inmobiliaria Centro']);
    $luis = moderationUser('owner', ['name' => 'Luis Pérez']);

    $old = listingFor($ana, ['operation_type' => 'sale'], ['title' => 'Casa en venta']);
    $old->forceFill(['created_at' => '2026-06-10 12:00:00'])->save();
    $recent = listingFor($luis, ['operation_type' => 'rent'], ['title' => 'Departamento en alquiler']);
    $recent->forceFill(['created_at' => '2026-06-20 12:00:00'])->save();

    $ids = fn (array $filters) => collect(
        $this->actingAs($this->admin)->get(route('admin.listings.index', $filters))->viewData('page')['props']['listings']['data']
    )->pluck('listing_id')->all();

    expect($ids(['search' => 'luis']))->toBe([$recent->listing_id])
        ->and($ids(['search' => 'inmobiliaria centro']))->toBe([$old->listing_id])
        ->and($ids(['operation' => 'sale']))->toBe([$old->listing_id])
        ->and($ids(['publisher_type' => 'owner']))->toBe([$recent->listing_id])
        ->and($ids(['date_from' => '2026-06-15']))->toBe([$recent->listing_id])
        ->and($ids(['date_to' => '2026-06-15']))->toBe([$old->listing_id])
        ->and($ids(['date_from' => '2026-06-01', 'date_to' => '2026-06-30', 'operation' => 'rent']))->toBe([$recent->listing_id])
        ->and($ids(['status' => 'rejected']))->toBe([]);
});

it('el admin puede suspender una publicación publicada con motivo (TFG, Roles y permisos)', function () {
    $owner = moderationUser('owner');
    $listing = listingFor($owner, ['moderation_status' => Listing::STATUS_PUBLISHED, 'published_at' => now()]);
    $reason = 'Se recibieron reportes de que la propiedad ya no está disponible.';

    $this->actingAs($this->admin)
        ->post(route('admin.listings.suspend', $listing), ['reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Indicá el motivo de la suspensión.']);

    $this->post(route('admin.listings.suspend', $listing), ['reason' => $reason])
        ->assertRedirect(route('admin.listings.show', $listing))
        ->assertSessionHas('moderationResult', 'suspended');

    $listing->refresh();
    expect($listing->moderation_status)->toBe(Listing::STATUS_REJECTED)
        ->and($listing->published_at)->toBeNull()
        ->and($listing->latestRejectionReason())->toBe($reason)
        ->and(ModerationLog::sole()->action)->toBe('suspended');

    Notification::assertSentTo($owner, ListingSuspended::class);

    auth()->logout();
    $this->get(route('properties.show', $listing))->assertNotFound();

    // El publicador la ve como suspendida, la corrige y vuelve a revisión.
    $this->actingAs($owner)
        ->get(route('listings.edit', $listing))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listing.rejection_action', 'suspended')
            ->where('listing.rejection_reason', $reason));
});

it('sólo se suspenden publicaciones publicadas y sólo lo hace el admin', function () {
    $owner = moderationUser('owner');
    $inReview = listingFor($owner);
    $published = listingFor($owner, ['moderation_status' => Listing::STATUS_PUBLISHED, 'published_at' => now()]);

    $this->actingAs($this->admin)
        ->post(route('admin.listings.suspend', $inReview), ['reason' => 'Motivo de prueba suficiente'])
        ->assertSessionHasErrors('moderation');

    $this->actingAs($owner)
        ->post(route('admin.listings.suspend', $published), ['reason' => 'Motivo de prueba suficiente'])
        ->assertForbidden();

    expect($published->refresh()->moderation_status)->toBe(Listing::STATUS_PUBLISHED)
        ->and(ModerationLog::count())->toBe(0);
});
