<x-app-layout title="Aggiungi spesa">
    <p class="text-sm text-gray-600 mb-6">Come vuoi aggiungere la nuova voce di spesa a {{ $rimborso->riferimento }}?</p>

    <div class="space-y-3">
        <a href="{{ route('documenti.create', ['rimborso' => $rimborso->id]) }}"
            class="block w-full rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
            Da documento
        </a>

        <a href="{{ route('voci-spesa.manuale', $rimborso) }}"
            class="block w-full rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
            Manuale
        </a>

        <a href="{{ route('voci-spesa.km', $rimborso) }}"
            class="block w-full rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
            Chilometrico
        </a>
    </div>
</x-app-layout>
