<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OfficeAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected $seed = true;

    public function test_active_account_can_login_and_logout(): void
    {
        $user = User::factory()->create()->assignRole('User');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/letters/inbox');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login_or_keep_using_existing_session(): void
    {
        $user = User::factory()->create(['active' => false])->assignRole('User');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($user)->get('/letters/inbox')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_public_registration_is_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }
}
