<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertSuccessful();
    }

    public function test_utente_is_redirected_to_i_miei_rimborsi_after_login(): void
    {
        $user = User::factory()->utente()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('rimborsi.index'));
    }

    public function test_responsabile_is_redirected_to_da_approvare_after_login(): void
    {
        $user = User::factory()->responsabile()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('approvazioni.index'));
    }

    public function test_tesoriere_is_redirected_to_attesa_pagamento_after_login(): void
    {
        $user = User::factory()->tesoriere()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('pagamenti.index'));
    }

    public function test_admin_is_redirected_to_the_filament_back_office_after_login(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
    }

    public function test_login_fails_with_a_generic_message_for_wrong_password(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password-sbagliata',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_fails_with_the_same_generic_message_for_unknown_email(): void
    {
        $genericMessage = 'Le credenziali inserite non sono corrette.';

        $this->from('/login')->post('/login', [
            'email' => 'nessuno@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors(['email' => $genericMessage]);

        $user = User::factory()->create();
        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password-sbagliata',
        ])->assertSessionHasErrors(['email' => $genericMessage]);
    }

    public function test_a_deactivated_user_cannot_login(): void
    {
        $user = User::factory()->create(['active' => false]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_root_url_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_root_url_redirects_authenticated_users_to_their_home(): void
    {
        $user = User::factory()->utente()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('rimborsi.index'));
    }

    public function test_an_authenticated_user_visiting_login_is_redirected_to_their_home(): void
    {
        $user = User::factory()->utente()->create();

        $this->actingAs($user)->get('/login')->assertRedirect(route('rimborsi.index'));
    }

    public function test_guests_are_redirected_to_login_from_protected_home_routes(): void
    {
        $this->get(route('rimborsi.index'))->assertRedirect(route('login'));
    }

    public function test_a_user_cannot_access_another_roles_home(): void
    {
        $user = User::factory()->utente()->create();

        $this->actingAs($user)->get(route('approvazioni.index'))->assertForbidden();
        $this->actingAs($user)->get(route('pagamenti.index'))->assertForbidden();
    }

    public function test_an_authenticated_user_can_logout(): void
    {
        $user = User::factory()->utente()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_a_guest_cannot_logout(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }
}
