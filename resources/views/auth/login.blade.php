<x-guest-layout title="Accedi">
    <h1 class="text-lg font-semibold text-gray-900 mb-4">Accedi</h1>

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

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring">
        </div>

        <div class="flex items-center justify-between">
            <a href="{{ route('password.request') }}" class="text-sm text-gray-600 underline underline-offset-4">
                Password dimenticata?
            </a>
        </div>

        <button type="submit" class="w-full rounded-md bg-gray-900 px-4 py-2 text-white text-sm font-medium hover:bg-black">
            Accedi
        </button>
    </form>
</x-guest-layout>
