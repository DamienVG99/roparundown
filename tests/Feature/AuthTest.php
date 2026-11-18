<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_logs_in_with_password_and_lands_on_role_home(): void
    {
        User::factory()->role(Role::Dj)->create(['email' => 'dj@roparun.test']);

        $this->post('/login', ['email' => 'dj@roparun.test', 'password' => 'password'])
            ->assertRedirect(route('schermen.dj'));
    }

    public function test_wrong_password_is_refused(): void
    {
        User::factory()->create(['email' => 'x@roparun.test']);

        $this->post('/login', ['email' => 'x@roparun.test', 'password' => 'fout'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reporter_logs_in_with_personal_link(): void
    {
        $reporter = User::factory()->role(Role::Verslaggever)->create(['password' => null]);
        $token = $reporter->issueLoginToken();

        $this->get("/l/{$token}")->assertRedirect(route('insturen.create'));
        $this->assertAuthenticatedAs($reporter);
    }

    public function test_expired_or_unknown_link_is_refused(): void
    {
        $reporter = User::factory()->role(Role::Verslaggever)->create();
        $token = $reporter->issueLoginToken();
        $reporter->forceFill(['login_token_expires_at' => now()->subMinute()])->save();

        $this->get("/l/{$token}")->assertNotFound();
        $this->get('/l/onzin')->assertNotFound();
    }

    public function test_roles_guard_their_pages(): void
    {
        $reporter = User::factory()->role(Role::Verslaggever)->create();
        $regie = User::factory()->role(Role::Regie)->create();
        $boss = User::factory()->role(Role::Eindredactie)->create();

        $this->actingAs($reporter)->get(route('regie.rundown'))->assertForbidden();
        $this->actingAs($reporter)->get(route('insturen.create'))->assertOk();
        $this->actingAs($regie)->get(route('regie.rundown'))->assertOk();
        $this->actingAs($regie)->get(route('beheer.uursjablonen'))->assertForbidden();
        $this->actingAs($boss)->get(route('beheer.uursjablonen'))->assertOk();
        $this->actingAs($boss)->get(route('schermen.nieuws'))->assertOk();
    }

    public function test_guests_go_to_login(): void
    {
        $this->get(route('regie.rundown'))->assertRedirect('/login');
    }
}
