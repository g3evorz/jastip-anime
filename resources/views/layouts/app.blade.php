<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Jastip Merch Anime Jepang')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    @include('partials.navbar')

    <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-8">
        @include('partials.alert')

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-5 text-center text-sm text-slate-500">
        &copy; {{ date('Y') }} Jastip Merch Anime Jepang — Dibangun dengan Laravel &amp; Tailwind CSS.
    </footer>
</body>
</html>
