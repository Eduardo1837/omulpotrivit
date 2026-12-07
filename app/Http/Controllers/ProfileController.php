<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\EntityLogService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected EntityLogService $entityLog
    ) {
    }
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        $this->userService->invalidateUsersCache([
            'action' => 'profile_updated',
            'user_id' => $request->user()->id,
        ]);

        $this->entityLog->info(EntityLogService::ENTITY_USER, 'profile_updated', $request->user()->id, [
            'updated_fields' => array_keys($request->validated()),
        ], $request->user()->id);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();
        $userId = $user->id;

        Auth::logout();

        $user->delete();

        $this->userService->invalidateUsersCache([
            'action' => 'profile_deleted',
            'user_id' => $userId,
        ]);

        $this->entityLog->warning(EntityLogService::ENTITY_USER, 'profile_deleted', $userId, [
            'email' => $user->email,
        ], $userId);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
