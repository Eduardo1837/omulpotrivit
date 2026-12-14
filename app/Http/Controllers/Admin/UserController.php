<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PromotionPlanService;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService,
        protected PromotionPlanService $promotionPlanService
    ) {
    }

    public function index()
    {
        $users = $this->userService->getAllUsersWithListings();

        return view('admin.users.index', compact('users'));
    }

    public function subscriptions(int|string $id)
    {
        $user = $this->userService->getUserById($id);
        if (!$user) {
            abort(404);
        }

        $promotions = $this->promotionPlanService->getUserPromotionsHistory($id);

        return view('admin.users.subscriptions', compact('user', 'promotions'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,user',
            'city' => 'nullable|string|max:255',
        ]);

        $this->userService->createUser($validated, auth()->id());

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(int|string $id)
    {
        $user = $this->userService->getUserById($id);
        if (!$user) {
            abort(404);
        }

        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, int|string $id)
    {
        $user = $this->userService->getUserById($id);
        if (!$user) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $id,
            'role' => 'required|in:admin,user',
            'city' => 'nullable|string|max:255',
        ]);

        if (!$this->userService->updateUser($id, $validated, auth()->id())) {
            return back()->withInput()->with('error', 'Failed to update user (you cannot demote yourself).');
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(int|string $id)
    {
        $user = $this->userService->getUserById($id);
        if (!$user) {
            abort(404);
        }

        if (!$this->userService->deleteUser($id, auth()->id())) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete yourself.');
        }

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
