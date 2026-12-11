@php
    $photoUrl = route('licenses.photo', $application->license_token);
    $birthdate = $application->birthdate ? \Illuminate\Support\Carbon::parse($application->birthdate)->format('F j, Y') : null;
    [$stateLabel, $stateTone] = [
        'valid' => ['Valid today', 'bg-emerald-50 text-emerald-700 ring-emerald-600/30'],
        'upcoming' => ['Upcoming', 'bg-amber-50 text-amber-800 ring-amber-600/30'],
        'expired' => ['Expired', 'bg-slate-100 text-slate-600 ring-slate-400/40'],
    ][$state] ?? ['Not valid', 'bg-red-50 text-red-700 ring-red-600/30'];
@endphp

<x-layouts.app :title="'Day License '.$application->license_no.' · AAP Motorsports'">
    <section class="hero-race text-white" style="{{ $event?->heroStyle() }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 pt-7 pb-6 lg:pt-10 lg:pb-10">
            <div class="flex items-center gap-2 text-brand-yellow text-[11px] font-bold tracking-[0.25em] uppercase">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M15 10h3M15 14h3M6 16c.6-1.2 1.7-2 3-2s2.4.8 3 2"/></svg>
                e-License Pass
            </div>
            <h1 class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-extrabold uppercase leading-[1.05] tracking-tight break-words">{{ $event?->title ?? 'AAP Motorsports' }}</h1>
            @if ($state === 'expired')
                <p class="mt-2 text-sm text-slate-300">This Day License was for {{ $application->race_date->format('l, M d, Y') }} and has expired. Keep it as your record.</p>
            @else
                <p class="mt-2 text-sm text-slate-300">Your Day License is ready. Show it at the gate on race day.</p>
            @endif
        </div>
        <div class="checker h-2.5"></div>
    </section>

    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 lg:py-8">
        <x-stepper current="license" class="mb-5 lg:mb-6" />

        <div class="grid gap-5 lg:gap-6 lg:grid-cols-[minmax(0,1fr)_330px] lg:items-start">
            {{-- The license itself: a card that turns over to the acknowledgement of risk --}}
            <div class="mx-auto w-full max-w-md lg:max-w-lg"
                data-license-card
                data-verify-url="{{ $verifyUrl }}"
                data-license-no="{{ $application->license_no }}">

                <x-license-card data-flip-card
                    :last-name="$application->last_name"
                    :given-names="$application->first_name"
                    :middle-name="$application->middle_name"
                    :nickname="$application->nickname"
                    :discipline="$application->discipline_name"
                    :round="$application->round"
                    :race-date="$application->race_date->format('M d, Y')"
                    :birthdate="$birthdate"
                    :birthplace="$application->birthplace"
                    :address="$application->address"
                    :photo-url="$photoUrl"
                    :expired="$state === 'expired'" />

                <p class="mt-3 flex flex-wrap items-center justify-center gap-2 text-center text-xs text-slate-500">
                    <span class="rounded-full px-2.5 py-0.5 font-bold ring-1 {{ $stateTone }}">{{ $stateLabel }}</span>
                    Tap the card to see the back.
                </p>

                <div class="mt-4 grid grid-cols-3 gap-2 sm:gap-3">
                    <button type="button" data-flip
                        class="flex h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-navy hover:bg-slate-50">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.2L3 16m0 5v-5h5"/></svg>
                        <span>Flip</span>
                    </button>
                    <button type="button" data-save
                        class="flex h-12 items-center justify-center gap-2 rounded-xl bg-brand-yellow text-sm font-bold text-navy shadow-sm hover:brightness-95 disabled:opacity-60">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m0 0-4-4m4 4 4-4M5 21h14"/></svg>
                        <span data-save-label>Save</span>
                    </button>
                    <button type="button" data-copy
                        class="flex h-12 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-navy hover:bg-slate-50">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                        <span data-copy-label>Copy link</span>
                    </button>
                </div>

                {{-- Kept off the card itself, which follows the approved design --}}
                <div class="mt-4 flex items-center gap-4 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <div class="h-28 w-28 shrink-0 rounded-lg bg-white p-1.5 ring-1 ring-slate-200">
                        <canvas data-qr class="block h-full w-full" role="img" aria-label="QR code marshals scan to check this license"></canvas>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-navy">Gate check</h2>
                        <p class="mt-1 text-sm text-slate-600">Show this QR to the marshal at the gate. Their phone checks your license live.</p>
                        <p class="mt-2 font-mono text-xs font-bold text-slate-700">{{ $application->license_no }}</p>
                    </div>
                </div>

                <p class="mt-3 text-center text-xs text-slate-500">
                    We also sent this link to <span class="font-semibold text-slate-700">{{ $application->maskedEmail() }}</span>. Keep it private: it is your copy of the license.
                </p>
            </div>

            {{-- On race day --}}
            <aside class="mx-auto w-full max-w-md lg:max-w-none rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-sm font-bold uppercase tracking-wider text-navy">On race day</h2>
                <ol class="mt-3 space-y-3 text-sm text-slate-600">
                    @foreach ([
                        ['Open this page or your saved image.', 'Save the license now in case the track has weak signal.'],
                        ['Show the gate check QR.', 'Marshals scan it; their phone checks it with AAP live.'],
                        ['Bring the ID you uploaded.', 'The photo on the license must match it.'],
                    ] as $i => [$title, $hint])
                        <li class="flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-navy text-xs font-bold text-brand-yellow">{{ $i + 1 }}</span>
                            <span><span class="block font-semibold text-slate-800">{{ $title }}</span>{{ $hint }}</span>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                    Valid only on <span class="font-semibold text-slate-700">{{ $application->race_date->format('l, M d, Y') }}</span>
                    for {{ $application->discipline_name }}. Reference no. <span class="font-mono">{{ $application->reference_no }}</span>.
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
