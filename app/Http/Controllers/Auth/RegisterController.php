<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;
use App\Services\UserRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function __construct(
        private readonly UserRegistrationService $registrationService
    ) {}

    public function showRegistrationForm(): Response
    {
        return Inertia::render('auth/register');
    }

    public function register(RegisterUserRequest $request): RedirectResponse
    {
        $user = $this->registrationService->register($request->validated());

        Auth::login($user);

        return redirect()->route('verification.notice');
    }
}
