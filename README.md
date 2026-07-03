# App Gestione Rimborsi — Montagna Servizi

App web mobile-first per la gestione dei rimborsi spese dei volontari Montagna Servizi/CAI: creazione rimborso da documenti con estrazione AI (Claude API), workflow di approvazione a stati su 4 ruoli (Utente, Responsabile, Tesoriere, Admin), notifiche email automatiche ed export Excel sul modello ufficiale SOSEC.

Stack: Laravel 13 (`^10.0`+) con Filament v3 per il back-office Admin, MySQL/MariaDB, ambiente interamente dockerizzato.

Il PRD completo si trova in `tasks/prd-app-gestione-rimborsi.md`.

## Requisiti

- Docker e Docker Compose
- Nessun requisito PHP/Composer/Node sull'host: tutto gira nei container

## Avvio ambiente locale

1. Copia il file di configurazione:

   ```bash
   cp .env.example .env
   ```

2. Avvia lo stack (app Laravel, MySQL/MariaDB, Mailpit):

   ```bash
   docker compose up -d --build
   ```

   Al primo avvio l'immagine `app` installa le dipendenze Composer, il container attende che il database sia pronto ed esegue automaticamente le migrazioni (`docker/entrypoint.sh`).

3. Servizi disponibili:

   | Servizio        | URL/porta locale                     |
   |-----------------|---------------------------------------|
   | App Laravel     | http://localhost:8000                 |
   | Mailpit (UI)    | http://localhost:8025                 |
   | MySQL/MariaDB   | localhost:3306 (utente/pw in `.env`)  |

4. Comandi Artisan/Composer si eseguono dentro il container `app`:

   ```bash
   docker compose exec app php artisan migrate:fresh --seed
   docker compose exec app composer require <pacchetto>
   ```

5. Per fermare lo stack:

   ```bash
   docker compose down
   ```

   I dati di MySQL persistono nel volume `db_data`; per ripartire da zero: `docker compose down -v`.

## Variabili di configurazione (`.env`)

Tutte le variabili di ambiente (database, mail, tariffa chilometrica, porte esposte) sono esternalizzate in `.env` (vedi `.env.example`), niente è hardcoded nel codice o nell'immagine Docker:

- `DB_*`: connessione MySQL/MariaDB (host `db` all'interno dello stack Docker)
- `MAIL_*`: instradamento email verso Mailpit (`mailpit:1025`) in Locale/DEV/UAT; in PROD va configurato SMTP Gmail (vedi sezione "Instradamento email per ambiente")
- `RIMBORSI_TARIFFA_KM_DEFAULT`: valore di bootstrap della tariffa €/km (default 0,42), aggiornabile da un admin via Filament (US-008)
- `RIMBORSI_UPLOAD_MAX_MB`: dimensione massima dei documenti di spesa caricabili
- `APP_PORT`, `DB_FORWARD_PORT`, `MAILPIT_UI_PORT`, `MAILPIT_SMTP_PORT`: porte esposte sull'host dallo stack Docker locale

## Seeder e anagrafica Gruppi

Il `Gruppo` rappresenta le strutture organizzative del CAI (Sezioni, Sottosezioni, Gruppi Regionali, Organi Tecnici Centrali), con gerarchia (`gruppo_padre_id`: una Sottosezione appartiene a una Sezione, una Sezione a un Gruppo Regionale).

Due seeder distinti, entrambi richiamati da `DatabaseSeeder`:

- **`GruppiCaiSeeder`**: importa l'anagrafica ufficiale (nome, tipo, codice CAI, regione, provincia, gerarchia — nessun dato personale di dirigenti/soci) da `database/data/cai-gruppi.json`. È dato reale, **eseguibile anche in produzione**, e idempotente (`updateOrCreate`, rieseguibile senza duplicare righe). Il JSON è generato una tantum dal file sorgente Excel fornito dal cliente (non incluso nel deploy, `docs/` è escluso via `.dockerignore`), filtrando le righe di test presenti nel file originale.
- **`RimborsiDemoSeeder`**: dati fittizi (utenti/rimborsi di esempio) per test manuali. **Si rifiuta di girare in produzione** (lancia eccezione se `APP_ENV=production`).

Di conseguenza, in produzione va eseguito solo il seeder reale: `php artisan db:seed --class=GruppiCaiSeeder` (il comando `php artisan db:seed` senza `--class` include anche `RimborsiDemoSeeder` e fallisce volutamente fuori da locale/dev/uat/testing).

## Instradamento email per ambiente

`App\Support\MailRouter` (invocato da `AppServiceProvider::boot()`) è l'unico punto del codice che decide dove vengono instradate le email, in base ad `APP_ENV`:

- **Locale, DEV, UAT** (`APP_ENV=local|dev|uat`): il mailer `smtp` viene sempre forzato verso Mailpit (`MAIL_MAILPIT_HOST`/`MAIL_MAILPIT_PORT`, default `mailpit:1025`), azzerando `MAIL_HOST`/`MAIL_USERNAME`/`MAIL_PASSWORD` letti da `.env`. Nessun invio esterno è possibile in questi ambienti anche in caso di errore di configurazione.
- **PROD** (`APP_ENV=production`): `MailRouter` non interviene, quindi si applicano `MAIL_HOST`/`MAIL_PORT`/`MAIL_USERNAME`/`MAIL_PASSWORD` da `.env`, da valorizzare con l'account Gmail SMTP dedicato (es. `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME=<indirizzo Gmail>`, `MAIL_PASSWORD=<app password Gmail>`).

## Ambienti e branch

- `main`: produzione (`rimborsi.montagneservizi.com`)
- `uat`: collaudo (`rimborsi-uat.montagneservizi.com`)
- `dev`: sviluppo condiviso (`rimborsi-dev.montagneservizi.com`)
- Il lavoro su una singola feature/user story avviene su un branch dedicato aperto da `dev` (es. `feature/US-012-logout`) e vi rientra tramite Pull Request
- Regole di merge tra ambienti:
  - `dev` → `uat` → `main`: promozione solo tramite Pull Request, mai commit diretti su `uat` o `main`
  - Nessun merge diretto in `main` che non sia già passato da `uat`
  - Ogni Pull Request deve avere la pipeline CI verde (build, lint, test) prima di poter essere unita

## Continuous Integration

Il workflow `.github/workflows/ci.yml` viene eseguito ad ogni push e ad ogni Pull Request verso `main`, `uat` e `dev`:

1. **Build**: installazione dipendenze Composer/NPM e build degli asset front-end (`npm run build`)
2. **Lint**: `vendor/bin/pint --test` (stile di codice PHP)
3. **Test**: `php artisan test` (PHPUnit, database SQLite in-memory)

## Struttura del repository

- `app/`, `routes/`, `resources/`, `database/`, `config/`: applicazione Laravel
- `docker/`: script di avvio container (`entrypoint.sh`)
- `.github/workflows/`: pipeline CI (build, lint, test)
- `docs/`: materiale di partenza (nota strategica, design handoff, modello Excel ufficiale SOSEC)
- `tasks/`: PRD del progetto
- `scripts/ralph/`: agente autonomo di sviluppo (PRD in formato JSON, log di avanzamento)
