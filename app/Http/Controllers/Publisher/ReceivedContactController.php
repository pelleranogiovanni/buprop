<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Models\ContactRequest;
use App\Services\ContactRequestService;
use App\Support\VisitTerms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Consultas recibidas por el propietario o inmobiliaria ("Ver todas" y Fig. 30).
 */
class ReceivedContactController extends Controller
{
    public function __construct(private readonly ContactRequestService $contacts) {}

    public function index(Request $request): Response
    {
        $status = $this->status($request, VisitTerms::CONTACT_STATUSES);

        return Inertia::render('Publisher/Contacts', [
            'contacts' => $this->contacts->paginate($this->contacts->receivedQuery($request->user()), $status),
            'filters' => ['status' => $status ?? ''],
            'statuses' => VisitTerms::CONTACT_STATUSES,
        ]);
    }

    public function markRead(Request $request, ContactRequest $contactRequest): RedirectResponse
    {
        abort_unless($this->contacts->belongsToPublisher($contactRequest, $request->user()), 403);

        $this->contacts->markRead($contactRequest);

        return back()->with('success', 'La consulta quedó marcada como revisada.');
    }

    /**
     * @param  array<string, string>  $statuses
     */
    private function status(Request $request, array $statuses): ?string
    {
        $status = $request->string('status')->toString();

        return array_key_exists($status, $statuses) ? $status : null;
    }
}
