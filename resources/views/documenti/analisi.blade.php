<x-app-layout title="Analisi AI">
    <div class="rounded-lg border border-gray-200 bg-white p-6 text-center">
        <p class="font-medium text-gray-900">Analisi del documento in corso...</p>
        <p class="mt-2 text-sm text-gray-600">{{ $documento['nome_originale'] }}</p>

        <ol class="mt-6 space-y-2 text-left text-sm text-gray-700">
            <li class="flex items-center gap-2">
                <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-gray-900"></span>
                Classificazione del documento
            </li>
            <li class="flex items-center gap-2 text-gray-400">
                <span class="inline-block h-2 w-2 rounded-full bg-gray-300"></span>
                Estrazione dei dati
            </li>
        </ol>
    </div>

    <form id="form-esegui-analisi" method="POST" action="{{ route('documenti.analisi.esegui') }}">
        @csrf
    </form>
    <script>
        document.getElementById('form-esegui-analisi').submit();
    </script>

    <a href="{{ route('documenti.conferma') }}" class="mt-3 block text-center text-sm text-gray-600 hover:underline">
        Torna alla conferma
    </a>
</x-app-layout>
