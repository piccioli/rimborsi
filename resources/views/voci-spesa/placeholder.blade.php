<x-app-layout :title="$titolo">
    <div class="rounded-lg border border-gray-200 bg-white p-4 text-sm text-gray-700">
        <p>{{ $messaggio }}</p>
    </div>

    <a href="{{ route('voci-spesa.scegli-modalita', $rimborso) }}" class="mt-4 inline-block text-sm text-emerald-700 hover:underline">
        &larr; Torna alla scelta della modalità
    </a>
</x-app-layout>
