@props(['title', 'script'])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }}</title>

        {{-- .env → config/services.php → here → api.js. Anyone who opens the page can read this token. --}}
        <script>window.API_TOKEN = @js(config('services.api.token'));</script>

        @fonts
        @vite(['resources/css/app.css', $script])
    </head>
    <body class="min-h-screen bg-stone-50 font-sans text-stone-900 antialiased">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto max-w-5xl px-4 py-4">
                <a href="{{ route('profiles.index') }}" class="font-semibold">Car booking</a>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-8">
            {{-- showMessage() in api.js fills this in. --}}
            <p id="message" role="status" class="mb-6 rounded-md border px-4 py-3 text-sm" hidden></p>

            {{ $slot }}
        </main>
    </body>
</html>
