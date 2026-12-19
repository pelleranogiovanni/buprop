<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\ContactRequestService;
use App\Services\VisitRequestService;
use App\Support\VisitTerms;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seguimiento del interesado: "Ver todas las consultas" y "Ver todas las
 * solicitudes" del panel (Fig. 21), con el detalle en un modal de sólo lectura.
 */
class SentRequestsController extends Controller
{
    public function contacts(Request $request, ContactRequestService $contacts): Response
    {
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, VisitTerms::CONTACT_STATUSES) ? $status : null;

        return Inertia::render('Tenant/Contacts', [
            'contacts' => $contacts->paginate($contacts->sentQuery($request->user()), $status),
            'filters' => ['status' => $status ?? ''],
            'statuses' => VisitTerms::CONTACT_STATUSES,
        ]);
    }

    public function visits(Request $request, VisitRequestService $visits): Response
    {
        $status = $request->string('status')->toString();
        $status = array_key_exists($status, VisitTerms::VISIT_STATUSES) ? $status : null;

        return Inertia::render('Tenant/Visits', [
            'visits' => $visits->paginate($visits->sentQuery($request->user()), $status),
            'filters' => ['status' => $status ?? ''],
            'statuses' => VisitTerms::VISIT_STATUSES,
        ]);
    }
}
