<x-app-layout title="Nuovo rimborso">
    <p class="text-sm text-gray-600 mb-6">Scegli come caricare il primo documento di spesa.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('documenti.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="documento-scatta-foto" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
                Scatta foto
            </label>
            <input id="documento-scatta-foto" type="file" name="documento" accept="image/*" capture="environment" class="sr-only" onchange="this.form.submit()">
        </form>

        <form method="POST" action="{{ route('documenti.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="documento-galleria" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
                Carica da galleria
            </label>
            <input id="documento-galleria" type="file" name="documento" accept="image/*" class="sr-only" onchange="this.form.submit()">
        </form>

        <form method="POST" action="{{ route('documenti.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="documento-file" class="block w-full cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-4 text-center font-medium text-gray-900 shadow-sm hover:bg-gray-50">
                Carica da file
            </label>
            <input id="documento-file" type="file" name="documento" accept="image/*,application/pdf" class="sr-only" onchange="this.form.submit()">
        </form>
    </div>

    <p class="mt-6 text-xs text-gray-500">Formati accettati: JPG, PNG, PDF — dimensione massima {{ $maxMb }}MB.</p>
</x-app-layout>
