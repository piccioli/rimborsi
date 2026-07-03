<?php

namespace Tests\Feature;

use App\Enums\RuoloUtente;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\Gruppo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_utenti_resource(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/utenti')
            ->assertSuccessful();
    }

    public function test_non_admin_cannot_access_the_utenti_resource(): void
    {
        $utente = User::factory()->utente()->create();

        $this->actingAs($utente)
            ->get('/admin/utenti')
            ->assertForbidden();
    }

    public function test_admin_can_create_an_utente_with_gruppo(): void
    {
        $admin = User::factory()->admin()->create();
        $gruppo = Gruppo::factory()->create();

        Livewire::actingAs($admin)
            ->test(CreateUser::class)
            ->fillForm([
                'nome' => 'Mario',
                'cognome' => 'Rossi',
                'email' => 'mario.rossi@example.com',
                'password' => 'password123',
                'role' => RuoloUtente::Utente->value,
                'gruppo_id' => $gruppo->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'mario.rossi@example.com',
            'role' => RuoloUtente::Utente->value,
            'gruppo_id' => $gruppo->id,
        ]);

        $user = User::where('email', 'mario.rossi@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $user->password));
    }

    public function test_admin_can_create_a_tesoriere_without_gruppo(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CreateUser::class)
            ->fillForm([
                'nome' => 'Tina',
                'cognome' => 'Tesoriere',
                'email' => 'tina.tesoriere@example.com',
                'password' => 'password123',
                'role' => RuoloUtente::Tesoriere->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'tina.tesoriere@example.com',
            'role' => RuoloUtente::Tesoriere->value,
            'gruppo_id' => null,
        ]);
    }

    public function test_creating_a_responsabile_without_gruppo_fails_validation(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CreateUser::class)
            ->fillForm([
                'nome' => 'Rita',
                'cognome' => 'Responsabile',
                'email' => 'rita.responsabile@example.com',
                'password' => 'password123',
                'role' => RuoloUtente::Responsabile->value,
                'gruppo_id' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['gruppo_id' => 'required']);

        $this->assertDatabaseMissing('users', ['email' => 'rita.responsabile@example.com']);
    }

    public function test_admin_can_deactivate_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $utente = User::factory()->utente()->create(['active' => true]);

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $utente->getRouteKey()])
            ->fillForm(['active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', ['id' => $utente->id, 'active' => false]);
    }

    public function test_editing_a_user_without_filling_password_keeps_the_existing_hash(): void
    {
        $admin = User::factory()->admin()->create();
        $utente = User::factory()->utente()->create();
        $originalPassword = $utente->password;

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $utente->getRouteKey()])
            ->fillForm(['telefono' => '3331234567', 'password' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($originalPassword, $utente->refresh()->password);
        $this->assertSame('3331234567', $utente->telefono);
    }

    public function test_changing_role_from_utente_to_tesoriere_clears_the_gruppo(): void
    {
        $admin = User::factory()->admin()->create();
        $utente = User::factory()->utente()->create();

        Livewire::actingAs($admin)
            ->test(EditUser::class, ['record' => $utente->getRouteKey()])
            ->fillForm([
                'role' => RuoloUtente::Tesoriere->value,
                'gruppo_id' => null,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('users', [
            'id' => $utente->id,
            'role' => RuoloUtente::Tesoriere->value,
            'gruppo_id' => null,
        ]);
    }
}
