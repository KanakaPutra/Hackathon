<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_registration_screen_or_submit_registration(): void
    {
        $this->get(route('register'))->assertRedirect(route('login'));

        $this->post(route('register.store'), [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.com']);
    }

    public function test_non_admin_users_are_forbidden_from_registering_accounts(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('register'))->assertForbidden();

        $this->actingAs($user)->post(route('register.store'), [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.com']);
    }

    public function test_authenticated_admin_can_view_and_submit_admin_registration(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('register'))->assertOk();

        $response = $this->actingAs($admin)->post(route('register.store'), [
            'name' => 'Second Admin',
            'email' => 'second-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('register'));

        $this->assertAuthenticatedAs($admin);

        $created = User::where('email', 'second-admin@example.com')->first();
        $this->assertNotNull($created);
        $this->assertTrue($created->isAdmin());
    }
}
