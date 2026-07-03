# Utenti di test

Elenco degli account creati da `database/seeders/RimborsiDemoSeeder.php` (eseguibile solo in ambienti non-prod: locale, `dev`, `uat`).

Per popolare l'ambiente locale con questi dati:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

**Password per tutti gli account**: `password`

## Account principali

| Ruolo | Email | Gruppo |
|---|---|---|
| Admin | `a@ms.it` | — (non legato a un gruppo) |
| Tesoriere | `t@cai.it` | — (non legato a un gruppo) |

- L'Admin viene reindirizzato al back-office Filament (`/admin`).

## Account su gruppi CAI reali

Il seeder attiva un Responsabile, un Tesoriere e due Utenti (u1/u2) su una selezione di gruppi reali importati da `GruppiCaiSeeder` (anagrafica ufficiale Sezioni/Sottosezioni/Gruppi Regionali/Organi Tecnici Centrali del CAI), utile per testare l'app sulla gerarchia vera:

| Gruppo | Tipo | Responsabile | Tesoriere | Utente 1 | Utente 2 |
|---|---|---|---|---|---|
| SEZ. MILANO | Sezione | `r@caimilano.it` | `t@caimilano.it` | `u1@caimilano.it` | `u2@caimilano.it` |
| SEZ. TORINO | Sezione | `r@caitorino.it` | `t@caitorino.it` | `u1@caitorino.it` | `u2@caitorino.it` |
| S.SEZ. CASSA DI RISPARMIO (sottosezione di SEZ. MILANO) | Sottosezione | `r@caicassadirisparmio.it` | `t@caicassadirisparmio.it` | `u1@caicassadirisparmio.it` | `u2@caicassadirisparmio.it` |
| CAI GR Toscana | Gruppo Regionale | `r@caigrtoscana.it` | `t@caigrtoscana.it` | `u1@caigrtoscana.it` | `u2@caigrtoscana.it` |
| SOSEC | Organo Tecnico Centrale | `r@caisosec.it` | `t@caisosec.it` | `u1@caisosec.it` | `u2@caisosec.it` |

- L'Utente 1 (`u1@...`) di ciascun gruppo possiede anche un veicolo registrato e 5 rimborsi, uno per ciascuno stato del workflow (`in_lavorazione`, `inviata`, `approvata`, `chiusa`, `approfondimenti`), per testare il flusso completo di un rimborso.
- L'Utente 2 (`u2@...`) è un secondo account "pulito" nello stesso gruppo, senza rimborsi, utile per testare scenari con più utenti nello stesso gruppo (es. cosa vede il Responsabile con richieste di persone diverse).

> **Nota**: il PRD prevede che il Tesoriere non sia legato a un gruppo specifico (vede tutte le pratiche di tutti i gruppi). I Tesoriere di questa tabella hanno invece un gruppo assegnato solo a scopo di test manuale — la Home Tesoriere attuale non applica ancora alcun filtro per gruppo, quindi non ha effetti funzionali, ma va tenuto presente se in futuro verrà introdotto uno scoping per-gruppo sul ruolo.

## Redirect dopo il login per ruolo

| Ruolo | Home dopo il login |
|---|---|
| Utente | `/rimborsi` ("I miei rimborsi") |
| Responsabile | `/approvazioni` ("Da approvare") |
| Tesoriere | `/pagamenti` ("In attesa di pagamento") |
| Admin | `/admin` (back-office Filament) |
