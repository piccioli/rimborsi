# PRD: App Gestione Rimborsi Spese — Montagna Servizi

## 0. Decisioni chiave (confermate dal cliente il 2026-07-03)

Il documento è stato prodotto a partire da tutta la documentazione disponibile in `docs/` (nota strategica tecnica, nota di ragionamento prodotto, handoff di design con prototipo hi-fi, modello Excel ufficiale SOSEC). Le domande di chiarimento emerse durante l'analisi sono state risolte dal cliente e sono riflesse in tutto il documento:

1. **Architettura frontend**: le 3 viste di ruolo (Utente, Responsabile, Tesoriere) sono un frontend custom fedele al prototipo hi-fi; Filament è riservato al back-office del quarto ruolo, Admin.
2. **Motore AI/OCR**: Claude API (Anthropic), con supporto vision, per classificazione ed estrazione strutturata dei documenti.
3. **Provisioning utenti**: account creati solo da un amministratore da Filament; nessuna self-registration nell'MVP.
4. **Perimetro MVP**: autorizzazioni preventive OTCO/OTC e integrazione contabile Veryfico restano fuori dall'MVP (vedi Non-Goals).
5. **Editabilità profilo**: l'utente modifica autonomamente telefono/istituto bancario/IBAN; nome, cognome e codice fiscale restano modificabili solo da admin.
6. **Storage allegati**: disco locale del server nell'MVP; migrazione a storage S3-compatibile valutata in una fase successiva.
7. **Riferimenti di protocollo SOSEC** (numero, SO, SOSEC, delibera CC): non sono un parametro di configurazione globale, ma vengono assegnati per singola pratica dal Responsabile al momento dell'approvazione.
8. **Timeline**: nessuna data di go-live vincolante nei documenti raccolti; il PRD include una roadmap sequenziata per dipendenze (Sezione 9) anziché per date fisse.

Cronologia completa delle domande e risposte in **Sezione 10**.

## 1. Introduzione / Overview

Montagna Servizi SCPA (cooperativa del Club Alpino Italiano) gestisce oggi le richieste di rimborso spese dei volontari tramite un modulo cartaceo Excel ("Richiesta Rimborso Spese di Viaggio", modello SO/SOSEC della Sede Centrale CAI), compilato e approvato manualmente. Il processo è lento, soggetto a errori di trascrizione e privo di tracciabilità dello stato di avanzamento.

L'app **Gestione Rimborsi** digitalizza l'intero ciclo di vita di una richiesta di rimborso: creazione a partire dai documenti di spesa (foto/file) con **estrazione dati assistita da AI (Claude API)**, workflow di approvazione a stati con tre ruoli operativi (Utente, Responsabile di gruppo, Tesoriere) più un ruolo Admin di back-office, notifiche email automatiche e **esportazione in Excel sul modello ufficiale SOSEC**, pronta per la firma e l'archiviazione contabile.

È un'applicazione **web mobile-first** (non un'app nativa da store), pensata perché l'utente base possa creare un rimborso in pochi minuti direttamente dal telefono, partendo da una foto dello scontrino.

## 2. Goals

- Sostituire la compilazione manuale del modulo SOSEC con un flusso guidato che parte dai documenti di spesa.
- Ridurre il tempo e gli errori di trascrizione grazie all'estrazione automatica di categoria, importo, date e tratta dai documenti caricati.
- Dare tracciabilità completa dello stato di ogni pratica (in lavorazione → inviata → approvata/attesa pagamento → chiusa, con eventuale rientro in approfondimenti) a tutti gli attori coinvolti.
- Automatizzare le comunicazioni via email tra utente, responsabile di gruppo e tesoriere ad ogni cambio di stato.
- Produrre in un click un export Excel conforme al modello ufficiale SOSEC, pronto per firma e archiviazione.
- Calcolare automaticamente il rimborso chilometrico per l'uso di auto propria, con tariffa configurabile a livello di applicazione.

## 3. User Stories

### Epic A — Infrastruttura e piattaforma

#### US-001: Ambiente Docker per lo stack applicativo
**Descrizione:** Come sviluppatore, ho bisogno di un ambiente dockerizzato per installare in modo identico l'app su ogni macchina/ambiente.

**Acceptance Criteria:**
- [ ] `docker compose up` avvia container per app Laravel, MySQL/MariaDB e Mailpit (ambienti non-prod)
- [ ] L'immagine include PHP con le estensioni richieste da Laravel 10+ e Filament v3
- [ ] Le variabili di configurazione (DB, mail, tariffa km, ecc.) sono esternalizzate via `.env`
- [ ] Documentazione minima (README) per avviare l'ambiente locale

#### US-002: Repository Git e branch per ambienti
**Descrizione:** Come team di sviluppo, vogliamo una struttura di branch che rispecchi gli ambienti Locale → DEV → UAT → PROD.

**Acceptance Criteria:**
- [ ] Repository Git inizializzato con branch `main`, `uat`, `dev`
- [ ] Regole di merge documentate (dev → uat → main) anche solo come nota nel README
- [ ] Pipeline CI (anche minimale) che builda e fa lint/test ad ogni push

#### US-003: Seeder con dati fittizi per l'ambiente locale
**Descrizione:** Come sviluppatore, voglio popolare rapidamente un ambiente locale con dati realistici per test manuali ed end-to-end.

**Acceptance Criteria:**
- [ ] Seeder Laravel crea: gruppi, utenti nei 4 ruoli, veicoli, alcuni rimborsi in ognuno dei 5 stati con relative voci di spesa
- [ ] `php artisan migrate:fresh --seed` produce un ambiente pronto all'uso senza passi manuali aggiuntivi
- [ ] Il seeder è eseguibile solo in ambienti non-prod (guardia esplicita)

#### US-004: Sistema di template email con header/footer Montagna Servizi
**Descrizione:** Come organizzazione, vogliamo che ogni email inviata dall'app sia riconoscibile e coerente nel brand.

**Acceptance Criteria:**
- [ ] Esiste un layout Blade/Mailable condiviso con header e footer Montagna Servizi SCPA (logo, contatti)
- [ ] Tutte le email transazionali (vedi FR-23–27) usano questo layout
- [ ] Verifica visiva in Mailpit di almeno un'email per ciascun evento di notifica

#### US-005: Instradamento email per ambiente
**Descrizione:** Come team di sviluppo, vogliamo evitare l'invio accidentale di email reali durante lo sviluppo e i test.

**Acceptance Criteria:**
- [ ] Locale, DEV, UAT: tutte le email sono intercettate da Mailpit, nessun invio esterno possibile
- [ ] PROD: invio via SMTP con account Gmail dedicato
- [ ] La configurazione del driver mail dipende da `APP_ENV`/variabili `.env`, non da codice condizionale sparso

### Epic B — Autenticazione, ruoli e profilo

#### US-006: Login con reindirizzamento basato sul ruolo
**Descrizione:** Come utente registrato, voglio accedere con email e password e vedere l'interfaccia relativa al mio ruolo.

**Acceptance Criteria:**
- [ ] Form di login con email e password, validazione credenziali lato server
- [ ] Messaggio di errore chiaro su credenziali errate, nessuna enumerazione utenti
- [ ] Dopo login: Utente base → Home "I miei rimborsi"; Responsabile → Home "Da approvare"; Tesoriere → Home "In attesa di pagamento"; Admin → back-office Filament
- [ ] Link "Password dimenticata" avvia il flusso standard di reset password Laravel (email con link, template comune di FR-27)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-007: Gestione utenti, ruoli e gruppi da back-office (Filament)
**Descrizione:** Come amministratore, voglio creare e gestire utenti, assegnare ruolo e gruppo, senza passare da un flusso di self-registration.

**Acceptance Criteria:**
- [ ] Risorsa Filament per creare/modificare/disattivare un utente con: nome, cognome, email, password iniziale, indirizzo, CAP, città, codice fiscale, telefono, istituto bancario, IBAN, ruolo (Utente/Responsabile/Tesoriere/Admin), gruppo di appartenenza
- [ ] Un Responsabile è associato a un solo gruppo; il Tesoriere non è legato a un gruppo specifico (vede tutti i gruppi); l'Admin non è legato a un gruppo
- [ ] Risorsa Filament per creare/rinominare gruppi
- [ ] Solo un admin può creare/modificare utenti e gruppi

#### US-008: Pagina Profilo (dati anagrafici)
**Descrizione:** Come utente autenticato, voglio vedere e in parte gestire i miei dati anagrafici usati per il rimborso (allineati al modulo SOSEC).

**Acceptance Criteria:**
- [ ] La pagina Profilo mostra: nome e cognome, indirizzo, codice fiscale, recapito telefonico, istituto bancario, IBAN
- [ ] L'utente può modificare autonomamente solo telefono, istituto bancario e IBAN
- [ ] Nome, cognome e codice fiscale sono in sola lettura per l'utente e modificabili solo da un admin da Filament
- [ ] Le modifiche ai campi editabili sono validate (es. formato IBAN) prima del salvataggio
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-009: Gestione "Le mie auto" nel profilo
**Descrizione:** Come utente, voglio registrare i miei veicoli per poterli scegliere rapidamente quando calcolo un rimborso chilometrico.

**Acceptance Criteria:**
- [ ] Elenco veicoli dell'utente (targa, modello, alimentazione) nella pagina Profilo
- [ ] Pulsante "Aggiungi auto" con form (targa, modello, alimentazione)
- [ ] Un utente può avere più veicoli; nessun limite massimo nell'MVP
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-010: Logout
**Descrizione:** Come utente autenticato, voglio poter uscire dall'app in modo sicuro.

**Acceptance Criteria:**
- [ ] Pulsante "Esci" nel Profilo invalida la sessione e riporta al Login
- [ ] Verify in browser using dev-browser skill

### Epic C — Creazione rimborso: acquisizione documento e AI

#### US-011: Source picker per il primo documento
**Descrizione:** Come utente, voglio scegliere come caricare il primo documento di spesa per avviare un nuovo rimborso.

**Acceptance Criteria:**
- [ ] Tre opzioni: "Scatta foto" (accesso a camera del dispositivo via browser), "Carica da galleria", "Carica da file" (PDF o immagine)
- [ ] Tutte e tre le opzioni portano alla stessa schermata di conferma del documento caricato
- [ ] Tipi di file accettati: JPG, PNG, PDF; dimensione massima configurabile (default 10MB)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-012: Conferma documento acquisito
**Descrizione:** Come utente, voglio vedere un'anteprima del documento caricato prima di avviare l'estrazione AI.

**Acceptance Criteria:**
- [ ] Anteprima dell'immagine/PDF caricato
- [ ] Pulsante "Estrai i dati con l'AI" avvia l'elaborazione
- [ ] Link "Cambia documento" torna al source picker senza perdere lo stato del rimborso in corso
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-013: Classificazione e estrazione dati via Claude API
**Descrizione:** Come utente, voglio che il sistema riconosca automaticamente il tipo di documento e ne estragga i dati principali, così da non doverli ritrascrivere a mano.

**Acceptance Criteria:**
- [ ] Il documento caricato è inviato all'API Claude (Anthropic, modello con supporto vision) per classificazione ed estrazione strutturata (vedi FR-21)
- [ ] Il sistema riconosce almeno le categorie: Viaggio (treno, aereo, taxi/trasporti urbani, pedaggio autostradale/Telepass), Vitto (ristorante), Alloggio (albergo), Attrezzatura
- [ ] Il sistema estrae, quando presenti nel documento: importo, data, tratta/partenza-arrivo, tipo documento
- [ ] Schermata di attesa con feedback di avanzamento (classificazione → estrazione) mentre l'elaborazione è in corso
- [ ] Se l'estrazione fallisce o ha bassa affidabilità, l'utente arriva comunque alla schermata dati con i campi vuoti/editabili, senza blocco del flusso (vedi FR-22)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-014: Revisione e conferma dei dati estratti
**Descrizione:** Come utente, voglio controllare e correggere i dati proposti dall'AI prima di aggiungerli al rimborso.

**Acceptance Criteria:**
- [ ] Schermata "Dati estratti" mostra: anteprima documento, categoria, date, importo, tutti modificabili
- [ ] I campi compilati dall'AI sono visivamente distinti (badge "AI") dai campi vuoti/manuali
- [ ] Pulsante "Continua" (se è la prima spesa di un nuovo rimborso) o "Aggiungi al rimborso" (se si sta aggiungendo una spesa a un rimborso esistente)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-015: Creazione rimborso dalla prima spesa
**Descrizione:** Come utente, dopo aver acquisito la prima spesa di un nuovo rimborso, voglio indicare solo il motivo del viaggio: gli altri dati (località, date, tratta) sono proposti dai documenti.

**Acceptance Criteria:**
- [ ] Campo obbligatorio "Motivo del rimborso", con valore proposto in base al documento (es. "Trasferta Torino → Alagna Valsesia"), modificabile
- [ ] Alla conferma, il sistema crea il rimborso con: riferimento univoco progressivo `RIM-AAAA-NNN`, stato `in_lavorazione`, proprietario = utente corrente, gruppo = gruppo dell'utente, dati di viaggio proposti dal documento
- [ ] L'utente atterra sul Dettaglio del rimborso appena creato
- [ ] Toast di conferma "Rimborso creato"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic D — Aggiunta voci di spesa

#### US-016: Scelta modalità di aggiunta spesa
**Descrizione:** Come utente con un rimborso modificabile, voglio scegliere come aggiungere una nuova voce di spesa.

**Acceptance Criteria:**
- [ ] Tre opzioni: "Da documento" (riusa il flusso AI), "Manuale", "Chilometrico"
- [ ] Disponibile solo su rimborsi in stato `in_lavorazione` o `approfondimenti` di proprietà dell'utente
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-017: Aggiunta spesa da documento
**Descrizione:** Come utente, voglio aggiungere una spesa a un rimborso esistente ripetendo il flusso di acquisizione documento + AI.

**Acceptance Criteria:**
- [ ] Riusa le schermate di US-011 → US-014
- [ ] Al termine, la voce è aggiunta alla lista voci del rimborso corrente e l'utente torna al Dettaglio
- [ ] Toast "Spesa aggiunta al rimborso"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-018: Aggiunta spesa manuale
**Descrizione:** Come utente, voglio poter inserire a mano una voce di spesa quando non ho un documento da fotografare o l'AI non ha estratto correttamente i dati.

**Acceptance Criteria:**
- [ ] Form con: categoria (selezione tra le categorie di FR-9), descrizione, data, importo (obbligatori)
- [ ] Possibilità di allegare un giustificativo, ma non obbligatoria in questo step ("puoi allegarlo anche dopo")
- [ ] Validazione: importo > 0, data non futura oltre la data del viaggio corrente
- [ ] Alla conferma, la voce è aggiunta con origine `manuale`
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-019: Aggiunta spesa chilometrica
**Descrizione:** Come utente che usa l'auto propria, voglio calcolare automaticamente il rimborso in base ai km percorsi.

**Acceptance Criteria:**
- [ ] Selettore veicolo in cima, precompilato con il primo veicolo del profilo utente, pulsante "Cambia" che scorre i veicoli disponibili (da US-009)
- [ ] Campi testuali per località di partenza e di arrivo
- [ ] Slider distanza percorsa (andata e ritorno), range 0–400 km
- [ ] Tariffa €/km mostrata in sola lettura, presa dal parametro di configurazione app (FR-29), non modificabile dall'utente
- [ ] Importo calcolato = distanza × tariffa, aggiornato in tempo reale allo spostamento dello slider
- [ ] Alla conferma, la voce è aggiunta con origine `km`, categoria Viaggio, e la targa del veicolo scelto compare nell'etichetta della voce
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-020: Dettaglio voce di spesa
**Descrizione:** Come utente, voglio vedere il dettaglio di una singola voce di spesa: categoria, data, origine, giustificativo allegato.

**Acceptance Criteria:**
- [ ] Vista con anteprima documento/icona, etichetta, importo, categoria, data, origine (badge: Da AI / Manuale / Chilometrico)
- [ ] Se presente, giustificativo visualizzabile in anteprima (icona occhio)
- [ ] Se il rimborso è modificabile: pulsanti "Modifica" e "Rimuovi"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-021: Rimozione voce di spesa
**Descrizione:** Come utente, voglio poter rimuovere una voce di spesa aggiunta per errore.

**Acceptance Criteria:**
- [ ] Azione "Rimuovi" disponibile solo su rimborsi modificabili e voci del proprio rimborso
- [ ] Un rimborso deve avere sempre almeno 1 voce: se è l'ultima, la rimozione è bloccata con messaggio esplicativo
- [ ] Toast "Voce di spesa rimossa"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic E — Dettaglio rimborso e dati di viaggio

#### US-022: Vista dettaglio rimborso
**Descrizione:** Come utente di uno qualsiasi dei ruoli operativi, voglio vedere tutti i dettagli di un rimborso: totale, dati di viaggio, stato, voci di spesa.

**Acceptance Criteria:**
- [ ] Header con riferimento, titolo (= motivo), badge di stato, proprietario e data
- [ ] Se stato `approfondimenti`: banner con la motivazione del responsabile
- [ ] Card totale = somma degli importi di tutte le voci, aggiornata ad ogni modifica
- [ ] Card "Dati del viaggio" (località, partenza, rientro)
- [ ] Timeline visiva a 4 step (Creato → Inviato → Approvato → Pagato) con evidenza dello step corrente
- [ ] Elenco voci di spesa, tappabile verso il dettaglio di ciascuna voce
- [ ] Azioni visibili coerenti con ruolo e stato (vedi FR-15–18)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-023: Modifica dati di viaggio
**Descrizione:** Come utente, voglio correggere località/date del viaggio se i documenti non le hanno rilevate correttamente.

**Acceptance Criteria:**
- [ ] Form con Motivo (sola lettura), Località, Partenza, Rientro (modificabili)
- [ ] Disponibile solo su rimborsi in stato `in_lavorazione` o `approfondimenti` di proprietà dell'utente
- [ ] Salvataggio aggiorna il dettaglio e mostra toast "Dati del viaggio aggiornati"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic F — Liste e home per ruolo

#### US-024: Home Utente base
**Descrizione:** Come utente, voglio vedere i miei rimborsi, filtrarli per stato e avviarne rapidamente uno nuovo.

**Acceptance Criteria:**
- [ ] Pulsante primario "Nuovo rimborso — Parti dai documenti di spesa" in evidenza
- [ ] Barra filtri orizzontale per stato: Tutti · In lavorazione · Approfondimenti · Inviati · Attesa pagamento · Chiusi
- [ ] Ordinamento di default: `in_lavorazione` in cima, poi `approfondimenti`, `inviata`, `approvata`, `chiusa`
- [ ] Ogni card mostra titolo, riferimento, data, badge stato, numero giustificativi, totale
- [ ] Tap sulla card apre il Dettaglio
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-025: Home Responsabile di gruppo
**Descrizione:** Come responsabile, voglio vedere subito le richieste da approvare del mio gruppo e avere accesso all'archivio storico.

**Acceptance Criteria:**
- [ ] Sezione "Da approvare": rimborsi in stato `inviata` del proprio gruppo
- [ ] Sezione "Archivio del gruppo": tutti i rimborsi del gruppo, in qualsiasi stato
- [ ] Un responsabile vede solo i rimborsi del proprio gruppo, mai di altri gruppi
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-026: Home Tesoriere
**Descrizione:** Come tesoriere, voglio vedere le pratiche pronte per il pagamento e quelle già saldate, su tutti i gruppi.

**Acceptance Criteria:**
- [ ] Sezione "In attesa di pagamento": rimborsi in stato `approvata`, di tutti i gruppi
- [ ] Sezione "Rimborsi pagati": rimborsi in stato `chiusa`, di tutti i gruppi
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic G — Workflow di stato

#### US-027: Invio rimborso all'approvazione
**Descrizione:** Come utente, quando ho finito di inserire le spese, voglio inviare il rimborso al mio responsabile.

**Acceptance Criteria:**
- [ ] Pulsante "Invia richiesta" disponibile solo in stato `in_lavorazione`/`approfondimenti`, con almeno 1 voce di spesa
- [ ] Alla conferma: stato passa a `inviata`, il rimborso diventa non modificabile dall'utente
- [ ] Email automatica all'utente (conferma invio) e al responsabile del proprio gruppo (nuova richiesta da approvare) — vedi FR-23
- [ ] Toast "Rimborso inviato al responsabile"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-028: Approvazione rimborso
**Descrizione:** Come responsabile, voglio approvare una richiesta corretta, assegnare i riferimenti di protocollo SOSEC e farla passare al tesoriere per il pagamento.

**Acceptance Criteria:**
- [ ] Azione "Approva e inoltra al Tesoriere" disponibile solo su rimborsi `inviata` del proprio gruppo
- [ ] Prima di confermare, il responsabile deve compilare i riferimenti di protocollo del modello SOSEC (numero pratica, SO, SOSEC, delibera CC): sono campi obbligatori per completare l'approvazione (vedi FR-19)
- [ ] Alla conferma: stato passa ad `approvata` e i riferimenti di protocollo sono salvati sul rimborso, diventando immutabili (vedi FR-20)
- [ ] Email automatica all'utente (approvato, in attesa di pagamento) e al tesoriere (nuova pratica da liquidare) — vedi FR-24
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-029: Richiesta di approfondimenti
**Descrizione:** Come responsabile, se trovo inesattezze in una richiesta, voglio rimandarla all'utente con una motivazione obbligatoria.

**Acceptance Criteria:**
- [ ] Azione "Richiedi approfondimenti" disponibile solo su rimborsi `inviata` del proprio gruppo
- [ ] Textarea di motivazione obbligatoria (non si può inviare vuota)
- [ ] Alla conferma: stato passa ad `approfondimenti`, il rimborso torna modificabile dall'utente proprietario
- [ ] Email automatica all'utente con la motivazione indicata
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-030: Correzione e reinvio dopo approfondimenti
**Descrizione:** Come utente con un rimborso in stato "approfondimenti", voglio correggere quanto richiesto e reinviarlo.

**Acceptance Criteria:**
- [ ] Il rimborso in stato `approfondimenti` espone le stesse azioni di modifica di `in_lavorazione` (aggiungi/rimuovi spesa, modifica dati viaggio)
- [ ] Il banner con la motivazione del responsabile resta visibile finché il rimborso non viene reinviato
- [ ] "Invia richiesta" riporta lo stato a `inviata` seguendo FR-23 (stesse notifiche di US-027)
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

#### US-031: Pagamento e chiusura pratica
**Descrizione:** Come tesoriere, dopo aver eseguito il bonifico, voglio registrare il pagamento, allegare la distinta bancaria e chiudere la pratica.

**Acceptance Criteria:**
- [ ] Azione disponibile solo su rimborsi `approvata`
- [ ] Possibilità di caricare la distinta bancaria (PDF o immagine) come prova del bonifico, salvata su disco locale (FR vedi Technical Considerations)
- [ ] Pulsante "Notifica pagamento e chiudi": stato passa a `chiusa`
- [ ] Email automatica all'utente (pagamento confermato) e al responsabile che aveva approvato (notifica di chiusura) — vedi FR-26
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic H — Export Excel

#### US-032: Generazione file Excel sul modello SOSEC
**Descrizione:** Come utente/responsabile/tesoriere, voglio scaricare un file Excel conforme al modello ufficiale "Richiesta Rimborso Spese di Viaggio" (SO/SOSEC) per firma e archiviazione.

**Acceptance Criteria:**
- [ ] Il file generato riusa il template `2025-2028_SOSEC_Rimborso_Modello.xlsx` (stessa formattazione, celle e intestazioni)
- [ ] Sezione RICHIEDENTE compilata con i dati anagrafici del proprietario del rimborso (cognome, nome, codice fiscale, indirizzo, CAP, città, telefono, email, istituto bancario, IBAN)
- [ ] Sezione VIAGGIO compilata con località, motivo, data/ora di partenza e rientro
- [ ] Riferimenti di protocollo (numero, SO, SOSEC, delibera CC) compilati se il rimborso è già stato approvato (FR-19); lasciati vuoti se il rimborso non è ancora arrivato allo stato `approvata`
- [ ] Sezione SPESE DI VIAGGIO compilata per categoria: Treno (biglietto da/a, supplementi), Trasporti urbani, Auto (targa, km, tariffa €/km, pedaggio, parcheggio), Aereo (biglietto, assicurazione)
- [ ] Sezione SPESE DI VITTO E PERNOTTAMENTO compilata con pranzi/cene e pernottamento (date dal/al)
- [ ] Subtotali "TOTALE SPESE DI VIAGGIO" e "TOTALE SPESE DI VITTO E PERNOTTAMENTO" calcolati automaticamente, più "RIMBORSO" totale
- [ ] Le voci create come `manuale` senza sotto-categoria specifica finiscono nella riga più coerente della sezione, secondo la mappatura categoria→riga descritta in Technical Considerations; le categorie non previste dal modello (es. Attrezzatura) vanno in una riga note/aggiuntiva senza rompere il template

#### US-033: Download del foglio Excel
**Descrizione:** Come utente/responsabile/tesoriere, voglio scaricare l'Excel di un rimborso in qualsiasi momento del suo ciclo di vita.

**Acceptance Criteria:**
- [ ] Pulsante "Scarica foglio Excel" presente nel Dettaglio in ogni stato, per i ruoli e gli stati previsti da FR-15–18 e FR-32
- [ ] Il download avvia il file generato da US-032 con nome file che include il riferimento del rimborso (es. `RIM-2026-041.xlsx`)
- [ ] Toast "Foglio Excel generato"
- [ ] Typecheck/lint passa
- [ ] Verify in browser using dev-browser skill

### Epic I — Configurazione amministrativa (Filament / Admin)

#### US-034: Configurazione tariffa chilometrica
**Descrizione:** Come amministratore, voglio poter aggiornare la tariffa €/km senza intervento di uno sviluppatore.

**Acceptance Criteria:**
- [ ] Pagina impostazioni Filament con il parametro tariffa €/km (default 0,42)
- [ ] Le modifiche si applicano immediatamente ai nuovi calcoli chilometrici (i rimborsi già chiusi non vengono ricalcolati)
- [ ] Solo un admin può accedere a questa pagina

## 4. Functional Requirements

**Ruoli e permessi**
1. Il sistema prevede 4 ruoli: Utente base, Responsabile di gruppo, Tesoriere, Admin (back-office, gestito interamente su Filament).
2. Ogni Utente base e ogni Responsabile appartiene a un solo gruppo. Il Tesoriere non è legato a un gruppo: vede tutte le pratiche approvate di tutti i gruppi.
3. Un Utente base vede e gestisce solo i propri rimborsi.
4. Un Responsabile vede i rimborsi del proprio gruppo (in approvazione + archivio); non vede né agisce sui rimborsi di altri gruppi.
5. Un Tesoriere vede i rimborsi in stato `approvata` e `chiusa` di tutti i gruppi.

**Modello dati del rimborso**
6. Un rimborso ha: riferimento univoco `RIM-AAAA-NNN` (progressivo per anno), motivo (titolo), data di creazione, proprietario, gruppo, stato, dati di viaggio (località, partenza, rientro), note di approfondimento (quando applicabile), riferimenti di protocollo SOSEC (numero, SO, SOSEC, delibera CC — valorizzati solo al momento dell'approvazione, vedi FR-19), elenco voci di spesa.
7. Ogni voce di spesa ha: categoria, etichetta/descrizione, importo, data, origine (`ai` | `manuale` | `km`), giustificativo allegato (opzionale per le voci manuali, atteso per le voci da documento).
8. Il totale del rimborso è sempre la somma calcolata degli importi delle sue voci; non è un campo editabile manualmente.
9. Le categorie di spesa supportate nell'MVP sono: Viaggio (con sotto-tipi Treno, Trasporti urbani, Auto/km, Pedaggio, Parcheggio, Aereo), Vitto, Alloggio, Attrezzatura.

**Stati e transizioni**
10. Gli stati possibili di un rimborso sono: `in_lavorazione`, `inviata`, `approvata` (attesa pagamento), `chiusa`, `approfondimenti`.
11. Transizioni consentite: `in_lavorazione` → `inviata` (azione utente); `inviata` → `approvata` (azione responsabile); `inviata` → `approfondimenti` (azione responsabile, motivazione obbligatoria); `approfondimenti` → `inviata` (azione utente, dopo correzione); `approvata` → `chiusa` (azione tesoriere). Nessuna transizione salta uno stato.
12. Un rimborso è modificabile (aggiunta/rimozione voci, modifica dati viaggio) solo negli stati `in_lavorazione` e `approfondimenti`, e solo dal proprietario.
13. Un rimborso deve avere sempre almeno 1 voce di spesa: non è possibile inviarlo vuoto, né rimuovere l'ultima voce rimasta.
14. L'invio (`in_lavorazione`/`approfondimenti` → `inviata`) richiede una conferma esplicita con riepilogo dei dati essenziali prima dell'invio definitivo.

**Azioni disponibili per ruolo/stato (Dettaglio rimborso)**
15. Utente + (`in_lavorazione`|`approfondimenti`): Aggiungi spesa, Modifica dati viaggio, Scarica Excel, Invia richiesta.
16. Utente + (`inviata`|`approvata`|`chiusa`): solo Scarica Excel (sola lettura).
17. Responsabile + `inviata` (proprio gruppo): Approva e inoltra al Tesoriere (con compilazione protocollo, FR-19), Richiedi approfondimenti.
18. Tesoriere + `approvata`: Carica distinta bancaria, Notifica pagamento e chiudi, Esporta Excel.

**Protocollo SOSEC**
19. Al momento dell'approvazione (`inviata` → `approvata`), il Responsabile deve valorizzare i riferimenti di protocollo del modello SOSEC (numero pratica, SO, SOSEC, delibera CC) prima di poter confermare l'azione: sono campi obbligatori, non un parametro di configurazione globale.
20. I riferimenti di protocollo sono immutabili dopo l'approvazione e vengono riportati nell'export Excel (vedi FR-31).

**Automazione AI**
21. Ad ogni caricamento di un documento, il sistema invia il file all'API Claude (Anthropic, modello con supporto vision) per classificazione ed estrazione strutturata, e ne riceve: tipo documento, categoria di spesa, importo, date, tratta (quando applicabile), un indicatore di affidabilità.
22. Se l'estrazione fallisce, va in timeout o restituisce un'affidabilità insufficiente, l'utente arriva comunque alla schermata di revisione con i campi vuoti, editabili manualmente: il flusso non si blocca mai per un errore dell'AI.

**Notifiche email**
23. Invio rimborso (→ `inviata`): email all'utente (conferma) + email al responsabile del gruppo (nuova richiesta da approvare).
24. Approvazione (→ `approvata`): email all'utente (approvato, in attesa di pagamento) + email al tesoriere (nuova pratica da liquidare).
25. Richiesta approfondimenti (→ `approfondimenti`): email all'utente, con la motivazione inserita dal responsabile.
26. Chiusura/pagamento (→ `chiusa`): email all'utente (pagamento confermato) + email al responsabile che aveva approvato (notifica di chiusura).
27. Ogni email usa un template comune con header e footer Montagna Servizi SCPA.

**Rimborso chilometrico**
28. Il calcolo del rimborso chilometrico è: distanza (km, andata e ritorno) × tariffa €/km configurata a livello applicativo.
29. La tariffa €/km è un parametro di configurazione modificabile solo da un amministratore da Filament; il valore di default all'avvio è 0,42 €/km.
30. La voce chilometrica generata riporta nell'etichetta la targa del veicolo selezionato dall'utente al momento della compilazione.

**Export Excel**
31. L'export deve produrre un file Excel basato sul template ufficiale SOSEC (`2025-2028_SOSEC_Rimborso_Modello.xlsx`), compilando: dati anagrafici del richiedente, dati di viaggio, riferimenti di protocollo (FR-19, se già assegnati), voci di spesa per categoria (Treno / Trasporti urbani / Auto: targa, km, tariffa, pedaggio, parcheggio / Aereo: biglietto, assicurazione / Vitto e pernottamento), i due subtotali (Spese di viaggio / Vitto e pernottamento) e il totale rimborso.
32. L'export è disponibile in tutti gli stati del rimborso, per tutti i ruoli che hanno visibilità su quel rimborso; per i rimborsi non ancora approvati, i campi di protocollo restano vuoti nel file esportato.

## 5. Non-Goals (fuori perimetro MVP)

- **App nativa mobile (iOS/Android)**: l'MVP è un'applicazione web mobile-first, non un'app da store. Un packaging nativo (es. wrapper Capacitor) è eventualmente valutabile in una fase successiva.
- **Autorizzazioni preventive del Presidente OTCO/OTC** per l'uso di auto propria o aereo: la documentazione le segnala come requisito futuro, non ancora nel prototipo. Restano fuori dall'MVP.
- **Integrazione contabile con Veryfico**: citata come possibile integrazione di back-office da valutare, non richiesta per l'MVP.
- **Self-registration**: nell'MVP gli account sono creati da un amministratore; nessun flusso di registrazione autonoma pubblica.
- **Notifiche push o in-app**: la comunicazione automatica nell'MVP avviene solo via email.
- **Pagamento in-app**: il bonifico avviene fuori dall'app (home banking dell'organizzazione); l'app registra solo l'avvenuto pagamento e la distinta come prova.
- **Storage su cloud/object storage (S3 o simili)**: l'MVP usa esclusivamente disco locale del server; la migrazione a uno storage S3-compatibile è rimandata a una fase successiva.
- **Multi-lingua**: interfaccia solo in italiano.
- **Multi-organizzazione**: l'app serve la sola Montagna Servizi/CAI, non è multi-tenant.
- **Reportistica/analytics avanzata**: oltre alle liste filtrate per stato, non sono previste dashboard statistiche nell'MVP.

## 6. Design Considerations

- Riferimento primario: prototipo hi-fi in `docs/materiale iniziale/design_handoff_app_rimborsi/App Rimborsi.dc.html` e relativo `README.md` — **non è codice da copiare**, ma va riprodotto fedelmente (colori, tipografia, spaziature, raggi, ombre, micro-interazioni sono definitivi).
- Stile "Montagna Servizi": verde pino (`--green-600 #1D6B57` primario), neutri "stone" caldi, accento larice (`--larch` per lo stato "attesa pagamento"), stati semantici (success/info/danger) per i badge di stato.
- Tipografia: famiglia sans geometrico-umanista, sostituto open **Manrope**; titoli ExtraBold con tracking stretto, eyebrow maiuscolo verde.
- Icone: set **Lucide**, tratto singolo (~1.75–1.85px).
- Componenti: pulsanti a pillola, card con raggi 16–20px, input con raggi 10–12px, ombre verdi tenui, motion 140–360ms ease-out (solo fade/translate/scale, mai bounce).
- Layout mobile-first: bottom navigation (Rimborsi/Approvazioni/Pagamenti a seconda del ruolo, Nuovo per l'Utente, Profilo), navigazione a stack per schermata.
- Screenshot di riferimento disponibili in `docs/materiale iniziale/design_handoff_app_rimborsi/` (cartella `screenshots/` nel bundle originale) per ciascuna schermata chiave e ruolo.
- Toast di conferma (~2,8s) dopo ogni azione rilevante: creazione, aggiunta spesa, invio, approvazione, pagamento, rimozione, salvataggio dati viaggio, generazione Excel.
- Il ruolo Admin non è coperto dal prototipo hi-fi: la sua interfaccia è il tema/branding di default di Filament, non richiede fedeltà al design system consumer.

## 7. Technical Considerations

- **Stack**: Laravel 10+ con Filament v3 per il back-office (ruolo Admin); persistenza su MySQL/MariaDB; intero ambiente dockerizzato.
- **Frontend applicativo** (le 3 viste operative: Utente, Responsabile, Tesoriere): frontend custom (Blade + Livewire/Alpine) sopra Laravel, con un layer di token CSS che replica i design token del bundle di design (`_ds/montagna-servizi-design-system-.../tokens/*.css`). Filament resta riservato al back-office Admin.
- **Ambienti**: Locale (seeder + possibilità di caricare dati reali per verifiche), DEV (`rimborsi-dev.montagneservizi.com`), UAT (`rimborsi-uat.montagneservizi.com`), PROD (`rimborsi.montagneservizi.com`), tutti versionati su repository Git.
- **Email**: Mailpit per Locale/DEV/UAT; SMTP via account Gmail dedicato in PROD; template unico con header/footer Montagna Servizi SCPA.
- **AI/OCR**: Claude API (Anthropic) con supporto vision per classificazione documentale ed estrazione strutturata dei campi (importo, date, tratta, tipo documento, affidabilità). Da definire in fase tecnica il modello specifico e la strategia di output strutturato (es. tool use/JSON schema) per rendere l'estrazione affidabile e facilmente validabile lato server.
- **Generazione Excel**: va preservata la formattazione del template ufficiale `2025-2028_SOSEC_Rimborso_Modello.xlsx` — è quindi necessaria una libreria in grado di scrivere su un template esistente cella per cella (es. PhpSpreadsheet), non una generazione da zero.
- **Mapping categoria → riga export Excel**: Viaggio/Treno → sezione TRENO; Viaggio/Trasporti urbani → sezione TRASPORTI URBANI; Viaggio/Auto (km) → sezione AUTO (targa, km, tariffa, pedaggio, parcheggio); Viaggio/Aereo → sezione AEREO; Vitto → SPESE DI VITTO E PERNOTTAMENTO (pranzi/cene); Alloggio → SPESE DI VITTO E PERNOTTAMENTO (pernottamento); categorie senza mappatura diretta (es. Attrezzatura) vanno in una riga aggiuntiva della sezione più pertinente, da rifinire in fase di implementazione dell'export.
- **Storage allegati**: giustificativi (foto/PDF) e distinta bancaria sono conservati su disco locale del server nell'MVP (driver `local` del filesystem Laravel). Da usare fin da subito l'astrazione `Storage::disk()` per permettere una futura migrazione a storage S3-compatibile senza refactoring applicativo.
- **Sicurezza**: tutte le rotte richiedono autenticazione; autorizzazioni per ruolo/gruppo implementate come Policy Laravel coerenti con FR-1..5; validazione tipo/dimensione file in upload.

## 8. Success Metrics

- Tempo medio dalla creazione all'invio di un rimborso (target: sotto i 10 minuti per un rimborso con 3-5 voci).
- Percentuale di voci di spesa create da documento che non richiedono correzioni manuali dopo l'estrazione AI (proxy di affidabilità dell'integrazione Claude API).
- Tempo medio di attraversamento dell'intero ciclo (invio → chiusura pagamento).
- Percentuale di rimborsi che rientrano in "approfondimenti" sul totale inviato (target: minimizzare nel tempo, segnale di qualità dei dati inseriti).
- Adozione: percentuale di rimborsi gestiti tramite app rispetto al totale, nei primi 3 mesi dal rilascio in produzione.

## 9. Roadmap di sviluppo (sequenziamento per dipendenze)

Nessun documento raccolto indica una data di go-live vincolante: la sequenza è quindi organizzata per **dipendenze tecniche e di dominio**, non per calendario. Ogni fase presuppone che quella precedente sia sostanzialmente completa.

**Fase 1 — Fondamenta**
`US-001, US-002, US-003, US-004, US-005, US-007, US-034`
Ambiente Docker, repository/pipeline, seeder, sistema di email e back-office Filament (utenti/gruppi/tariffa km). Tutto il resto dipende da un ambiente funzionante e da utenti/ruoli/gruppi già gestibili: senza questo non esiste alcun account con cui testare le fasi successive.

**Fase 2 — Identità e profilo**
`US-006, US-008, US-009, US-010`
Login, profilo anagrafico, veicoli, logout. Dipende dalla Fase 1 (gli utenti sono creati da admin). È un prerequisito della Fase 3: il flusso di creazione rimborso presuppone un utente autenticato con anagrafica e veicoli già censiti.

**Fase 3 — Integrazione Claude API e creazione rimborso**
`US-011, US-012, US-013, US-014, US-015`
Fase a maggior rischio tecnico (evidenziato anche nella nota di ragionamento originale come "rischio critico"). Prima di costruire le schermate è consigliato uno spike dedicato sull'integrazione Claude API: prompt di classificazione/estrazione, formato di output strutturato, gestione dei casi di bassa affidabilità. Dipende dalla Fase 2 (anagrafica utente) e dallo schema dati del rimborso definito in Fase 1.

**Fase 4 — Voci di spesa**
`US-016, US-017, US-018, US-019, US-020, US-021`
Riusa il flusso documento+AI della Fase 3 e i veicoli della Fase 2 per il chilometrico. Non può essere completata in modo significativo prima che la Fase 3 sia stabile, perché la modalità "Da documento" è condivisa.

**Fase 5 — Dettaglio e liste**
`US-022, US-023, US-024, US-025, US-026`
Richiede rimborsi e voci reali da mostrare (Fasi 3-4) per essere sviluppata e testata in modo significativo.

**Fase 6 — Workflow di stato e notifiche**
`US-027, US-028, US-029, US-030, US-031`
Dipende dalla Fase 5 (le azioni si innescano dal Dettaglio) e dal sistema di template email della Fase 1. Include l'inserimento dei riferimenti di protocollo SOSEC in fase di approvazione (US-028).

**Fase 7 — Export Excel**
`US-032, US-033`
È l'output finale che aggrega anagrafica (Fase 2), dati di viaggio e voci (Fasi 3-5) e protocollo (Fase 6). Il mapping statico verso il template xlsx (struttura celle, subtotali) può partire già in parallelo alle Fasi 5-6 come spike tecnico indipendente, ma il flusso end-to-end completo — incluso il protocollo — richiede la Fase 6 conclusa.

## 10. Cronologia decisioni

Le seguenti domande, emerse durante l'analisi della documentazione e la stesura del PRD, sono state risolte dal cliente il 2026-07-03:

1. **Architettura frontend** → Frontend custom fedele al prototipo hi-fi per i 3 ruoli operativi; Filament riservato al back-office del quarto ruolo, Admin.
2. **Motore AI/OCR** → Claude API (Anthropic).
3. **Provisioning utenti** → Solo admin, nessuna self-registration nell'MVP.
4. **Perimetro MVP** → Autorizzazioni preventive OTCO/OTC e integrazione Veryfico restano fuori dall'MVP.
5. **Editabilità profilo** → L'utente modifica autonomamente telefono/istituto bancario/IBAN; nome, cognome e codice fiscale restano modificabili solo da admin.
6. **Storage allegati** → Disco locale del server nell'MVP; migrazione a storage S3-compatibile valutata in una fase successiva.
7. **Riferimenti di protocollo SOSEC** → Assegnati per singola pratica dal Responsabile al momento dell'approvazione, non un parametro di configurazione globale.
8. **Timeline** → Nessuna data di go-live vincolante nei documenti raccolti; sequenziamento per dipendenze in Sezione 9.
