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
| Responsabile | `r@cai.it` | Gruppo Como |
| Utente | `u@caicomo.it` | Gruppo Como |
| Utente | `u@cailecco.it` | Gruppo Lecco |
| Utente | `u@caipisa.it` | Gruppo Pisa |

- L'Admin viene reindirizzato al back-office Filament (`/admin`).
- I gruppi "Gruppo Como/Lecco/Pisa" sono gruppi fittizi (non fanno parte dell'anagrafica reale CAI) usati per il flusso completo di rimborso: ogni gruppo ha un utente con un veicolo registrato e 5 rimborsi, uno per ciascuno stato del workflow (`in_lavorazione`, `inviata`, `approvata`, `chiusa`, `approfondimenti`).

## Account su gruppi CAI reali

Oltre ai gruppi fittizi sopra, il seeder attiva un Responsabile e un Tesoriere su una selezione di gruppi reali importati da `GruppiCaiSeeder` (anagrafica ufficiale Sezioni/Sottosezioni/Gruppi Regionali/Organi Tecnici Centrali del CAI), utile per testare l'app sulla gerarchia vera:

| Gruppo | Tipo | Responsabile | Tesoriere |
|---|---|---|---|
| SEZ. MILANO | Sezione | `r@caimilano.it` | `t@caimilano.it` |
| SEZ. TORINO | Sezione | `r@caitorino.it` | `t@caitorino.it` |
| S.SEZ. CASSA DI RISPARMIO (sottosezione di SEZ. MILANO) | Sottosezione | `r@caicassadirisparmio.it` | `t@caicassadirisparmio.it` |
| CAI GR Toscana | Gruppo Regionale | `r@caigrtoscana.it` | `t@caigrtoscana.it` |
| SOSEC | Organo Tecnico Centrale | `r@caisosec.it` | `t@caisosec.it` |

> **Nota**: il PRD prevede che il Tesoriere non sia legato a un gruppo specifico (vede tutte le pratiche di tutti i gruppi). I Tesoriere di questa tabella hanno invece un gruppo assegnato solo a scopo di test manuale — la Home Tesoriere attuale non applica ancora alcun filtro per gruppo, quindi non ha effetti funzionali, ma va tenuto presente se in futuro verrà introdotto uno scoping per-gruppo sul ruolo.

## Redirect dopo il login per ruolo

| Ruolo | Home dopo il login |
|---|---|
| Utente | `/rimborsi` ("I miei rimborsi") |
| Responsabile | `/approvazioni` ("Da approvare") |
| Tesoriere | `/pagamenti` ("In attesa di pagamento") |
| Admin | `/admin` (back-office Filament) |
