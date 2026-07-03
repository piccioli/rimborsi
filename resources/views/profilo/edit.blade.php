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

    <div class="mt-8">
        <h2 class="text-sm font-medium text-gray-700">Le mie auto</h2>

        @if ($veicoli->isEmpty())
            <p class="mt-2 text-sm text-gray-500">Nessuna auto registrata.</p>
        @else
            <ul class="mt-2 divide-y divide-gray-200 rounded-md bg-white shadow-sm">
                @foreach ($veicoli as $veicolo)
                    <li class="flex items-center justify-between px-4 py-3">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $veicolo->targa }} — {{ $veicolo->modello }}</p>
                            <p class="text-xs text-gray-500">{{ $veicolo->alimentazione->getLabel() }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <details class="mt-4" @if ($errors->has('targa') || $errors->has('modello') || $errors->has('alimentazione')) open @endif>
            <summary
                class="inline-block cursor-pointer rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                Aggiungi auto
            </summary>

            <form method="POST" action="{{ route('veicoli.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="targa" class="block text-sm font-medium text-gray-700">Targa</label>
                    <input type="text" name="targa" id="targa" value="{{ old('targa') }}"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('targa')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="modello" class="block text-sm font-medium text-gray-700">Modello</label>
                    <input type="text" name="modello" id="modello" value="{{ old('modello') }}"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    @error('modello')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alimentazione" class="block text-sm font-medium text-gray-700">Alimentazione</label>
                    <select name="alimentazione" id="alimentazione"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        <option value="">Seleziona...</option>
                        @foreach (\App\Enums\Alimentazione::cases() as $alimentazione)
                            <option value="{{ $alimentazione->value }}" @selected(old('alimentazione') === $alimentazione->value)>
                                {{ $alimentazione->getLabel() }}
                            </option>
                        @endforeach
                    </select>
                    @error('alimentazione')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                    class="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                    Salva auto
                </button>
            </form>
        </details>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf

        <button type="submit"
            class="w-full rounded-md border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
            Esci
        </button>
    </form>
</x-app-layout>
