<?php

namespace Tests\Feature\Beheer;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_eindredactie_account(): void
    {
        $this->artisan('rundown:maak-beheerder', ['naam' => 'Damiën', 'email' => 'd@example.nl', '--wachtwoord' => 'geheim-wachtwoord'])
            ->assertSuccessful();

        $this->assertSame(Role::Eindredactie, User::where('email', 'd@example.nl')->first()->role);
    }

    public function test_refuses_existing_email(): void
    {
        User::factory()->create(['email' => 'd@example.nl']);

        $this->artisan('rundown:maak-beheerder', ['naam' => 'B', 'email' => 'd@example.nl'])->assertFailed();
    }
}
