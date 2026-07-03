<x-app-layout title="Dettaglio voce di spesa">
    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        @if ($voceSpesa->giustificativo_path)
            @if (str($voceSpesa->giustificativo_path)->endsWith('.pdf'))
                <a href="{{ route('voci-spesa.giustificativo', [$rimborso, $voceSpesa]) }}" target="_blank"
                    class="flex h-40 w-full items-center justify-center rounded-md bg-gray-100 text-sm font-medium text-gray-700 hover:bg-gray-200">
                    Apri giustificativo (PDF)
                </a>
            @else
                <a href="{{ route('voci-spesa.giustificativo', [$rimborso, $voceSpesa]) }}" target="_blank">
                    <img src="{{ route('voci-spesa.giustificativo', [$rimborso, $voceSpesa]) }}" alt="Giustificativo"
                        class="h-40 w-full rounded-md bg-gray-100 object-contain">
                </a>
            @endif
        @else
            <div class="flex h-40 w-full items-center justify-center rounded-md bg-gray-100 text-sm text-gray-500">
                Nessun giustificativo allegato
            </div>
        @endif

        <h2 class="mt-4 text-lg font-semibold text-gray-900">{{ $voceSpesa->descrizione }}</h2>
        <p class="text-lg font-semibold text-gray-900">€ {{ number_format($voceSpesa->importo, 2, ',', '.') }}</p>

        <div class="mt-2 flex flex-wrap gap-2">
            <span class="inline-block rounded-full bg-gray-900 px-2 py-0.5 text-xs font-medium text-white">
                {{ $voceSpesa->categoria->getLabel() }}
            </span>
            <span class="inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">
                {{ $voceSpesa->origine->getLabel() }}
            </span>
        </div>

        <p class="mt-2 text-sm text-gray-500">{{ $voceSpesa->data->format('d/m/Y') }}</p>
    </div>

    @if ($rimborso->modificabile())
        <div class="mt-4 flex gap-3">
            <a href="{{ route('voci-spesa.modifica', [$rimborso, $voceSpesa]) }}"
                class="flex-1 rounded-md bg-emerald-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-emerald-700">
                Modifica
            </a>
            <a href="{{ route('voci-spesa.rimuovi-placeholder', [$rimborso, $voceSpesa]) }}"
                class="flex-1 rounded-md border border-red-300 px-4 py-2 text-center text-sm font-medium text-red-700 hover:bg-red-50">
                Rimuovi
            </a>
        </div>
    @endif

    <a href="{{ route('rimborsi.show', $rimborso) }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
        &larr; Torna al rimborso
    </a>
</x-app-layout>
