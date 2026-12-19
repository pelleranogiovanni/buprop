<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PropertyController;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Properties
Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{listing}', [PropertyController::class, 'show'])->name('properties.show');

// Backward-compat redirect for old Spanish URL
Route::redirect('/propiedad/{listing}', '/properties/{listing}', 301);

Route::get('/comparador', [\App\Http\Controllers\ComparisonController::class, 'index'])->name('compare');

// Comparison AI analysis (interesados con preferencias)
Route::post('/comparisons/analysis', [\App\Http\Controllers\ComparisonController::class, 'analyze'])
    ->middleware(['auth', 'verified'])
    ->name('comparisons.analyze');

// Auth routes
Route::get('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [\App\Http\Controllers\Auth\RegisterController::class, 'register'])->name('register.store');
Route::post('/logout', function () {
    Auth::logout();
    return redirect()->route('home');
})->name('logout');

// Protected routes: requieren cuenta con email validado (HU-001 CA6)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::middleware('role:owner|agency')->group(function () {
        Route::get('/publicar', [\App\Http\Controllers\PublishController::class, 'create'])->name('publish.create');
        Route::post('/publicar', [\App\Http\Controllers\PublishController::class, 'store'])->name('publish.store');
        Route::get('/listings/{listing}/edit', [\App\Http\Controllers\PublishController::class, 'edit'])->name('listings.edit');
        Route::put('/listings/{listing}', [\App\Http\Controllers\PublishController::class, 'update'])->name('listings.update');

        // Consultas y visitas recibidas (HU-011, HU-012, Fig. 30 y 31)
        Route::get('/panel/consultas', [\App\Http\Controllers\Publisher\ReceivedContactController::class, 'index'])->name('publisher.contacts.index');
        Route::post('/panel/consultas/{contactRequest}/revisada', [\App\Http\Controllers\Publisher\ReceivedContactController::class, 'markRead'])->name('publisher.contacts.read');
        Route::get('/panel/visitas', [\App\Http\Controllers\Publisher\ReceivedVisitController::class, 'index'])->name('publisher.visits.index');
        Route::post('/panel/visitas/{visitRequest}/confirmar', [\App\Http\Controllers\Publisher\ReceivedVisitController::class, 'confirm'])->name('publisher.visits.confirm');
        Route::post('/panel/visitas/{visitRequest}/rechazar', [\App\Http\Controllers\Publisher\ReceivedVisitController::class, 'reject'])->name('publisher.visits.reject');
        Route::post('/panel/visitas/{visitRequest}/realizada', [\App\Http\Controllers\Publisher\ReceivedVisitController::class, 'markDone'])->name('publisher.visits.done');
    });

    // Seguimiento del interesado (Fig. 21: "Ver todas")
    Route::middleware('role:tenant')->group(function () {
        Route::get('/mis-consultas', [\App\Http\Controllers\Tenant\SentRequestsController::class, 'contacts'])->name('tenant.contacts.index');
        Route::get('/mis-visitas', [\App\Http\Controllers\Tenant\SentRequestsController::class, 'visits'])->name('tenant.visits.index');
    });

    // Moderación de publicaciones (HU-005)
    Route::middleware('role:admin')->prefix('admin/publicaciones')->name('admin.listings.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ListingModerationController::class, 'index'])->name('index');
        Route::get('/{listing}', [\App\Http\Controllers\Admin\ListingModerationController::class, 'show'])->name('show');
        Route::post('/{listing}/aprobar', [\App\Http\Controllers\Admin\ListingModerationController::class, 'approve'])->name('approve');
        Route::post('/{listing}/rechazar', [\App\Http\Controllers\Admin\ListingModerationController::class, 'reject'])->name('reject');
        Route::post('/{listing}/suspender', [\App\Http\Controllers\Admin\ListingModerationController::class, 'suspend'])->name('suspend');
    });

    // Usuarios y roles (HU-003)
    Route::middleware('role:admin')->prefix('admin/usuarios')->name('admin.users.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\UserManagementController::class, 'index'])->name('index');
        Route::get('/{user}', [\App\Http\Controllers\Admin\UserManagementController::class, 'show'])->name('show');
        Route::put('/{user}/rol', [\App\Http\Controllers\Admin\UserManagementController::class, 'updateRole'])->name('role');
        Route::put('/{user}/estado', [\App\Http\Controllers\Admin\UserManagementController::class, 'updateStatus'])->name('status');
    });

    // Contact requests
    Route::post('/contact-requests', [\App\Http\Controllers\ContactRequestController::class, 'store'])->name('contact-requests.store');

    // Visit requests
    Route::post('/visit-requests', [\App\Http\Controllers\VisitRequestController::class, 'store'])->name('visit-requests.store');
});

// Onboarding routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/preferencias', [\App\Http\Controllers\Onboarding\PreferencesController::class, 'show'])->name('onboarding.preferences');
    Route::post('/preferencias', [\App\Http\Controllers\Onboarding\PreferencesController::class, 'store'])->name('onboarding.preferences.store');
});

require __DIR__.'/settings.php';
