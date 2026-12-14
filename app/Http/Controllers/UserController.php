<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ResetUserPasswordRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $roles = UserRole::cases();

        return view('users.index', compact('users', 'roles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::query()->create([
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => isset($validated['email']) && $validated['email'] !== '' ? trim($validated['email']) : null,
            'role' => UserRole::from($validated['role']),
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', 'User account created successfully.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();
        $newRole = UserRole::from($validated['role']);
        $newActive = $request->boolean('is_active', $user->is_active);

        if ($this->wouldRemoveLastActiveAdmin($user, $newRole, $newActive)) {
            return back()
                ->withErrors(['user' => 'Cannot deactivate or demote the only active Administrator account.'])
                ->with('error', 'Cannot deactivate or demote the only active Administrator account.');
        }

        $user->update([
            'name' => trim($validated['name']),
            'username' => trim($validated['username']),
            'email' => isset($validated['email']) && $validated['email'] !== '' ? trim($validated['email']) : null,
            'role' => $newRole,
            'is_active' => $newActive,
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "Account '{$user->username}' updated successfully.");
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        $newActive = ! $user->is_active;

        if ($this->wouldRemoveLastActiveAdmin($user, $user->role, $newActive)) {
            return back()
                ->withErrors(['user' => 'Cannot deactivate the only active Administrator account.'])
                ->with('error', 'Cannot deactivate the only active Administrator account.');
        }

        $user->update([
            'is_active' => $newActive,
        ]);

        $stateLabel = $newActive ? 'activated' : 'deactivated';

        return redirect()
            ->route('users.index')
            ->with('success', "User '{$user->username}' has been {$stateLabel}.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        return redirect()
            ->route('users.index')
            ->with('success', "Password reset for user '{$user->username}'.");
    }

    private function wouldRemoveLastActiveAdmin(User $user, UserRole $targetRole, bool $targetActive): bool
    {
        $wasActiveAdmin = $user->isAdministrator() && $user->is_active;
        $remainsActiveAdmin = $targetRole === UserRole::Administrator && $targetActive;

        if (! $wasActiveAdmin || $remainsActiveAdmin) {
            return false;
        }

        return User::query()
            ->where('role', UserRole::Administrator->value)
            ->where('is_active', true)
            ->where('id', '!=', $user->id)
            ->count() === 0;
    }
}
