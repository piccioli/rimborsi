<x-app-layout title="Aggiungi spesa manuale">
    <form method="POST" action="{{ route('voci-spesa.manuale.store', $rimborso) }}" enctype="multipart/form-data"
        class="space-y-4">
        @csrf

        <div>
            <label for="categoria" class="block text-sm font-medium text-gray-700">Categoria</label>
            <select name="categoria" id="categoria" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                <option value="">Seleziona...</option>
                @foreach ($categorie as $categoria)
                    <option value="{{ $categoria->value }}" @selected(old('categoria') === $categoria->value)>
                        {{ $categoria->getLabel() }}
                    </option>
                @endforeach
            </select>
            @error('categoria')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="descrizione" class="block text-sm font-medium text-gray-700">Descrizione</label>
            <input type="text" name="descrizione" id="descrizione" value="{{ old('descrizione') }}"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('descrizione')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="data" class="block text-sm font-medium text-gray-700">Data</label>
            <input type="date" name="data" id="data" value="{{ old('data') }}" max="{{ $dataMassima }}"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('data')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="importo" class="block text-sm font-medium text-gray-700">Importo (€)</label>
            <input type="number" name="importo" id="importo" value="{{ old('importo') }}" step="0.01" min="0.01"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('importo')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="giustificativo" class="block text-sm font-medium text-gray-700">Giustificativo (opzionale)</label>
            <input type="file" name="giustificativo" id="giustificativo" accept="image/*,application/pdf"
                class="mt-1 block w-full text-sm text-gray-700">
            @error('giustificativo')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
            Aggiungi spesa
        </button>
    </form>

    <a href="{{ route('voci-spesa.scegli-modalita', $rimborso) }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
        &larr; Torna alla scelta della modalità
    </a>
</x-app-layout>
