<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tariffa chilometrica di default
    |--------------------------------------------------------------------------
    |
    | Valore di bootstrap (EUR/km) usato per calcolare i rimborsi chilometrici.
    | Un admin puo' aggiornarlo a runtime da Filament (US-008); il valore
    | effettivo verra' letto dalle impostazioni applicative, non da questa
    | costante, non appena tale funzionalita' sara' implementata.
    |
    */
    'tariffa_km_default' => (float) env('RIMBORSI_TARIFFA_KM_DEFAULT', 0.42),

    /*
    |--------------------------------------------------------------------------
    | Dimensione massima upload documenti (MB)
    |--------------------------------------------------------------------------
    */
    'upload_max_mb' => (int) env('RIMBORSI_UPLOAD_MAX_MB', 10),

];
