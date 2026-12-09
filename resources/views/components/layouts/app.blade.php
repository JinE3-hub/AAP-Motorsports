<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#071D4A">
    <title>{{ $title ?? 'AAP Motorsports' }}</title>
    <link rel="icon" href="{{ asset('images/aap-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased flex flex-col">
    <header class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200 safe-top">
        <div class="mx-auto max-w-6xl h-14 sm:h-16 px-4 sm:px-6 flex items-center gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 min-w-0">
                <img src="{{ asset('images/aap-logo.png') }}" alt="Automobile Association Philippines" class="h-8 sm:h-10 w-auto shrink-0">
                <span class="hidden sm:block h-7 w-px bg-slate-300"></span>
                <span class="min-w-0 leading-tight">
                    <span class="block text-sm sm:text-base font-extrabold text-navy truncate">AAP Motorsports</span>
                    <span class="hidden sm:block text-[11px] text-slate-500">Event Day License Portal</span>
                </span>
            </a>

            <div class="ml-auto flex items-center gap-2 shrink-0">
                <img src="{{ asset('images/fia-emblem.png') }}" alt="FIA" class="h-8 sm:h-9 w-auto shrink-0">
                <span class="leading-tight">
                    <span class="block text-[10px] sm:text-xs font-extrabold uppercase text-navy">FIA Affiliated</span>
                    <span class="hidden sm:block text-[11px] text-slate-500">National Sporting Authority (ASN)</span>
                </span>
            </div>
        </div>
    </header>

    <main class="flex-1 w-full">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white text-slate-500 safe-bottom">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] sm:text-xs">
            <p class="text-center sm:text-left">© {{ now()->year }} Automobile Association Philippines (AAP) Motorsports. All rights reserved.</p>
            <div class="flex items-center gap-4">
                <a href="https://www.aap.org.ph" target="_blank" rel="noopener" class="hover:text-navy">Terms &amp; Conditions</a>
                <a href="https://www.aap.org.ph" target="_blank" rel="noopener" class="hover:text-navy">Privacy Policy</a>
            </div>
        </div>
    </footer>
</body>
</html>
