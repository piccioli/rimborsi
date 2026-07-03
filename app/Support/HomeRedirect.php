<?php

namespace App\Support;

use App\Models\User;

/**
 * Unico punto che traduce il ruolo di un utente autenticato nell'URL della
 * sua Home (US-009): Utente -> "I miei rimborsi", Responsabile -> "Da
 * approvare", Tesoriere -> "In attesa di pagamento", Admin -> back-office
 * Filament. Usato sia dal redirect dopo il login sia dal middleware "guest"
 * (bootstrap/app.php) per un utente già autenticato che rivisita /login.
 */
class HomeRedirect
{
    public static function path(User $user): string
    {
        $routeName = $user->role->homeRouteName();

        return $routeName ? route($routeName) : '/admin';
    }
}
