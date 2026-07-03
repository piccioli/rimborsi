<x-app-layout title="Dati confermati">
    <div class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-700">
        @if ($aggiuntaARimborsoEsistente)
            <p>Dati confermati. L'aggiunta della voce al rimborso esistente sarà completata da una prossima iterazione (US-020).</p>
        @else
            <p>Dati confermati. La creazione del rimborso a partire da questa spesa sarà completata da una prossima iterazione (US-018).</p>
        @endif
    </div>
</x-app-layout>
