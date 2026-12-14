<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_log_in_with_username_and_password(): void
    {
        $user = User::factory()->staff()->create([
            'username' => 'staffuser',
            'password' => 'secret123',
            'is_active' => true,
        ]);

        $response = $this->post(route('login.attempt'), [
            'username' => 'staffuser',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        User::factory()->staff()->inactive()->create([
            'username' => 'inactivestaff',
            'password' => 'secret123',
        ]);

        $response = $this->post(route('login.attempt'), [
            'username' => 'inactivestaff',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_deactivated_logged_in_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->staff()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->update(['is_active' => false]);

        $response = $this->actingAs($user->fresh())->get(route('dashboard'));
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_cannot_access_category_or_user_management(): void
    {
        $staff = User::factory()->staff()->create();
        $category = Category::factory()->create();
        $otherUser = User::factory()->staff()->create();

        $this->actingAs($staff)->get(route('categories.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('categories.store'), [
            'name' => 'Unauthorized Cat',
            'price_per_kg' => 50,
        ])->assertForbidden();
        $this->actingAs($staff)->patch(route('categories.toggle-status', $category))->assertForbidden();

        $this->actingAs($staff)->get(route('users.index'))->assertForbidden();
        $this->actingAs($staff)->post(route('users.store'), [
            'name' => 'New User',
            'username' => 'newuser',
            'role' => UserRole::Staff->value,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->actingAs($staff)->patch(route('users.toggle-status', $otherUser))->assertForbidden();
    }

    public function test_administrator_can_access_category_and_user_management(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->get(route('categories.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
    }

    public function test_cannot_deactivate_or_demote_the_only_active_administrator(): void
    {
        $onlyAdmin = User::factory()->administrator()->create(['is_active' => true]);

        $deactivateResponse = $this->actingAs($onlyAdmin)
            ->patch(route('users.toggle-status', $onlyAdmin));

        $deactivateResponse->assertSessionHasErrors('user');
        $this->assertTrue($onlyAdmin->fresh()->is_active);

        $demoteResponse = $this->actingAs($onlyAdmin)
            ->put(route('users.update', $onlyAdmin), [
                'name' => $onlyAdmin->name,
                'username' => $onlyAdmin->username,
                'email' => $onlyAdmin->email,
                'role' => UserRole::Staff->value,
                'is_active' => '1',
            ]);

        $demoteResponse->assertSessionHasErrors('user');
        $this->assertSame(UserRole::Administrator, $onlyAdmin->fresh()->role);
    }
}
