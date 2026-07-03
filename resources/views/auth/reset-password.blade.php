<x-guest-layout title="Reimposta password">
    <h1 class="text-lg font-semibold text-gray-900 mb-4">Reimposta password</h1>

    @if ($errors->any())
        <div class="mb-4 text-sm font-medium text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autofocus autocomplete="username"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Nuova password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700">Conferma password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white text-sm font-medium hover:bg-black">
            Reimposta password
        </button>
    </form>
</x-guest-layout>
