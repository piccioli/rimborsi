<x-app-layout title="Analisi AI">
    <div class="rounded-lg border border-gray-200 bg-white p-6 text-center">
        <p class="font-medium text-gray-900">Analisi del documento in corso...</p>
        <p class="mt-2 text-sm text-gray-600">{{ $documento['nome_originale'] }}</p>
    </div>

    <a href="{{ route('documenti.conferma') }}" class="mt-3 block text-center text-sm text-gray-600 hover:underline">
        Torna alla conferma
    </a>
</x-app-layout>
