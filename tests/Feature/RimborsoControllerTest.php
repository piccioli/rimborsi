<?php

namespace Tests\Feature;

use App\Models\Rimborso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RimborsoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_a_rimborso_detail(): void
    {
        $rimborso = Rimborso::factory()->for(User::factory())->create();

        $this->get(route('rimborsi.show', $rimborso))->assertRedirect('/login');
    }

    public function test_owner_can_see_the_rimborso_detail(): void
    {
        $user = User::factory()->create();
        $rimborso = Rimborso::factory()->for($user)->create(['motivo' => 'Corso di soccorso alpino']);
        $rimborso->vociSpesa()->create([
            'categoria' => 'viaggio',
            'origine' => 'ai',
            'descrizione' => 'Biglietto treno',
            'data' => '2026-03-10',
            'importo' => 45.5,
        ]);

        $this->actingAs($user)->get(route('rimborsi.show', $rimborso))
            ->assertSuccessful()
            ->assertSee($rimborso->riferimento)
            ->assertSee('Corso di soccorso alpino')
            ->assertSee('Biglietto treno')
            ->assertSee('45,50', false);
    }

    public function test_another_user_cannot_see_the_rimborso_detail(): void
    {
        $owner = User::factory()->create();
        $altroUtente = User::factory()->create();
        $rimborso = Rimborso::factory()->for($owner)->create();

        $this->actingAs($altroUtente)->get(route('rimborsi.show', $rimborso))
            ->assertForbidden();
    }
}
