<x-app-layout title="Profilo">
    @if (session('status'))
        <div class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm text-green-700">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-6 space-y-3 rounded-md bg-white p-4 shadow-sm">
        <div>
            <p class="text-xs font-medium text-gray-500">Nome e cognome</p>
            <p class="text-sm text-gray-900">{{ $user->nome }} {{ $user->cognome }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-500">Indirizzo</p>
            <p class="text-sm text-gray-900">
                {{ $user->indirizzo ?? '—' }}
                @if ($user->cap || $user->citta)
                    , {{ $user->cap }} {{ $user->citta }}
                @endif
            </p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-500">Codice fiscale</p>
            <p class="text-sm text-gray-900">{{ $user->codice_fiscale ?? '—' }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('profilo.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="telefono" class="block text-sm font-medium text-gray-700">Telefono</label>
            <input type="text" name="telefono" id="telefono" value="{{ old('telefono', $user->telefono) }}"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('telefono')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="istituto_bancario" class="block text-sm font-medium text-gray-700">Istituto bancario</label>
            <input type="text" name="istituto_bancario" id="istituto_bancario"
                value="{{ old('istituto_bancario', $user->istituto_bancario) }}"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('istituto_bancario')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="iban" class="block text-sm font-medium text-gray-700">IBAN</label>
            <input type="text" name="iban" id="iban" value="{{ old('iban', $user->iban) }}"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
            @error('iban')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
            class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
            Salva
        </button>
    </form>
</x-app-layout>
