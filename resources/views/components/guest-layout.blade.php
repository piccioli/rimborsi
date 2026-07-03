@props(['title' => null])
<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ?? config('rimborsi.brand.nome') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-50 flex flex-col items-center justify-center px-4 py-8">
        <div class="w-full max-w-sm">
            <div class="text-center mb-6">
                <span class="text-lg font-semibold text-gray-900">{{ config('rimborsi.brand.nome') }}</span>
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
