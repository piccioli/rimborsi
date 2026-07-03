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
</x-app-layout>
