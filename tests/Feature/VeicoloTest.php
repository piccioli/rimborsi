<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Veicolo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VeicoloTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_add_a_veicolo(): void
    {
        $this->post('/profilo/veicoli', [
            'targa' => 'AB123CD',
            'modello' => 'Fiat Panda',
            'alimentazione' => 'benzina',
        ])->assertRedirect('/login');
    }

    public function test_profilo_lists_only_the_users_own_veicoli(): void
    {
        $user = User::factory()->create();
        $altro = User::factory()->create();

        Veicolo::factory()->create(['user_id' => $user->id, 'targa' => 'AB123CD', 'modello' => 'Fiat Panda']);
        Veicolo::factory()->create(['user_id' => $altro->id, 'targa' => 'XY999ZZ', 'modello' => 'Toyota Yaris']);

        $response = $this->actingAs($user)->get('/profilo');

        $response->assertSuccessful()
            ->assertSee('AB123CD')
            ->assertSee('Fiat Panda')
            ->assertDontSee('XY999ZZ');
    }

    public function test_user_can_add_a_veicolo(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/profilo/veicoli', [
            'targa' => 'AB123CD',
            'modello' => 'Fiat Panda',
            'alimentazione' => 'benzina',
        ]);

        $response->assertRedirect(route('profilo.edit'));

        $this->assertDatabaseHas('veicoli', [
            'user_id' => $user->id,
            'targa' => 'AB123CD',
            'modello' => 'Fiat Panda',
            'alimentazione' => 'benzina',
        ]);
    }

    public function test_user_can_have_more_than_one_veicolo(): void
    {
        $user = User::factory()->create();

        Veicolo::factory()->count(3)->create(['user_id' => $user->id]);

        $this->actingAs($user)->post('/profilo/veicoli', [
            'targa' => 'AB123CD',
            'modello' => 'Fiat Panda',
            'alimentazione' => 'benzina',
        ]);

        $this->assertSame(4, $user->veicoli()->count());
    }

    public function test_targa_modello_and_alimentazione_are_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/profilo/veicoli', []);

        $response->assertSessionHasErrors(['targa', 'modello', 'alimentazione']);
        $this->assertSame(0, $user->veicoli()->count());
    }

    public function test_alimentazione_must_be_a_valid_option(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/profilo/veicoli', [
            'targa' => 'AB123CD',
            'modello' => 'Fiat Panda',
            'alimentazione' => 'a-vapore',
        ]);

        $response->assertSessionHasErrors('alimentazione');
        $this->assertSame(0, $user->veicoli()->count());
    }
}
