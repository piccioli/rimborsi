<x-app-layout title="Dati estratti">
    <div class="rounded-lg border border-gray-200 bg-white p-4">
        @if (str_starts_with($documento['mime'], 'image/'))
            <img src="{{ route('documenti.anteprima') }}" alt="Anteprima documento" class="w-full rounded-md">
        @else
            <div class="flex items-center gap-3 rounded-md bg-gray-50 p-4 text-sm text-gray-700">
                Documento PDF caricato: {{ $documento['nome_originale'] }}
            </div>
        @endif
    </div>

    @if ($estrattoDaAi)
        <p class="mt-4 inline-block rounded-full bg-gray-900 px-3 py-1 text-xs font-medium text-white">AI</p>
    @else
        <p class="mt-4 text-sm text-gray-600">Nessun dato riconosciuto automaticamente: compila i campi qui sotto.</p>
    @endif

    <div class="mt-4 space-y-4">
        <div>
            <label for="categoria" class="block text-sm font-medium text-gray-700">Categoria</label>
            <select id="categoria" name="categoria" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                <option value="">—</option>
                @foreach ($categorie as $categoria)
                    <option value="{{ $categoria->value }}" @selected($campi['categoria'] === $categoria->value)>{{ $categoria->getLabel() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="data" class="block text-sm font-medium text-gray-700">Data</label>
            <input type="date" id="data" name="data" value="{{ $campi['data'] }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        </div>

        <div>
            <label for="importo" class="block text-sm font-medium text-gray-700">Importo</label>
            <input type="number" step="0.01" id="importo" name="importo" value="{{ $campi['importo'] }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        </div>

        <div>
            <label for="localita_partenza" class="block text-sm font-medium text-gray-700">Località di partenza</label>
            <input type="text" id="localita_partenza" name="localita_partenza" value="{{ $campi['localita_partenza'] }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        </div>

        <div>
            <label for="localita_arrivo" class="block text-sm font-medium text-gray-700">Località di arrivo</label>
            <input type="text" id="localita_arrivo" name="localita_arrivo" value="{{ $campi['localita_arrivo'] }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
        </div>
    </div>
</x-app-layout>
