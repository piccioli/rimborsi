# Handoff: App Gestione Rimborsi Spese — Montagna Servizi (CAI)

## Overview

App **mobile-first** per la gestione delle richieste di rimborso spese dei volontari CAI, sul modello del modulo cartaceo **"Richiesta Rimborso Spese di Viaggio" (SO/SOSEC)** della Sede Centrale. Copre l'intero ciclo: creazione del rimborso a partire dai documenti di spesa (foto/file) con **estrazione dati via AI**, workflow di approvazione a stati, ed esportazione in Excel sul modello ufficiale.

Tre ruoli:

- **Utente base** — crea rimborsi, allega spese, invia la richiesta.
- **Responsabile di gruppo** — approva / richiede approfondimenti.
- **Tesoriere** — paga, allega la distinta, chiude.



## About the Design Files

I file in questo bundle sono **riferimenti di design realizzati in HTML** — prototipi che mostrano aspetto e comportamento previsti, **non codice di produzione da copiare direttamente**. Il compito è **ricreare questi design nell'ambiente del codebase di destinazione** (React/React Native/Vue/SwiftUI/native…) usando i pattern e le librerie già in uso. Se non esiste ancora un ambiente, scegliere il framework più adatto (per un'app mobile: **React Native / Expo** o **Flutter**) e implementare lì.

Il prototipo è costruito come **Design Component** (`.dc.html`): un singolo file con un template dichiarativo e una classe di logica in stato React-like. Serve solo come riferimento visivo/funzionale.

## Fidelity

**Alta fedeltà (hi-fi).** Colori, tipografia, spaziature, raggi, ombre e micro-interazioni sono definitivi e vanno riprodotti fedelmente. I valori esatti sono nella sezione *Design Tokens*.

---



## Design system

Stile **Montagna Servizi** (cooperativa del Club Alpino Italiano). Voce professionale, calda, rassicurante; lingua **italiana**; **niente emoji**. Icone a tratto singolo (set **Lucide**). Angoli morbidi, ombre verdi tenui, pulsanti a pillola.

### Design Tokens

**Colori (verde "pino" + neutri "stone" caldi + accento "larice"):**

- Brand primario: `--green-600 #1D6B57` (fill pulsanti), hover `--green-700`
- Scala verde usata: `--green-50 #F1F7F5`, `--green-100`, `--green-200`, `--green-300`, `--green-500`, `--green-600`, `--green-700`, `--green-800`, `--green-900 #0F332B`
- Neutri: `--stone-50 … --stone-900` (grigi caldi leggermente verdati); bordi `--border-subtle`, `--border-default`
- Accento larice (evidenze rare / "attesa pagamento"): `--larch-100`, `--larch-700`
- Semantici: success (`--success-100/600`), info (`--info-100/600`), danger (`--danger-100/600`)
- I token sono definiti in `_ds/montagna-servizi-.../tokens/*.css` (colors, typography, spacing, effects). Nel codebase di destinazione, mapparli sul design system esistente.

**Tipografia:** un'unica famiglia sans geometrico-umanista (sostituto open: **Manrope**). Titoli ExtraBold (800), tracking stretto (-0.02em); body 400, line-height 1.5–1.65; eyebrow maiuscolo 12px letter-spacing .1em colore verde.

**Raggi:** pulsanti pillola `999px`; card `16–20px`; input `10–12px`.
**Ombre:** basse, verdi (`rgba(15,51,43,…)`) — `--shadow-xs / sm / md`.
**Motion:** 140–360ms, ease-out; solo fade e piccole translate/scale; nessun bounce.

---



## Modello dati (stati del rimborso)

Un **rimborso** ha: `id`, `ref` (es. `RIM-2026-041`), `title` (= motivo), `date`, `owner`, `group`, `status`, `travel {localita, partenza, rientro}`, `items[]`, `note?` (motivazione approfondimenti).
Ogni **voce di spesa** (`item`): `icon`, `label`, `cat` (categoria), `amount` (numero), `date`, `src` (`ai` | `manuale` | `km`).

**Stati e transizioni:**

1. `in_lavorazione` — creato dall'utente (badge grigio "In lavorazione")
2. `inviata` — utente invia (badge info "Inviata")
3. `approvata` — responsabile approva → attesa pagamento (badge larice "Attesa pagamento")
4. `chiusa` — tesoriere paga (badge success "Chiusa · pagata")

- `approfondimenti` — responsabile respinge con motivazione obbligatoria → torna all'utente (badge danger); l'utente può correggere e reinviare.

Il **totale** del rimborso è sempre la somma degli `amount` delle voci.

---



## Screens / Views



### 1. Login

- Header verde a tutta larghezza (gradiente `green-700→green-900`, raggi in basso 34px), logo bianco, eyebrow "GESTIONE RIMBORSI", titolo, sottotitolo.
- Campi Email e Password (mock, sola visualizzazione), pulsante pillola verde "Entra →", link "Password dimenticata?".
- Azione: "Entra" → Home.



### 2. Home / Lista rimborsi (per ruolo)

- Header: eyebrow con ruolo, saluto ("Ciao Marco"), gruppo, avatar iniziali.
- **Utente**: pulsante primario grande **"Nuovo rimborso — Parti dai documenti di spesa"** → flusso creazione.
- Titolo sezione + contatore (pill verde).
- **Barra filtri per stato** (solo utente), scrollabile orizzontale: `Tutti · In lavorazione · Approfondimenti · Inviati · Attesa pagamento · Chiusi`. Chip attivo = fill verde; inattivo = bianco bordato.
- **Ordinamento**: i rimborsi `in_lavorazione` sempre in cima, poi `approfondimenti`, `inviata`, `approvata`, `chiusa`.
- Card rimborso: titolo, `ref · data`, badge stato, riga inferiore con "N giustificativi" + totale in verde. Tap → Dettaglio.
- **Responsabile**: sezione "Da approvare" (status `inviata`) + "Archivio del gruppo".
- **Tesoriere**: "In attesa di pagamento" (status `approvata`) + "Rimborsi pagati".



### 3. Flusso creazione rimborso (Utente)

1. **Source picker** — banner "Carica prima il documento"; tre opzioni: **Scatta foto**, **Carica da galleria**, **Carica da file**. (Nel prototipo tutte portano alla stessa schermata di cattura simulata.)
2. **Cattura documento** — schermata scura, mock scontrino/biglietto, riquadro di scansione con linea animata; pulsante "Estrai i dati con l'AI"; link "Cambia documento".
3. **Analisi (loading)** — full-screen verde, spinner + icona sparkles, checklist ("Documento classificato…", "Categoria…", "Estrazione…"). Dura ~2,5s poi → Dati estratti.
4. **Dati estratti** — banner "Compilato con l'AI", anteprima documento, badge tipo, campi precompilati editabili (categoria, date, importo con badge "AI"). Pulsante **"Continua"** (flusso nuovo) o "Aggiungi al rimborso" (flusso aggiunta).
5. **Motivo** (solo nuovo rimborso) — banner "Prima spesa acquisita"; **si chiede SOLO il "Motivo del rimborso"** (input, pre-proposto es. "Trasferta Torino → Alagna Valsesia"). Gli altri dati (località, date, tratta) sono **proposti dai documenti e restano modificabili dopo**. Pulsante "Crea rimborso" → crea il rimborso `in_lavorazione` e apre il Dettaglio.



### 4. Dettaglio rimborso

- Header con `ref`; titolo (= motivo); badge stato + `owner · data`.
- Se `approfondimenti`: banner rosso con la motivazione.
- **Card totale** (gradiente verde): "Totale del rimborso", importo grande, "N giustificativi allegati".
- **Card "Dati del viaggio"** (Località, Partenza, Rientro) — valori **proposti dai documenti**; pulsante **Modifica** (solo rimborsi modificabili) → schermata Travel edit.
- **Timeline stati** (4 step con pallini/linee: Creato → Inviato → Approvato → Pagato); step completati in verde.
- **Voci di spesa** — lista tappabile (icona, label, `categoria · data`, importo, chevron) → Dettaglio spesa. Header con pulsante "Aggiungi" (rimborsi modificabili).
- **Azioni per ruolo/stato:**
  - Utente + (`in_lavorazione`|`approfondimenti`): "Aggiungi nuova spesa", "Scarica foglio Excel", "Invia richiesta".
  - Utente + (`inviata`|`approvata`|`chiusa`): solo "Scarica foglio Excel".
  - Responsabile + `inviata`: "Approva e inoltra al Tesoriere", "Richiedi approfondimenti".
  - Tesoriere + `approvata`: box "Carica distinta bancaria", "Notifica pagamento e chiudi", "Esporta rimborso in Excel".



### 5. Aggiungi spesa (Utente, rimborso modificabile)

- **Add choice**: tre opzioni — **Da documento** (→ source picker → cattura → AI), **Manuale** (form), **Chilometrico** (calcolo).
- **Manuale**: categoria, descrizione, data, importo (mock) → "Aggiungi al rimborso".
- **Chilometrico**: **selettore Veicolo in cima** (targa + modello + alimentazione, pulsante "Cambia" cicla i veicoli del profilo), località partenza/arrivo, slider distanza (0–400 km, andata e ritorno), tariffa €/km (configurata a livello app, mock €0,42), card "Rimborso calcolato" = km × tariffa. "Aggiungi al rimborso". La targa scelta finisce nella label della voce.



### 6. Dettaglio spesa

- Anteprima documento/icona, label, importo grande; card con Categoria, Data, **Origine** (badge: Da AI / Manuale / Chilometrico); riga "Giustificativo allegato" (occhio per anteprima). Se modificabile: "Modifica" e "Rimuovi".



### 7. Richiedi approfondimenti (Responsabile)

- Testo esplicativo, **textarea motivazione obbligatoria**, "Invia richiesta all'utente" → stato `approfondimenti`.



### 8. Profilo

- Avatar iniziali, nome, ruolo.
- **Dati anagrafici** (dal modulo SOSEC): Nome e cognome, Indirizzo, Codice fiscale, **Recapito telefonico**, **Istituto bancario**, IBAN.
- **Le mie auto**: elenco veicoli (targa, modello, alimentazione) + "Aggiungi auto". Usate nel chilometrico (scelta al momento della compilazione).
- "Esci" → Login.



### Navigazione

- **Bottom nav** (schermate list/detail/profile): Rimborsi/Approvazioni/Pagamenti · (Utente) Nuovo · Profilo.
- **Selettore ruolo** in alto (solo demo): Utente / Responsabile / Tesoriere.

---



## Interactions & Behavior

- Navigazione a stack per schermo (`screen` in stato); scroll resettato in cima ad ogni cambio schermo.
- Analisi AI: timeout ~2500ms → schermata risultati.
- Toast di conferma (~2,8s) dopo azioni: creazione, aggiunta spesa, invio, approvazione, pagamento, rimozione, salvataggio dati viaggio, "Foglio Excel generato".
- Filtro stato + ordinamento ricalcolati ad ogni render.
- Slider km aggiorna in tempo reale l'importo calcolato.
- "Cambia" veicolo cicla la lista dei veicoli.
- Stati animati: scansione (keyframes), spinner, pulse, fade-in, puntini di caricamento.



## State Management

Variabili chiave: `role`, `screen`, `selectedId` (rimborso corrente), `spesaIdx` (voce corrente), `flowMode` (`new` | `add`), `filter` (stato selezionato in home), `motivoDraft`, `vehicleIdx`, `kmDistance`, `kmRate`, `toast`.
Collezioni: `data[]` (rimborsi), `vehicles[]` (auto profilo), `travelById` (dati viaggio proposti per id).
Handler principali: creazione (`confirmMotivo`), aggiunta voce (`commitAdd` per doc/manuale/km), transizioni stato (`sendRimborso`/`approve`/`confirmReject`/`pay`), `downloadXls`, `cycleVehicle`/`addVehicle`, `saveTravel`, `removeSpesa`.

## Requisiti da collegare al backend reale (oltre al prototipo)

- **OCR/AI**: estrazione strutturata da foto/PDF (tipo documento, categoria, tratta da→a, date, importo, affidabilità). Il prototipo la simula.
- **Export Excel** sul modello **SOSEC** (`2025-2028_SOSEC_Rimborso_Modello.xlsx`): mappare anagrafica, dati viaggio, voci per categoria (Treno / Trasporti urbani / Auto: targa, km, €/km, pedaggio, parcheggio / Aereo: biglietto, assicurazione / Vitto e pernottamento) su due subtotali (Spese di viaggio / Vitto-pernottamento) + rimborso totale; firma richiedente e riquadro "Visto, si autorizza — Il Presidente SO".
- **Tariffa €/km** e riferimenti protocollo (n., SO/SOSEC, Del. CC) configurabili.
- **Autorizzazioni preventive** (Auto/Aereo) del Presidente OTCO/OTC — da prevedere come flag/allegato (non ancora nel prototipo).
- Autenticazione, ruoli/permessi, notifiche email ("Ti rispondiamo entro 48 ore").



## Assets

- Loghi Montagna Servizi in `assets/` (mark + wordmark, varianti bianche). Nel codebase usare il brand system esistente.
- Icone: **Lucide** (già usate: plus, scan-line, camera, image, file-text, sparkles, route, car, train-front, utensils, bed, receipt, map-pin, plane-takeoff/landing, check-check, send, banknote, file-spreadsheet, pencil, trash-2, ecc.).



## Riferimenti / URL

**Prodotto & organizzazione**

- Montagna Servizi SCPA (cooperativa del CAI) — sito ufficiale: **[https://www.montagnaservizi.com](https://www.montagnaservizi.com)** (Home, Servizi, Chi siamo, Contatti). Fonte del brand, del tono di voce e delle immagini alpine.
- Club Alpino Italiano — Sede Centrale: **[https://www.cai.it](https://www.cai.it)** (contesto istituzionale, Sezioni/Gruppi Regionali, Terzo Settore/ETS).
- Contabilità di riferimento citata dall'organizzazione: software **Veryfico** (integrazione contabile lato back-office da valutare).

**Design system Montagna Servizi** (stile vincolante di questo progetto)

- Ancoraggio visivo: verde "pino" `#1D574B` campionato dal logo; scala verde 50→900; neutri "stone" caldi; accento "larice" `#C77E2A`; tipografia sans geometrico-umanista (sostituto open **Manrope** via Google Fonts); icone **Lucide** ([https://lucide.dev](https://lucide.dev)).
- Token di riferimento (colori, tipografia, spaziature, effetti) nella cartella del design system: `_ds/montagna-servizi-design-system-<id>/tokens/` (`colors.css`, `typography.css`, `spacing.css`, `effects.css`, `base.css`) + `styles.css`. Nel codebase di destinazione mappare questi valori sul proprio sistema di token/temi.
- Font: **Manrope** — [https://fonts.google.com/specimen/Manrope](https://fonts.google.com/specimen/Manrope) (verificare/sostituire con la font licenziata reale del wordmark).
- Icone: **Lucide** — [https://lucide.dev](https://lucide.dev) (peso tratto ~1.75–1.85). In React usare `lucide-react`.

**Librerie suggerite per l'implementazione** (se non c'è ancora un ambiente)

- Mobile: **React Native / Expo** ([https://expo.dev](https://expo.dev)) oppure **Flutter** ([https://flutter.dev](https://flutter.dev)).
- Web app: React + `lucide-react` + un layer di token (CSS variables / Tailwind config) che replichi i token qui sopra.

> Nota: i percorsi `_ds/...` e i loghi in `assets/` sono riferimenti interni al prototipo. Nel progetto reale usare il brand system e gli asset ufficiali forniti da Montagna Servizi.



## Files

- `App Rimborsi.dc.html` — prototipo completo (tutte le schermate e la logica di flusso). Riferimento primario.
- `2025-2028_SOSEC_Rimborso_Modello.xlsx` — modello Excel ufficiale target dell'export (incluso se presente).
- `screenshots/` — immagini di riferimento delle schermate.

