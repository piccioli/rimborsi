<x-guest-layout title="Password dimenticata">
    <h1 class="text-lg font-semibold text-gray-900 mb-2">Password dimenticata</h1>
    <p class="text-sm text-gray-600 mb-4">
        Inserisci il tuo indirizzo email: se corrisponde a un account esistente, riceverai un link per reimpostare la password.
    </p>

    @if (session('status'))
        <div class="mb-4 text-sm font-medium text-green-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-4 text-sm font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white text-sm font-medium hover:bg-black">
            Invia link di reset
        </button>
    </form>

    <p class="mt-4 text-sm text-gray-600">
        <a href="{{ route('login') }}" class="underline underline-offset-4">Torna al login</a>
    </p>
</x-guest-layout>
