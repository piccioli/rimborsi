<x-app-layout title="Rimuovi voce di spesa">
    <div class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-700">
        <p>La rimozione delle voci di spesa sarà disponibile a breve.</p>
    </div>

    <a href="{{ route('voci-spesa.show', [$rimborso, $voceSpesa]) }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
        &larr; Torna al dettaglio della voce
    </a>
</x-app-layout>
