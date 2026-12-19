<?php

use App\Models\City;
use App\Models\ContactRequest;
use App\Models\Country;
use App\Models\Listing;
use App\Models\Property;
use App\Models\Province;
use App\Models\User;
use App\Models\VisitRequest;
use App\Notifications\ContactRequestReceived;
use App\Notifications\VisitRequestAnswered;
use App\Notifications\VisitRequestReceived;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
    $this->seed(RolesAndPermissionsSeeder::class);

    $country = Country::create(['name' => 'Argentina']);
    $province = Province::create(['country_id' => $country->country_id, 'name' => 'Chaco']);
    $this->city = City::create(['province_id' => $province->province_id, 'name' => 'Villa Ángela']);

    $this->publisher = contactUser('owner');
    $this->tenant = contactUser('tenant');
    $this->listing = contactListing();
});

function contactUser(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function contactListing(array $listing = []): Listing
{
    $test = test();
    $property = Property::factory()->create([
        'owner_id' => $test->publisher->id,
        'city_id' => $test->city->city_id,
        'title' => 'Casa en alquiler con patio',
    ]);

    return Listing::factory()->create([
        'property_id' => $property->property_id,
        'publisher_id' => $test->publisher->id,
        'availability_status' => 'available',
        'moderation_status' => Listing::STATUS_PUBLISHED,
        'allow_messages' => true,
        ...$listing,
    ]);
}

function contactPayload(Listing $listing): array
{
    return [
        'listing_id' => $listing->listing_id,
        'message' => 'Hola, ¿el precio es negociable? Me interesa la propiedad.',
        'contact_preference' => 'whatsapp',
        'contact_phone' => '+54 9 3735 000000',
    ];
}

function visitPayload(Listing $listing, array $data = []): array
{
    return [
        'listing_id' => $listing->listing_id,
        'preferred_date' => now()->addDays(5)->toDateString(),
        'preferred_time_slot' => 'afternoon',
        'preferred_time' => '18:00',
        'comment' => 'Quisiera conocer la propiedad.',
        'contact_phone' => '+54 9 3735 000000',
        ...$data,
    ];
}

function visitFor(array $data = []): VisitRequest
{
    $test = test();

    return VisitRequest::create([
        'listing_id' => $test->listing->listing_id,
        'requester_id' => $test->tenant->id,
        'preferred_date' => now()->addDays(5)->toDateString(),
        'preferred_time_slot' => 'afternoon',
        'preferred_time' => '18:00',
        'comment' => 'Quisiera conocer la propiedad.',
        'status' => VisitRequest::STATUS_REQUESTED,
        ...$data,
    ]);
}

// ── HU-011 Contacto ──────────────────────────────────────────────────────────

it('HU-011.CA1 el interesado envía una consulta y el publicador la recibe por correo', function () {
    $this->actingAs($this->tenant)
        ->post(route('contact-requests.store'), contactPayload($this->listing))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success');

    Notification::assertSentTo($this->publisher, ContactRequestReceived::class, function ($notification) {
        $mail = $notification->toMail($this->publisher);

        return str_contains($mail->subject, 'Casa en alquiler con patio')
            && in_array('"Hola, ¿el precio es negociable? Me interesa la propiedad."', $mail->introLines, true);
    });
});

it('HU-011.CA1 sólo un interesado puede enviar consultas', function () {
    $owner = contactUser('owner');

    $this->actingAs($owner)
        ->post(route('contact-requests.store'), contactPayload($this->listing))
        ->assertForbidden();

    expect(ContactRequest::count())->toBe(0);
});

it('HU-011.CA2 la consulta queda en el historial de la propiedad, del interesado y del publicador', function () {
    $this->actingAs($this->tenant)->post(route('contact-requests.store'), contactPayload($this->listing));

    $contact = ContactRequest::firstOrFail();
    expect($contact->listing_id)->toBe($this->listing->listing_id)
        ->and($contact->requester_id)->toBe($this->tenant->id)
        ->and($contact->listing->publisher_id)->toBe($this->publisher->id)
        ->and($contact->status)->toBe(ContactRequest::STATUS_SENT);

    $this->actingAs($this->publisher)->get(route('publisher.contacts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Publisher/Contacts')
            ->has('contacts.data', 1)
            ->where('contacts.data.0.requester.name', $this->tenant->name)
            ->where('contacts.data.0.requester.email', $this->tenant->email)
            ->where('contacts.data.0.contact_preference', 'whatsapp')
            ->where('contacts.data.0.listing.title', 'Casa en alquiler con patio'));

    $this->actingAs($this->tenant)->get(route('tenant.contacts.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Tenant/Contacts')
            ->has('contacts.data', 1)
            ->where('contacts.data.0.status_label', 'Enviada'));

    $this->actingAs($this->tenant)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('contacts', 1));
});

it('HU-011.CA2 el publicador marca la consulta como revisada y otro publicador no puede', function () {
    $this->actingAs($this->tenant)->post(route('contact-requests.store'), contactPayload($this->listing));
    $contact = ContactRequest::firstOrFail();

    $this->actingAs(contactUser('owner'))
        ->post(route('publisher.contacts.read', $contact))
        ->assertForbidden();

    $this->actingAs($this->publisher)
        ->post(route('publisher.contacts.read', $contact))
        ->assertSessionHas('success');

    expect($contact->fresh()->status)->toBe(ContactRequest::STATUS_READ);

    $this->actingAs($this->tenant)->get(route('tenant.contacts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('contacts.data.0.status_label', 'Revisada'));
});

it('HU-011.CA3 si la propiedad no está disponible informa su estado y no envía la consulta', function () {
    $listing = contactListing(['availability_status' => 'reserved']);

    $this->actingAs($this->tenant)
        ->post(route('contact-requests.store'), contactPayload($listing))
        ->assertSessionHasErrors(['message' => 'Esta propiedad está reservada y por ahora no recibe consultas.']);

    expect(ContactRequest::count())->toBe(0);
    Notification::assertNothingSent();
});

// ── HU-012 Solicitud de visita ───────────────────────────────────────────────

it('HU-012.CA1 la solicitud de visita se envía al propietario o inmobiliaria', function () {
    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($this->listing))
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($this->publisher, VisitRequestReceived::class);

    $this->actingAs($this->publisher)->get(route('publisher.visits.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Publisher/Visits')
            ->has('visits.data', 1)
            ->where('visits.data.0.status', VisitRequest::STATUS_REQUESTED)
            ->where('visits.data.0.can_confirm', true));
});

it('HU-012.CA1 una propiedad no disponible no recibe solicitudes de visita', function () {
    $listing = contactListing(['availability_status' => 'unavailable']);

    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($listing))
        ->assertSessionHasErrors('preferred_date');

    expect(VisitRequest::count())->toBe(0);
});

it('HU-012.CA2 registra la fecha y franja preferidas y se las envía al publicador', function () {
    $date = now()->addDays(7)->toDateString();

    $this->actingAs($this->tenant)->post(route('visit-requests.store'), visitPayload($this->listing, [
        'preferred_date' => $date, 'preferred_time_slot' => 'morning', 'preferred_time' => '10:00',
    ]));

    $visit = VisitRequest::firstOrFail();
    expect($visit->preferred_date->toDateString())->toBe($date)
        ->and($visit->preferred_time_slot)->toBe('morning')
        ->and($visit->preferred_time)->toBe('10:00')
        ->and($visit->comment['text'])->toBe('Quisiera conocer la propiedad.');

    Notification::assertSentTo($this->publisher, VisitRequestReceived::class, function ($notification) {
        $lines = implode(' ', $notification->toMail($this->publisher)->introLines);

        return str_contains($lines, now()->addDays(7)->format('d/m/Y').', mañana (10:00)');
    });
});

it('HU-012.CA3 no permite otra solicitud mientras haya una pendiente para la misma propiedad', function () {
    visitFor();

    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($this->listing))
        ->assertSessionHasErrors('preferred_date');

    expect(VisitRequest::count())->toBe(1);
});

it('HU-012.CA3 una visita confirmada y futura también cuenta como pendiente', function () {
    visitFor(['status' => VisitRequest::STATUS_SCHEDULED]);

    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($this->listing))
        ->assertSessionHasErrors('preferred_date');
});

it('HU-012.CA3 rechazada, realizada o confirmada con fecha pasada no bloquean una nueva solicitud', function (array $previous) {
    visitFor($previous);

    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($this->listing))
        ->assertSessionHasNoErrors();

    expect(VisitRequest::count())->toBe(2);
})->with([
    'rechazada' => [['status' => VisitRequest::STATUS_CANCELLED]],
    'realizada' => [['status' => VisitRequest::STATUS_DONE]],
    'confirmada vencida' => [fn () => ['status' => VisitRequest::STATUS_SCHEDULED, 'preferred_date' => now()->subDay()->toDateString()]],
]);

it('HU-012.CA3 la otra propiedad o el otro interesado no quedan bloqueados', function () {
    visitFor();
    $other = contactListing();

    $this->actingAs($this->tenant)
        ->post(route('visit-requests.store'), visitPayload($other))
        ->assertSessionHasNoErrors();

    $this->actingAs(contactUser('tenant'))
        ->post(route('visit-requests.store'), visitPayload($this->listing))
        ->assertSessionHasNoErrors();
});

// ── Fig. 31: gestión de la solicitud por el publicador ───────────────────────

it('el publicador confirma la visita y el interesado recibe un correo', function () {
    $visit = visitFor();

    $this->actingAs($this->publisher)
        ->post(route('publisher.visits.confirm', $visit))
        ->assertSessionHas('success');

    expect($visit->fresh()->status)->toBe(VisitRequest::STATUS_SCHEDULED);
    Notification::assertSentTo($this->tenant, VisitRequestAnswered::class, fn ($n) => str_contains($n->toMail($this->tenant)->subject, 'confirmada'));
});

it('el publicador rechaza con motivo: queda registrado sin perder el comentario y se avisa al interesado', function () {
    $visit = visitFor();

    $this->actingAs($this->publisher)
        ->post(route('publisher.visits.reject', $visit), ['reason' => 'No hay disponibilidad en la fecha solicitada.'])
        ->assertSessionHas('success');

    $visit->refresh();
    expect($visit->status)->toBe(VisitRequest::STATUS_CANCELLED)
        ->and($visit->comment)->toBe(['text' => 'Quisiera conocer la propiedad.', 'rejection_reason' => 'No hay disponibilidad en la fecha solicitada.']);

    Notification::assertSentTo($this->tenant, VisitRequestAnswered::class, function ($n) {
        $mail = $n->toMail($this->tenant);

        return str_contains($mail->subject, 'rechazada')
            && in_array('Motivo: No hay disponibilidad en la fecha solicitada.', $mail->introLines, true);
    });

    $this->actingAs($this->tenant)->get(route('tenant.visits.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('visits.data.0.status_label', 'Cancelada')
            ->where('visits.data.0.rejection_reason', 'No hay disponibilidad en la fecha solicitada.'));
});

it('el publicador marca como realizada una visita confirmada aunque no haya pasado la fecha', function () {
    $visit = visitFor(['status' => VisitRequest::STATUS_SCHEDULED, 'preferred_date' => now()->addDays(3)->toDateString()]);

    $this->actingAs($this->publisher)
        ->post(route('publisher.visits.done', $visit))
        ->assertSessionHas('success');

    expect($visit->fresh()->status)->toBe(VisitRequest::STATUS_DONE);
});

it('no se puede confirmar una visita ya respondida ni marcar realizada una pendiente', function () {
    $cancelled = visitFor(['status' => VisitRequest::STATUS_CANCELLED]);
    $requested = visitFor();

    $this->actingAs($this->publisher)
        ->post(route('publisher.visits.confirm', $cancelled))
        ->assertSessionHasErrors('status');
    $this->actingAs($this->publisher)
        ->post(route('publisher.visits.done', $requested))
        ->assertSessionHasErrors('status');

    expect($cancelled->fresh()->status)->toBe(VisitRequest::STATUS_CANCELLED)
        ->and($requested->fresh()->status)->toBe(VisitRequest::STATUS_REQUESTED);
});

it('sólo el publicador de la propiedad gestiona sus visitas', function () {
    $visit = visitFor();

    $this->actingAs(contactUser('agency'))
        ->post(route('publisher.visits.confirm', $visit))
        ->assertForbidden();
    $this->actingAs($this->tenant)
        ->post(route('publisher.visits.confirm', $visit))
        ->assertForbidden();

    expect($visit->fresh()->status)->toBe(VisitRequest::STATUS_REQUESTED);
});

it('el panel del publicador muestra las consultas y visitas recientes con su detalle', function () {
    $this->actingAs($this->tenant)->post(route('contact-requests.store'), contactPayload($this->listing));
    visitFor();

    $this->actingAs($this->publisher)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Publisher/Dashboard')
            ->has('recentContacts', 1)
            ->where('recentContacts.0.requester.email', $this->tenant->email)
            ->has('recentVisits', 1)
            ->where('recentVisits.0.preferred_time', '18:00'));
});
