@php
    $icon = fn (string $paths) => '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    $qrIcon = '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3M21 14v.01M14 21h7v-4"/>';
    $linkIcon = '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>';
    $checkIcon = '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>';

    $features = [
        ['One-Day License', 'Valid for the event\'s race day only.', '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 15l2 2 4-4"/>'],
        ['Issued Online', 'Your license is emailed to you once your application is complete.', '<path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>'],
        ['Checked at the Gate', 'Marshals scan your license QR at the gate before you race.', $checkIcon],
    ];

    $checklist = array_filter([
        'Valid government ID or driver\'s license (clear photo)',
        'Active PH mobile number for SMS verification',
        'Email address where we\'ll send your license',
        'Your discipline and race round',
        $paying ? 'GCash, Maya or card for the license fee' : null,
    ]);

    $steps = array_values(array_filter([
        ['Open Your Event', 'Scan the event QR or open the link from your organizer.', $qrIcon, false],
        ['Fill In & Verify', 'Enter your details, upload your ID photo, and confirm your mobile with an SMS code.', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>', false],
        $paying ? ['Pay the Fee', 'Pay securely by GCash, Maya or card.', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>', false] : null,
        ['Get Your Day License', 'We email your license link. Show its gate QR to the marshal on race day.', $checkIcon, true],
    ]));
@endphp

<x-layouts.app>
    {{-- Hero --}}
    <section class="hero-race text-white" style="{{ $heroStyle }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 sm:py-14">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-yellow/60 bg-brand-yellow/10 px-3 py-1 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-brand-yellow">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3Z"/></svg>
                Official FIA-Affiliated ASN
            </span>
            <h1 class="mt-4 text-3xl sm:text-4xl font-extrabold tracking-tight">AAP Motorsports Event Day License</h1>
            <p class="mt-2 max-w-2xl text-sm sm:text-base text-indigo-100/85">
                Your one-day racing license for AAP-sanctioned events across the Philippines. Apply online in minutes.
            </p>

            <div class="mt-7 grid gap-3 sm:grid-cols-3">
                @foreach ($features as [$title, $text, $paths])
                    <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-yellow/15 text-brand-yellow">{!! $icon($paths) !!}</span>
                        <div>
                            <h2 class="text-sm font-bold">{{ $title }}</h2>
                            <p class="mt-0.5 text-xs text-indigo-100/75">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="h-1 bg-brand-yellow"></div>
    </section>

    <div class="mx-auto max-w-6xl space-y-5 px-4 sm:px-6 py-8 sm:py-10">
        <div class="grid gap-5 lg:grid-cols-[1.4fr_1fr]">
            {{-- Ready to Race? --}}
            <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                <div style="--hero-image: url('{{ asset('images/motorsports-hero.jpg') }}')" class="hero-race flex h-36 sm:h-40 flex-col justify-between p-4 sm:p-5 text-white">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-md bg-brand-yellow px-2 py-1 text-[10px] font-extrabold uppercase tracking-wider text-navy">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 22V4M4 4h13l-2 4 2 4H4"/></svg>
                        Competitor Guide
                    </span>
                    <h2 class="text-2xl font-extrabold">Ready to Race?</h2>
                </div>

                <div class="p-4 sm:p-5">
                    <p class="text-sm text-slate-600">
                        Applications open per event. Scan the event QR code from your organizer, or open the event link they sent you, to start your Day License application.
                    </p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ([['Scan the Event QR', 'Find it on the event poster or at the registration desk.', $qrIcon], ['Open the Event Link', 'Use the link from your organizer\'s message or race briefing.', $linkIcon]] as [$title, $text, $paths])
                            <div class="flex items-start gap-3 rounded-xl bg-indigo-50/70 p-4 ring-1 ring-indigo-100">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-navy text-brand-yellow">{!! $icon($paths) !!}</span>
                                <div>
                                    <h3 class="text-sm font-bold text-navy">{{ $title }}</h3>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $text }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p class="mt-4 text-xs text-slate-500">
                        No event link yet? Contact your race organizer. Each event has its own application link.
                    </p>
                </div>
            </section>

            {{-- Before You Apply --}}
            <section class="rounded-2xl bg-white p-4 sm:p-5 shadow-sm ring-1 ring-slate-200">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-navy ring-1 ring-indigo-100">
                        {!! $icon('<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m8 9 1.5 1.5L12 8M8 15l1.5 1.5L12 14M14 9h2M14 15h2"/>') !!}
                    </span>
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Checklist</div>
                        <h2 class="text-lg font-extrabold text-navy">Before You Apply</h2>
                    </div>
                </div>
                <p class="mt-2 text-xs text-slate-500">Have these ready before you open your event link:</p>

                <ul class="mt-4 space-y-2.5">
                    @foreach ($checklist as $item)
                        <li class="flex items-center gap-3 rounded-xl bg-indigo-50/60 px-4 py-3 text-sm text-slate-700 ring-1 ring-indigo-100">
                            <svg class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $checkIcon !!}</svg>
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        {{-- Steps --}}
        <section class="rounded-2xl bg-white p-4 sm:p-5 shadow-sm ring-1 ring-slate-200">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ count($steps) }} Simple Steps</div>
                    <h2 class="text-lg font-extrabold text-navy">From Application to the Starting Grid</h2>
                </div>
                @if ($disciplines->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($disciplines as $discipline)
                            <span class="rounded-md bg-indigo-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-navy ring-1 ring-indigo-100">{{ $discipline }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <ol @class(['mt-4 grid gap-3 sm:grid-cols-2', 'lg:grid-cols-4' => count($steps) === 4, 'lg:grid-cols-3' => count($steps) === 3])>
                @foreach ($steps as $number => [$title, $text, $paths, $last])
                    <li class="flex items-start gap-3 rounded-xl bg-indigo-50/60 p-4 ring-1 ring-indigo-100">
                        <span @class(['flex h-10 w-10 shrink-0 items-center justify-center rounded-lg', 'bg-emerald-600 text-white' => $last, 'bg-navy text-brand-yellow' => ! $last])>{!! $icon($paths) !!}</span>
                        <div>
                            <h3 class="text-sm font-bold text-navy"><span class="sr-only">Step {{ $number + 1 }}: </span>{{ $title }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.app>
