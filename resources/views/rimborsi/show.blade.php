<x-app-layout title="Dettaglio rimborso">
    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="rounded-lg border border-gray-200 bg-white p-4">
        <p class="text-xs font-medium text-gray-500">{{ $rimborso->riferimento }}</p>
        <h2 class="text-lg font-semibold text-gray-900">{{ $rimborso->motivo }}</h2>
        <span class="mt-2 inline-block rounded-full bg-gray-900 px-2 py-0.5 text-xs font-medium text-white">
            {{ $rimborso->stato->getLabel() }}
        </span>
    </div>

    <div class="mt-4 rounded-lg border border-gray-200 bg-white p-4">
        <p class="text-xs font-medium text-gray-500">Totale</p>
        <p class="text-lg font-semibold text-gray-900">€ {{ number_format($totale, 2, ',', '.') }}</p>
    </div>

    @if ($rimborso->modificabile())
        <a href="{{ route('voci-spesa.scegli-modalita', $rimborso) }}"
            class="mt-4 block w-full rounded-lg bg-emerald-600 px-4 py-3 text-center font-medium text-white shadow-sm hover:bg-emerald-700">
            Aggiungi spesa
        </a>
    @endif

    <div class="mt-4">
        <h3 class="text-sm font-medium text-gray-700">Voci di spesa</h3>

        @if ($rimborso->vociSpesa->isEmpty())
            <p class="mt-2 text-sm text-gray-500">Nessuna voce di spesa.</p>
        @else
            <ul class="mt-2 divide-y divide-gray-200 rounded-md bg-white shadow-sm">
                @foreach ($rimborso->vociSpesa as $voce)
                    <li class="px-4 py-3">
                        <p class="text-sm font-medium text-gray-900">{{ $voce->descrizione }}</p>
                        <p class="text-xs text-gray-500">
                            {{ $voce->categoria->getLabel() }} — {{ $voce->origine->getLabel() }} — € {{ number_format($voce->importo, 2, ',', '.') }}
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-app-layout>
