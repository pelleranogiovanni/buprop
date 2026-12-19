<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Models\VisitRequest;
use App\Services\VisitRequestService;
use App\Support\VisitTerms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Solicitudes de visita recibidas ("Ver todas" y Fig. 31): confirmar, rechazar
 * y marcar como realizada.
 */
class ReceivedVisitController extends Controller
{
    public function __construct(private readonly VisitRequestService $visits) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, VisitTerms::VISIT_STATUSES) ? $status : null;

        return Inertia::render('Publisher/Visits', [
            'visits' => $this->visits->paginate($this->visits->receivedQuery($request->user()), $status),
            'filters' => ['status' => $status ?? ''],
            'statuses' => VisitTerms::VISIT_STATUSES,
        ]);
    }

    public function confirm(Request $request, VisitRequest $visitRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $visitRequest);
        $this->visits->confirm($visitRequest);

        return back()->with('success', 'La visita quedó confirmada y le avisamos al interesado por correo.');
    }

    public function reject(Request $request, VisitRequest $visitRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $visitRequest);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']], [
            'reason.max' => 'El motivo no puede superar los 500 caracteres.',
        ]);

        $this->visits->reject($visitRequest, $data['reason'] ?? null);

        return back()->with('success', 'La solicitud quedó rechazada y le avisamos al interesado por correo.');
    }

    public function markDone(Request $request, VisitRequest $visitRequest): RedirectResponse
    {
        $this->authorizeOwner($request, $visitRequest);
        $this->visits->markDone($visitRequest);

        return back()->with('success', 'La visita quedó marcada como realizada.');
    }

    private function authorizeOwner(Request $request, VisitRequest $visit): void
    {
        abort_unless($this->visits->belongsToPublisher($visit, $request->user()), 403);
    }
}
