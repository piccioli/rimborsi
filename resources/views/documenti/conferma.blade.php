<x-app-layout title="Conferma documento">
    <div class="rounded-lg border border-gray-200 bg-white p-4">
        @if (str_starts_with($documento['mime'], 'image/'))
            <img src="{{ route('documenti.anteprima') }}" alt="Anteprima documento" class="w-full rounded-md">
        @else
            <div class="flex items-center gap-3 rounded-md bg-gray-50 p-4 text-sm text-gray-700">
                Documento PDF caricato: {{ $documento['nome_originale'] }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-sm text-gray-600">Documento caricato: {{ $documento['nome_originale'] }}</p>

    <form method="POST" action="{{ route('documenti.analisi.avvia') }}" class="mt-6">
        @csrf
        <button type="submit" class="block w-full rounded-lg bg-gray-900 px-4 py-3 text-center font-medium text-white shadow-sm hover:bg-gray-800">
            Estrai i dati con l'AI
        </button>
    </form>

    <a href="{{ route('documenti.create') }}" class="mt-3 block text-center text-sm text-gray-600 hover:underline">
        Cambia documento
    </a>
</x-app-layout>
