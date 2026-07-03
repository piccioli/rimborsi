<x-app-layout title="Aggiungi spesa chilometrica">
    @if ($veicoli->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-700">
            <p>Non hai ancora registrato nessun veicolo. Aggiungine uno dal tuo profilo per calcolare un rimborso chilometrico.</p>
        </div>

        <a href="{{ route('profilo.edit') }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
            Vai al profilo
        </a>
    @else
        <form method="POST" action="{{ route('voci-spesa.km.store', $rimborso) }}" class="space-y-4">
            @csrf

            <div>
                <label class="block text-sm font-medium text-gray-700">Veicolo</label>
                <div class="mt-1 flex items-center justify-between rounded-md border border-gray-300 px-3 py-2">
                    <span id="veicolo-label" class="text-sm text-gray-900">
                        {{ $veicoli->first()->targa }} — {{ $veicoli->first()->modello }}
                    </span>
                    @if ($veicoli->count() > 1)
                        <button type="button" onclick="cambiaVeicolo()" class="text-sm font-medium text-emerald-700 hover:underline">
                            Cambia
                        </button>
                    @endif
                </div>
                <input type="hidden" name="veicolo_id" id="veicolo_id" value="{{ old('veicolo_id', $veicoli->first()->id) }}">
                @error('veicolo_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="localita_partenza" class="block text-sm font-medium text-gray-700">Località di partenza</label>
                <input type="text" name="localita_partenza" id="localita_partenza" value="{{ old('localita_partenza') }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                @error('localita_partenza')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="localita_arrivo" class="block text-sm font-medium text-gray-700">Località di arrivo</label>
                <input type="text" name="localita_arrivo" id="localita_arrivo" value="{{ old('localita_arrivo') }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                @error('localita_arrivo')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="km" class="block text-sm font-medium text-gray-700">
                    Distanza percorsa (andata e ritorno): <span id="km-valore">{{ old('km', 0) }}</span> km
                </label>
                <input type="range" name="km" id="km" min="0" max="400" step="1" value="{{ old('km', 0) }}"
                    oninput="aggiornaImporto()" class="mt-1 block w-full">
                @error('km')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <p class="block text-sm font-medium text-gray-700">Tariffa €/km</p>
                <p class="mt-1 text-sm text-gray-900">€ {{ number_format($tariffaKm, 2, ',', '.') }}</p>
            </div>

            <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                <p class="text-xs font-medium text-gray-500">Importo</p>
                <p class="text-lg font-semibold text-gray-900">€ <span id="importo-valore">0,00</span></p>
            </div>

            <button type="submit"
                class="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">
                Aggiungi spesa
            </button>
        </form>

        <script>
            const veicoli = @json($veicoli->map(fn ($veicolo) => ['id' => $veicolo->id, 'label' => "{$veicolo->targa} — {$veicolo->modello}"])->values());
            let veicoloIndice = Math.max(0, veicoli.findIndex((veicolo) => veicolo.id === Number(document.getElementById('veicolo_id').value)));

            function cambiaVeicolo() {
                veicoloIndice = (veicoloIndice + 1) % veicoli.length;
                document.getElementById('veicolo_id').value = veicoli[veicoloIndice].id;
                document.getElementById('veicolo-label').textContent = veicoli[veicoloIndice].label;
            }

            const tariffaKm = Number('{{ $tariffaKm }}');

            function aggiornaImporto() {
                const km = Number(document.getElementById('km').value);
                document.getElementById('km-valore').textContent = km;
                document.getElementById('importo-valore').textContent = (km * tariffaKm).toFixed(2).replace('.', ',');
            }

            aggiornaImporto();
        </script>
    @endif

    <a href="{{ route('voci-spesa.scegli-modalita', $rimborso) }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
        &larr; Torna alla scelta della modalità
    </a>
</x-app-layout>
