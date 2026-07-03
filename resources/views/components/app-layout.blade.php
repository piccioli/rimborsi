@props(['title' => null])
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? "{$title} — " . config('rimborsi.brand.nome') : config('rimborsi.brand.nome') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-50">
        <header class="bg-white border-b border-gray-200">
            <div class="max-w-md mx-auto px-4 py-3 flex items-center justify-between">
                <span class="font-semibold text-gray-900">{{ config('rimborsi.brand.nome') }}</span>
                @auth
                    <a href="{{ route('profilo.edit') }}" class="text-sm text-gray-600 hover:text-gray-900">Profilo</a>
                @endauth
            </div>
        </header>

        <main class="max-w-md mx-auto px-4 py-6">
            @if ($title)
                <h1 class="text-xl font-semibold text-gray-900 mb-4">{{ $title }}</h1>
            @endif

            {{ $slot }}
        </main>
    </body>
</html>
