<x-app-layout title="Nuovo rimborso">
    @if ($aggiuntaARimborsoEsistente)
        <form method="POST" action="{{ route('documenti.aggiungi-spesa') }}" class="space-y-4">
            @csrf

            <div class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-700">
                <p>Dati confermati. Aggiungi questa spesa al rimborso esistente.</p>
            </div>

            <button type="submit"
                class="block w-full rounded-lg bg-emerald-600 px-4 py-3 text-center font-medium text-white shadow-sm hover:bg-emerald-700">
                Aggiungi al rimborso
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('documenti.crea-rimborso') }}" class="space-y-4">
            @csrf

            <div>
                <label for="motivo" class="block text-sm font-medium text-gray-700">Motivo del rimborso</label>
                <input type="text" id="motivo" name="motivo" value="{{ old('motivo', $motivoProposto) }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                @error('motivo')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="block w-full rounded-lg bg-emerald-600 px-4 py-3 text-center font-medium text-white shadow-sm hover:bg-emerald-700">
                Crea rimborso
            </button>
        </form>
    @endif
</x-app-layout>
