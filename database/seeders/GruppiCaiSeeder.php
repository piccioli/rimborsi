<?php

namespace Database\Seeders;

use App\Enums\TipoGruppo;
use App\Models\Gruppo;
use Illuminate\Database\Seeder;

class GruppiCaiSeeder extends Seeder
{
    /**
     * Importa l'anagrafica ufficiale di Sezioni, Sottosezioni, Gruppi Regionali e Organi
     * Tecnici Centrali del CAI da `database/data/cai-gruppi.json` (dato strutturale: nome,
     * codice CAI, regione, provincia, gerarchia — nessun dato personale di dirigenti/soci).
     *
     * Il JSON è generato una tantum dal file sorgente Excel fornito
     * (`docs/materiale iniziale/2026_MS_Sezioni_SottoSezioni_GR_Gruppi Regionali ETS.xlsx`,
     * escluso dal deploy via .dockerignore) filtrando le righe di test presenti nel file originale
     * (`SEZ. PROVA`, `S.SEZ. PROVA1`, `S.SEZ. PROVA2`).
     *
     * A differenza di RimborsiDemoSeeder questo NON è dato fittizio: rappresenta l'anagrafica
     * reale delle strutture CAI e può/deve girare anche in produzione. È idempotente
     * (updateOrCreate) quindi rieseguibile in sicurezza per applicare aggiornamenti del JSON.
     */
    public function run(): void
    {
        $dati = json_decode(
            file_get_contents(database_path('data/cai-gruppi.json')),
            associative: true
        );

        $gruppiRegionaliPerRegione = $this->seedGruppiRegionali($dati['gruppiRegionali']);
        $sezioniPerCodice = $this->seedSezioni($dati['sezioni'], $gruppiRegionaliPerRegione);
        $this->seedSottosezioni($dati['sottosezioni'], $sezioniPerCodice);
        $this->seedOrganiTecniciCentrali($dati['organiTecniciCentrali']);
    }

    /**
     * @return array<string, Gruppo> mappa regione normalizzata => Gruppo Regionale
     */
    private function seedGruppiRegionali(array $nomiGruppiRegionali): array
    {
        $perRegione = [];

        foreach ($nomiGruppiRegionali as $nome) {
            $gruppo = Gruppo::updateOrCreate(
                ['nome' => $nome, 'tipo' => TipoGruppo::GruppoRegionale->value],
                ['tipo' => TipoGruppo::GruppoRegionale->value]
            );

            $regione = $this->normalizzaRegione(str_replace('CAI GR ', '', $nome));
            $perRegione[$regione] = $gruppo;
        }

        return $perRegione;
    }

    /**
     * @return array<string, Gruppo> mappa codice CAI sezione => Gruppo Sezione
     */
    private function seedSezioni(array $sezioni, array $gruppiRegionaliPerRegione): array
    {
        $perCodice = [];

        foreach ($sezioni as $sezione) {
            $gruppoPadre = $sezione['regione'] !== null
                ? ($gruppiRegionaliPerRegione[$this->normalizzaRegione($sezione['regione'])] ?? null)
                : null;

            $perCodice[$sezione['codice']] = Gruppo::updateOrCreate(
                ['codice_cai' => $sezione['codice']],
                [
                    'nome' => $sezione['nome'],
                    'tipo' => TipoGruppo::Sezione->value,
                    'regione' => $sezione['regione'],
                    'provincia' => $sezione['provincia'],
                    'gruppo_padre_id' => $gruppoPadre?->id,
                ]
            );
        }

        return $perCodice;
    }

    private function seedSottosezioni(array $sottosezioni, array $sezioniPerCodice): void
    {
        foreach ($sottosezioni as $sottosezione) {
            $gruppoPadre = $sottosezione['codiceSezionePadre'] !== null
                ? ($sezioniPerCodice[$sottosezione['codiceSezionePadre']] ?? null)
                : null;

            Gruppo::updateOrCreate(
                ['codice_cai' => $sottosezione['codice']],
                [
                    'nome' => $sottosezione['nome'],
                    'tipo' => TipoGruppo::SottoSezione->value,
                    'regione' => $sottosezione['regione'],
                    'provincia' => $sottosezione['provincia'],
                    'gruppo_padre_id' => $gruppoPadre?->id,
                ]
            );
        }
    }

    private function seedOrganiTecniciCentrali(array $nomiOrgani): void
    {
        foreach ($nomiOrgani as $nome) {
            Gruppo::updateOrCreate(
                ['nome' => $nome, 'tipo' => TipoGruppo::OrganoTecnicoCentrale->value],
                ['tipo' => TipoGruppo::OrganoTecnicoCentrale->value]
            );
        }
    }

    /**
     * Il file sorgente non collega esplicitamente un Gruppo Regionale a una Sezione: le Sezioni
     * hanno un campo testo "regione" (es. "EMILIA-ROMAGNA"), i Gruppi Regionali solo un nome
     * (es. "CAI GR Emilia Romagna"). Normalizzando maiuscole/trattini/apostrofi in spazi, i due
     * valori diventano confrontabili testualmente per trovare il genitore corretto.
     */
    private function normalizzaRegione(string $valore): string
    {
        $valore = mb_strtoupper(trim($valore), 'UTF-8');
        $valore = str_replace(['-', "'"], ' ', $valore);
        $valore = preg_replace('/\s+/', ' ', $valore);

        return trim($valore);
    }
}
