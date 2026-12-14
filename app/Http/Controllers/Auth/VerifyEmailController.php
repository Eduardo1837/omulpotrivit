<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {
    }

    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $redirectRoute = route($this->userService->homeRouteFor($request->user()), absolute: false);

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($redirectRoute.'?verified=1');
        }

        if ($this->userService->markEmailAsVerified($request->user())) {
            event(new Verified($request->user()));
        }

        return redirect()->intended($redirectRoute.'?verified=1');
    }
}
