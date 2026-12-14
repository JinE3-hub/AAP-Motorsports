@php
    // text-base (16px) stops iOS Safari from zooming in when a field is tapped.
    $input = 'w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-white text-base sm:text-sm placeholder:text-slate-400 focus:outline-none focus:border-navy focus:ring-4 focus:ring-navy/10 transition';
    $caps = 'uppercase placeholder:normal-case';
    $isOpen = $event->isOpen();
    // Running, but no disciplines chosen in the CMS yet: shown as not open.
    $state = $validity === 'ongoing' && ! $isOpen ? 'no-disciplines' : $validity;
    $status = [
        'ongoing' => ['Open for Applications', 'bg-emerald-400/15 text-emerald-300 ring-emerald-400/30', 'bg-emerald-400'],
        'upcoming' => ['Not Open Yet', 'bg-amber-400/15 text-amber-200 ring-amber-300/30', 'bg-amber-300'],
        'no-disciplines' => ['Not Open Yet', 'bg-amber-400/15 text-amber-200 ring-amber-300/30', 'bg-amber-300'],
        'expired' => ['Event Has Ended', 'bg-white/10 text-slate-300 ring-white/15', 'bg-slate-400'],
    ][$state];
    $window = $event->starts_at->isSameDay($event->ends_at)
        ? $event->starts_at->format('M d, Y')
        : $event->starts_at->format('M d').' – '.$event->ends_at->format('M d, Y');
    $picked = $disciplines->firstWhere('discipline_type_id', (int) $discipline_type_id);
    $total = $picked ? (float) $picked->prize_amount : 0;
    $checklist = [
        ['Valid Photo ID', 'Clear photo of a government ID or driver\'s license.', '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M14 10h4M14 14h4M6 16h6"/>', 'Valid Photo ID', 'Gov\'t ID or license'],
        ['Active PH Mobile (+63)', 'For your one-time SMS verification code (OTP).', '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>', 'PH Mobile (+63)', 'For 6-digit SMS OTP'],
        ['Online Payment', 'GCash, Maya, or Debit/Credit Card for the license fee.', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>', 'Online Payment', 'GCash, Maya, Bank, Card'],
    ];
@endphp

<div>
    {{-- Hero --}}
    <section class="hero-race text-white" style="{{ $event->heroStyle() }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 sm:py-8 lg:py-10">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between md:gap-6">
                <div class="min-w-0 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-brand-yellow px-2 py-0.5 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wide text-navy">
                            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M4 21V4h2v.5C7.5 3.7 9 3.5 10.5 4s3 1.2 4.5 1c1.2-.1 2.4-.5 3.5-1.2L20 3v10l-1 .5c-1.3.7-2.7 1.1-4 1.2-1.6.1-3.1-.5-4.5-1-1.5-.5-3-.7-4.5.1V21H4Z"/></svg>
                            Race Day Pass
                        </span>
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-[0.18em] text-white/90">Official Event Registration</span>
                    </div>
                    <h1 class="mt-2 text-2xl sm:text-3xl lg:text-4xl font-extrabold leading-tight tracking-tight">Day License Registration</h1>
                    <p class="mt-1 text-sm font-semibold text-brand-yellow break-words">{{ $event->title }}</p>
                    <p class="mt-1.5 text-sm text-slate-200">
                        Register for your single-event race-day license. Complete your details, verify your mobile number, and pay online.
                    </p>
                </div>

                <div class="w-full md:w-auto md:shrink-0 rounded-xl border border-white/15 bg-navy/60 backdrop-blur-sm px-4 py-3
                            flex items-center justify-between gap-3 md:flex-col md:items-start md:justify-start md:gap-2">
                    <div class="flex items-center gap-2 order-2 md:order-1">
                        <span class="hidden md:inline text-[10px] font-bold uppercase tracking-widest text-white/70">Event Window</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 {{ $status[1] }}">
                            <span class="relative flex w-2 h-2">
                                @if ($isOpen)
                                    <span class="absolute inline-flex h-full w-full rounded-full {{ $status[2] }} opacity-75 animate-ping"></span>
                                @endif
                                <span class="relative inline-flex w-2 h-2 rounded-full {{ $status[2] }}"></span>
                            </span>
                            {{ $status[0] }}
                        </span>
                    </div>
                    <span class="order-1 md:order-2 inline-flex items-center gap-2 text-sm sm:text-base font-bold">
                        <svg class="w-4 h-4 text-brand-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                        {{ $window }}
                    </span>
                </div>
            </div>
        </div>
        <div class="h-1 bg-brand-yellow"></div>
    </section>

    <div class="mx-auto max-w-6xl px-3 sm:px-6 py-4 sm:py-6 lg:py-8">
        @if ($state === 'upcoming')
            @php
                $opensAt = $event->starts_at->format('M d, Y').' • '.$event->starts_at->format('g:i A').' PHT';
            @endphp
            <section x-data="{
                        target: new Date(@js($event->starts_at->toIso8601String())).getTime(),
                        left: null,
                        get parts() {
                            const s = this.left ?? 0, pad = n => this.left === null ? '--' : String(n).padStart(2, '0');
                            return [
                                ['Days', pad(Math.floor(s / 86400))],
                                ['Hours', pad(Math.floor(s % 86400 / 3600))],
                                ['Minutes', pad(Math.floor(s % 3600 / 60))],
                                ['Seconds', pad(s % 60)],
                            ];
                        },
                        get lit() { return this.left === null ? 0 : 5 - (this.left % 5); },
                        tick() {
                            this.left = Math.max(0, Math.floor((this.target - Date.now()) / 1000));
                            if (this.left === 0) { clearInterval(this.timer); setTimeout(() => location.reload(), 1500); }
                        },
                        init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000); },
                     }"
                     class="mx-auto max-w-2xl bg-white rounded-2xl shadow-md ring-1 ring-slate-200 overflow-hidden">
                <div class="flex items-center justify-between gap-3 bg-navy px-4 sm:px-5 py-3">
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-1.5 rounded-full bg-white/5 ring-1 ring-white/10 px-2.5 py-1.5" aria-hidden="true">
                            @for ($i = 1; $i <= 5; $i++)
                                <span class="w-2.5 h-2.5 rounded-full transition-colors duration-200"
                                      :class="lit >= {{ $i }} ? 'bg-brand-yellow shadow-[0_0_6px_rgba(255,210,0,0.8)]' : 'bg-slate-600'"></span>
                            @endfor
                        </div>
                        <span class="text-[11px] sm:text-xs font-extrabold uppercase tracking-wider text-white">Starting Grid Countdown</span>
                    </div>
                    <span class="hidden sm:inline font-mono text-xs font-bold uppercase tracking-wide text-brand-yellow">{{ $opensAt }}</span>
                </div>
                <div class="h-1 bg-brand-yellow"></div>

                <div class="px-4 sm:px-8 pt-6 pb-6 text-center">
                    <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-navy">Gates open soon for Day License Registration</h2>
                    <p class="mt-1 text-sm text-slate-500">This portal unlocks automatically when the countdown hits zero.</p>
                    <p class="sm:hidden mt-2 font-mono text-xs font-bold uppercase tracking-wide text-navy">{{ $opensAt }}</p>

                    <div class="mx-auto mt-5 grid max-w-md grid-cols-4 gap-2 sm:gap-3">
                        <template x-for="(part, i) in parts" :key="part[0]">
                            <div class="relative overflow-hidden rounded-xl py-3 sm:py-4"
                                 :class="i === 3 ? 'bg-brand-yellow' : 'bg-navy'">
                                <span class="pointer-events-none absolute inset-x-0 top-[42%] h-px bg-black/25"></span>
                                <div class="relative font-mono text-3xl sm:text-4xl font-bold tabular-nums"
                                     :class="i === 3 ? 'text-navy' : 'text-white'" x-text="part[1]"></div>
                                <div class="relative mt-1 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest"
                                     :class="i === 3 ? 'text-navy' : 'text-brand-yellow'" x-text="part[0]"></div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-4 sm:px-5 py-4">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-navy">Get ready before it opens</h3>
                    <ul class="mt-3 grid gap-2.5 sm:grid-cols-3">
                        @foreach ($checklist as [, , $icon, $shortTitle, $shortText])
                            <li class="flex items-center gap-3 rounded-xl bg-white ring-1 ring-slate-200 p-3">
                                <span class="w-9 h-9 shrink-0 rounded-lg bg-navy text-brand-yellow flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-navy">{{ $shortTitle }}</div>
                                    <div class="text-xs text-slate-500">{{ $shortText }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @elseif ($state === 'expired')
            @php
                $nextSteps = [
                    ['Already Registered?', 'Check SMS or email for your pass', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>'],
                    ['Next Race Event', 'Watch AAP channels for dates', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M9 15l2 2 4-4"/>'],
                    ['Need Assistance?', 'Contact AAP Motorsports Desk', '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/><path d="M20 20a3 3 0 0 1-3 2h-3"/>'],
                ];
            @endphp
            <section class="mx-auto max-w-2xl bg-white rounded-2xl shadow-md ring-1 ring-slate-200 overflow-hidden">
                <div class="relative flex items-center justify-between gap-3 bg-navy px-4 sm:px-5 pt-4 pb-3">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-2 opacity-20"
                         style="background-image: repeating-conic-gradient(#fff 0 25%, transparent 0 50%); background-size: 8px 8px;"></div>
                    <div class="relative flex items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-red-500/15 px-2.5 py-1 text-[11px] font-extrabold uppercase tracking-wide text-red-300 ring-1 ring-red-400/30">
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                            Registration Closed
                        </span>
                        <span class="hidden sm:inline text-xs font-extrabold uppercase tracking-wider text-slate-300">Event Portal Notice</span>
                    </div>
                    <span class="relative hidden sm:inline font-mono text-xs font-bold uppercase tracking-wide text-brand-yellow">
                        Closed • {{ $event->ends_at->format('M d, Y') }} • {{ $event->ends_at->format('g:i A') }}
                    </span>
                </div>
                <div class="h-1 bg-brand-yellow"></div>

                <div class="px-5 sm:px-8 py-7 text-center">
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-navy text-brand-yellow flex items-center justify-center">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V4"/><path d="M4 4h16v10H4"/><path fill="currentColor" stroke="none" d="M4 4h4v3.33H4zM12 4h4v3.33h-4zM8 7.33h4v3.34H8zM16 7.33h4v3.34h-4zM4 10.67h4V14H4zM12 10.67h4V14h-4z"/></svg>
                    </div>
                    <h2 class="mt-4 text-2xl sm:text-3xl font-extrabold tracking-tight text-navy">Registration is Closed</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">
                        Day License registration closed on
                        <span class="font-bold text-navy">{{ $event->ends_at->format('F d, Y \a\t g:i A') }}</span>.
                        Thank you for your interest — see you at the next race!
                    </p>
                    <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                        <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                        New applications are no longer accepted for this event window
                    </p>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 px-4 sm:px-5 py-4">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-navy">What you can do next</h3>
                    <ul class="mt-3 grid gap-2.5 sm:grid-cols-3">
                        @foreach ($nextSteps as [$title, $text, $icon])
                            <li class="flex items-center gap-3 rounded-xl bg-white ring-1 ring-slate-200 p-3">
                                <span class="w-9 h-9 shrink-0 rounded-lg bg-navy text-brand-yellow flex items-center justify-center">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-navy">{{ $title }}</div>
                                    <div class="text-xs text-slate-500">{{ $text }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @elseif (! $isOpen)
            <section class="mx-auto max-w-2xl bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
                <div class="relative bg-navy px-6 pt-8 pb-7 text-center text-white">
                    <div class="pointer-events-none absolute inset-x-0 top-0 h-3 opacity-20"
                         style="background-image: repeating-conic-gradient(#fff 0 25%, transparent 0 50%); background-size: 12px 12px;"></div>

                    <div class="relative mx-auto w-16 h-16 rounded-2xl flex items-center justify-center ring-1 bg-brand-yellow/15 text-brand-yellow ring-brand-yellow/30">
                        <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor"><path d="M4 21V4h2v.5C7.5 3.7 9 3.5 10.5 4s3 1.2 4.5 1c1.2-.1 2.4-.5 3.5-1.2L20 3v10l-1 .5c-1.3.7-2.7 1.1-4 1.2-1.6.1-3.1-.5-4.5-1-1.5-.5-3-.7-4.5.1V21H4Z"/></svg>
                    </div>

                    <h2 class="relative mt-4 text-xl sm:text-2xl font-extrabold tracking-tight">Applications are not open yet</h2>
                </div>
                <div class="h-1 bg-brand-yellow"></div>

                <div class="px-5 sm:px-8 py-6 sm:py-7 text-center">
                    <p class="text-sm text-slate-600">No race disciplines are available for this event yet. Please check back soon.</p>
                    <p class="mt-2 text-xs text-slate-400">The application form appears here as soon as the organizers add the race disciplines.</p>
                </div>
            </section>
        @else
            <x-stepper current="details" class="mb-4 sm:mb-5 lg:mb-6" />

            <div class="grid gap-4 sm:gap-5 lg:gap-6 lg:grid-cols-[minmax(0,1fr)_330px] lg:items-start">
                <div class="min-w-0 space-y-4 sm:space-y-5">
                    <form id="application-form" wire:submit="submit" class="space-y-5" novalidate>
                        @error('form')
                            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</div>
                        @enderror

                        {{-- Honeypot --}}
                        <div class="hidden" aria-hidden="true">
                            <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        {{-- 1. Applicant information --}}
                        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
                            <div class="flex items-start gap-3 px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/60">
                                <span class="w-8 h-8 shrink-0 rounded-lg bg-navy text-white text-sm font-extrabold flex items-center justify-center">1</span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-bold text-navy leading-tight sm:text-lg">Applicant Information</h2>
                                    <p class="text-xs text-slate-500">Must match your official government identification card.</p>
                                </div>
                                <span class="inline-flex shrink-0 rounded-md bg-slate-100 px-2 py-1 text-[10px] sm:text-[11px] font-semibold text-slate-600">As on Valid ID</span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-5">
                                <x-field label="Official Photo ID" name="id_photo" required>
                                    <div @class([
                                        'rounded-xl border-2 border-dashed p-3 sm:p-4 transition',
                                        'border-red-300 bg-red-50/40' => $errors->has('id_photo'),
                                        'border-slate-300 bg-slate-50/60 hover:border-brand-yellow' => ! $errors->has('id_photo'),
                                    ])>
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                                @if ($id_photo && ! $errors->has('id_photo'))
                                                    <img src="{{ $id_photo->temporaryUrl() }}" alt="ID preview"
                                                        class="h-14 w-20 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                                @else
                                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-600">
                                                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-8 9"/></svg>
                                                    </span>
                                                @endif
                                                <div class="min-w-0">
                                                    <p class="text-sm font-bold text-navy">
                                                        <span wire:loading.remove wire:target="id_photo">{{ $id_photo ? 'Change photo' : 'Upload Government ID or Driver\'s License' }}</span>
                                                        <span wire:loading wire:target="id_photo">Uploading…</span>
                                                    </p>
                                                    <p class="truncate text-[11px] sm:text-xs text-slate-500">
                                                        {{ $id_photo && ! $errors->has('id_photo') ? $id_photo->getClientOriginalName() : 'JPG, PNG, WEBP · Max 5MB · Stored securely for verification' }}
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-2 gap-2 sm:flex sm:shrink-0">
                                                <label for="id_photo"
                                                    class="inline-flex h-10 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-navy px-3 text-xs font-bold text-white hover:brightness-110">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M12 18v-6M9 15l3-3 3 3"/></svg>
                                                    Choose File
                                                </label>
                                                <label for="id_photo_camera"
                                                    class="inline-flex h-10 cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-bold text-slate-700 hover:border-navy hover:text-navy">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                                    Camera
                                                </label>
                                            </div>
                                        </div>
                                        <input id="id_photo" type="file" wire:model="id_photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                                        <input id="id_photo_camera" type="file" wire:model="id_photo" accept="image/*" capture="environment" class="sr-only">
                                    </div>
                                    <p class="mt-2 flex items-center gap-1.5 text-xs text-emerald-700">
                                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                                        Your ID is stored securely and used only to verify your application.
                                    </p>
                                </x-field>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <x-field label="Last Name" name="last_name" required>
                                        <input id="last_name" type="text" autocapitalize="characters" wire:model="last_name" autocomplete="family-name" placeholder="e.g. Santos" class="{{ $input }} {{ $caps }}">
                                    </x-field>
                                    <x-field label="First Name" name="first_name" required>
                                        <input id="first_name" type="text" autocapitalize="characters" wire:model="first_name" autocomplete="given-name" placeholder="e.g. Juan" class="{{ $input }} {{ $caps }}">
                                    </x-field>
                                    <x-field label="Middle Name" name="middle_name">
                                        <input id="middle_name" type="text" autocapitalize="characters" wire:model="middle_name" autocomplete="additional-name" placeholder="e.g. Cruz" class="{{ $input }} {{ $caps }}">
                                    </x-field>
                                    <x-field label="Race Nickname / Callsign" name="nickname" required>
                                        <input id="nickname" type="text" autocapitalize="characters" wire:model="nickname" placeholder="What the crew calls you" class="{{ $input }} {{ $caps }}">
                                    </x-field>
                                </div>

                                <x-field label="Residential Address" name="address" required>
                                    <textarea id="address" wire:model="address" rows="2" autocomplete="street-address" autocapitalize="characters"
                                        placeholder="House / Unit no., Street, Barangay, City / Municipality, Province"
                                        class="{{ str_replace('h-12', 'py-3', $input) }} {{ $caps }}"></textarea>
                                </x-field>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <x-field label="Mobile Number" name="mobile_no" required hint="We'll text your 6-digit confirmation code here.">
                                        <div @class([
                                            'flex h-12 items-stretch overflow-hidden rounded-xl border bg-white transition focus-within:ring-4 focus-within:ring-navy/10',
                                            'border-red-300' => $errors->has('mobile_no'),
                                            'border-slate-300 focus-within:border-navy' => ! $errors->has('mobile_no'),
                                        ])>
                                            <span class="flex items-center gap-1.5 border-r border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700">
                                                <span aria-hidden="true">🇵🇭</span> +63
                                            </span>
                                            <input id="mobile_no" type="tel" inputmode="numeric" wire:model="mobile_no" autocomplete="tel-national"
                                                placeholder="917 123 4567" maxlength="13"
                                                class="min-w-0 flex-1 border-0 bg-transparent px-3 text-base sm:text-sm placeholder:text-slate-400 focus:outline-none focus:ring-0">
                                        </div>
                                    </x-field>
                                    <x-field label="Email Address" name="email" required hint="Your official digital license pass will be sent here.">
                                        <input id="email" type="email" inputmode="email" wire:model="email" autocomplete="email" placeholder="racer@example.com" class="{{ $input }}">
                                    </x-field>
                                    <x-field label="Birthdate" name="birthdate" required>
                                        <input id="birthdate" type="date" wire:model="birthdate" max="{{ $this->latestBirthdate() }}" autocomplete="bday" class="{{ $input }}">
                                    </x-field>
                                    <x-field label="Birthplace" name="birthplace" required>
                                        <input id="birthplace" type="text" autocapitalize="characters" wire:model="birthplace" placeholder="City / Municipality, Province" class="{{ $input }} {{ $caps }}">
                                    </x-field>
                                </div>
                            </div>
                        </section>

                        {{-- 2. Race details --}}
                        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
                            <div class="flex items-start gap-3 px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/60">
                                <span class="w-8 h-8 shrink-0 rounded-lg bg-navy text-white text-sm font-extrabold flex items-center justify-center">2</span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-bold text-navy leading-tight sm:text-lg">Race Details &amp; Category</h2>
                                    <p class="text-xs text-slate-500">Choose your motorsport discipline and race date.</p>
                                </div>
                                <span class="shrink-0 rounded-md bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">Active Schedule</span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-5">
                                <x-field label="Discipline" name="discipline_type_id" required
                                    :hint="$disciplines->count() > 1 ? 'Choose one. Joining another discipline? Submit a separate application.' : null">
                                    <div @class(['grid gap-3', 'sm:grid-cols-2' => $disciplines->count() > 2]) role="radiogroup">
                                        @foreach ($disciplines as $discipline)
                                            @php $selected = $picked && $picked->discipline_type_id === $discipline->discipline_type_id; @endphp
                                            <label wire:key="discipline-{{ $discipline->discipline_type_id }}"
                                                @class([
                                                    'flex items-center gap-3 sm:gap-4 rounded-xl border-2 px-4 py-3.5 cursor-pointer transition',
                                                    'border-brand-yellow bg-amber-50/60 shadow-sm' => $selected,
                                                    'border-slate-200 bg-white hover:border-slate-300' => ! $selected,
                                                ])>
                                                <input type="radio" wire:model.live="discipline_type_id" value="{{ $discipline->discipline_type_id }}" class="sr-only">
                                                <span @class([
                                                    'w-5 h-5 shrink-0 rounded-full flex items-center justify-center border-2',
                                                    'border-navy' => $selected,
                                                    'border-slate-300' => ! $selected,
                                                ])>
                                                    @if ($selected)
                                                        <span class="w-2.5 h-2.5 rounded-full bg-navy"></span>
                                                    @endif
                                                </span>
                                                <span class="flex-1 min-w-0">
                                                    <span class="flex flex-wrap items-center gap-2">
                                                        <span class="font-bold text-navy">{{ $discipline->name }}</span>
                                                        <span class="rounded bg-navy px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Race Day</span>
                                                    </span>
                                                    <span class="block text-xs text-slate-500">Single-event race-day license for {{ $event->title }}</span>
                                                </span>
                                                <span class="shrink-0 text-right">
                                                    <span class="block text-base sm:text-lg font-extrabold text-navy tabular-nums">₱{{ number_format((float) $discipline->prize_amount, 2) }}</span>
                                                    <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-400">PHP Fee</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </x-field>

                                @php
                                    $pickableDays = collect($raceCalendar['months'])->pluck('cells')->flatten(1)->filter(fn ($day) => $day && $day['selectable'])->count();
                                    $today = today()->toDateString();
                                    $chosenLabel = $this->selectedRaceDateLabel();
                                @endphp
                                {{-- Round and date in one card: round and the open range on top, the picker below, both summed up in the footer --}}
                                <div class="min-w-0">
                                    <p class="flex items-baseline gap-1 text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">
                                        Race Schedule <span class="text-red-500">*</span>
                                    </p>
                                    <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                        <div class="grid gap-4 border-b border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 sm:gap-0 sm:divide-x sm:divide-slate-200">
                                            <div class="sm:pr-4">
                                                <label for="round" class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-slate-500">
                                                    Event Round <span class="text-red-500">*</span>
                                                </label>
                                                <input id="round" type="text" wire:model.blur="round" placeholder="e.g. Round 3" autocapitalize="characters"
                                                    @class([$input, $caps, '!border-red-300' => $errors->has('round')])>
                                            </div>
                                            <div class="flex items-center justify-between gap-3 sm:pl-4">
                                                <div class="flex min-w-0 items-center gap-2.5">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy text-brand-yellow">
                                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                                                    </span>
                                                    <span class="min-w-0 leading-tight">
                                                        <span class="block text-[10px] font-bold uppercase tracking-widest text-slate-500">Available</span>
                                                        <span class="block truncate text-sm font-extrabold text-navy">{{ $this->remainingRaceWindow() }}</span>
                                                        <span class="mt-1 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 ring-1 ring-emerald-200">
                                                            {{ $pickableDays }} {{ Str::plural('day', $pickableDays) }} open
                                                        </span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-3 sm:p-4">
                                            <div class="mx-auto max-w-md">
                                            @if ($raceCalendar['layout'] === 'chips')
                                                {{-- Up to a week left: day chips from today on, grouped under their month and year --}}
                                                <div class="space-y-3" role="radiogroup" aria-label="Race date">
                                                    @foreach ($raceCalendar['months'] as $month)
                                                        <div wire:key="race-month-{{ $month['label'] }}">
                                                            <div class="mb-1.5 text-xs font-extrabold uppercase tracking-wider text-navy">{{ $month['label'] }}</div>
                                                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                                                                @foreach ($month['cells'] as $day)
                                                                    @php $chosen = $race_date === $day['date']; @endphp
                                                                    <label wire:key="race-day-{{ $day['date'] }}"
                                                                        @class([
                                                                            'relative flex flex-col items-center justify-center rounded-xl px-2 py-2.5 text-center cursor-pointer transition',
                                                                            'bg-navy text-white ring-2 ring-brand-yellow shadow-md' => $chosen,
                                                                            'bg-white text-navy ring-1 ring-slate-200 hover:bg-brand-yellow/20 hover:ring-brand-yellow' => ! $chosen,
                                                                        ])>
                                                                        <input type="radio" wire:model.live="race_date" value="{{ $day['date'] }}" class="sr-only">
                                                                        <span @class(['text-[10px] font-bold uppercase tracking-widest', 'text-brand-yellow' => $chosen, 'text-slate-400' => ! $chosen])>{{ $day['weekday'] }}</span>
                                                                        <span class="text-xl font-extrabold leading-tight">{{ $day['day'] }}</span>
                                                                        @if ($day['date'] === $today)
                                                                            <span class="text-[9px] font-bold uppercase tracking-wider {{ $chosen ? 'text-white/80' : 'text-amber-600' }}">Today</span>
                                                                        @endif
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                {{-- Longer windows: a month calendar; switching months stays in the browser --}}
                                                @php $lastMonth = count($raceCalendar['months']) - 1; @endphp
                                                <div x-data="{ month: {{ $raceCalendar['startMonth'] }}, last: {{ $lastMonth }} }">
                                                    @foreach ($raceCalendar['months'] as $index => $month)
                                                        <div x-show="month === {{ $index }}" @if ($index !== $raceCalendar['startMonth']) x-cloak @endif
                                                            wire:key="race-cal-{{ $month['label'] }}">
                                                            <div class="mb-3 flex items-center justify-between gap-2">
                                                                <button type="button" @click="month = Math.max(0, month - 1)" :disabled="month === 0"
                                                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-navy hover:border-navy hover:bg-slate-50 disabled:opacity-30 disabled:hover:border-slate-200 disabled:hover:bg-transparent"
                                                                    aria-label="Previous month">
                                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                                                </button>
                                                                <div class="flex items-center gap-2">
                                                                    <span class="text-sm sm:text-base font-extrabold uppercase tracking-wide text-navy">{{ $month['label'] }}</span>
                                                                    <button type="button" x-show="month !== 0" x-cloak @click="month = 0"
                                                                        class="rounded-md bg-brand-yellow/30 px-2 py-0.5 text-[11px] font-bold text-navy hover:bg-brand-yellow/50">Today</button>
                                                                </div>
                                                                <button type="button" @click="month = Math.min(last, month + 1)" :disabled="month === last"
                                                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-navy hover:border-navy hover:bg-slate-50 disabled:opacity-30 disabled:hover:border-slate-200 disabled:hover:bg-transparent"
                                                                    aria-label="Next month">
                                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                                                </button>
                                                            </div>
                                                            <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center">
                                                                @foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $weekday)
                                                                    <span @class(['pb-1 text-[11px] font-bold uppercase', 'text-red-400' => in_array($weekday, ['Su', 'Sa'], true), 'text-slate-400' => ! in_array($weekday, ['Su', 'Sa'], true)])>{{ $weekday }}</span>
                                                                @endforeach
                                                                @foreach ($month['cells'] as $day)
                                                                    @if ($day === null)
                                                                        <span></span>
                                                                    @elseif ($day['selectable'])
                                                                        @php $chosen = $race_date === $day['date']; @endphp
                                                                        <button type="button" wire:click="$set('race_date', '{{ $day['date'] }}')"
                                                                            wire:key="race-cal-day-{{ $day['date'] }}"
                                                                            aria-pressed="{{ $chosen ? 'true' : 'false' }}"
                                                                            @if ($day['date'] === $today) aria-label="Today, {{ $day['day'] }}" @endif
                                                                            @class([
                                                                                'relative flex aspect-square items-center justify-center rounded-lg text-sm sm:text-base font-bold transition',
                                                                                'bg-navy text-white ring-2 ring-brand-yellow shadow-md scale-105 z-10' => $chosen,
                                                                                'bg-white text-navy ring-1 ring-slate-200 hover:bg-brand-yellow/25 hover:ring-brand-yellow' => ! $chosen,
                                                                            ])>
                                                                            {{ $day['day'] }}
                                                                            @if ($day['date'] === $today)
                                                                                <span class="absolute bottom-1 left-1/2 h-1 w-1 -translate-x-1/2 rounded-full {{ $chosen ? 'bg-brand-yellow' : 'bg-amber-500' }}"></span>
                                                                            @endif
                                                                        </button>
                                                                    @else
                                                                        <span class="flex aspect-square items-center justify-center rounded-lg text-sm text-slate-300">{{ $day['day'] }}</span>
                                                                    @endif
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                    <div class="mt-3 flex items-center gap-4 text-[11px] text-slate-500">
                                                        <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Today</span>
                                                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-navy ring-2 ring-brand-yellow"></span> Your race day</span>
                                                    </div>
                                                </div>
                                            @endif
                                            </div>
                                        </div>

                                        {{-- The chosen round and day --}}
                                        @if ($chosenLabel)
                                            <div class="flex items-center gap-3 bg-navy px-4 py-3 text-white">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-yellow text-navy">
                                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                                </span>
                                                <span class="sr-only">Selected: {{ $chosenLabel }}</span>
                                                <span class="min-w-0 leading-tight" aria-hidden="true">
                                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-brand-yellow">Your race day</span>
                                                    <span class="block truncate text-sm sm:text-base font-extrabold">{{ trim($round) !== '' ? trim($round).' · ' : '' }}{{ $chosenLabel }}</span>
                                                </span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-2 border-t border-amber-100 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                                                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                                                Tap a day above to choose your race date.
                                            </div>
                                        @endif
                                    </div>
                                    @foreach (['round', 'race_date'] as $field)
                                        @error($field)
                                            <p class="mt-1.5 flex items-start gap-1 text-xs text-red-600">
                                                <svg class="w-3.5 h-3.5 mt-px shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16.5v.01"/></svg>
                                                <span>{{ $message }}</span>
                                            </p>
                                        @enderror
                                    @endforeach
                                </div>
                            </div>
                        </section>

                        {{-- 3. Declaration & disclaimer --}}
                        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
                            <div class="flex items-start gap-3 px-5 sm:px-6 py-4 border-b border-slate-100 bg-slate-50/60">
                                <span class="w-8 h-8 shrink-0 rounded-lg bg-navy text-white text-sm font-extrabold flex items-center justify-center">3</span>
                                <div class="min-w-0 flex-1">
                                    <h2 class="font-bold text-navy leading-tight sm:text-lg">Declaration &amp; Disclaimer</h2>
                                    <p class="text-xs text-slate-500">Read carefully and tick both boxes to continue.</p>
                                </div>
                            </div>

                            <div class="p-5 sm:p-6 space-y-3">
                                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3">
                                    <svg class="w-5 h-5 mt-0.5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
                                    <div class="text-sm text-amber-900">
                                        <p class="font-bold">No refunds for incorrect information.</p>
                                        <p class="mt-0.5 text-amber-800">Please review every detail before you continue. Fees paid for applications with wrong, misspelled or inaccurate information will not be refunded, and the license is issued exactly as entered.</p>
                                    </div>
                                </div>

                                @foreach ([
                                    'confirm_accuracy' => 'I confirm that the information given in this form is true, complete and accurate.',
                                    'accept_no_refund' => 'I understand that the license fee is non-refundable, including for applications with wrong or incorrect information.',
                                ] as $field => $statement)
                                    <div>
                                        <label for="{{ $field }}" @class([
                                            'flex cursor-pointer items-start gap-3 rounded-xl px-4 py-3 ring-1 transition hover:bg-slate-50',
                                            'ring-red-300 bg-red-50/40' => $errors->has($field),
                                            'ring-slate-200' => ! $errors->has($field),
                                        ])>
                                            <input id="{{ $field }}" type="checkbox" wire:model="{{ $field }}"
                                                class="mt-0.5 h-5 w-5 shrink-0 cursor-pointer rounded border-slate-300 accent-navy">
                                            <span class="text-sm text-slate-700">{{ $statement }}</span>
                                        </label>
                                        @error($field)
                                            <p class="mt-1.5 flex items-start gap-1 text-xs text-red-600">
                                                <svg class="w-3.5 h-3.5 mt-px shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16.5v.01"/></svg>
                                                <span>{{ $message }}</span>
                                            </p>
                                        @enderror
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    </form>
                </div>

                {{-- Stacked on phones, side by side under the form on tablets, a sticky column on desktop --}}
                <aside class="grid gap-4 sm:grid-cols-2 sm:items-start lg:grid-cols-1 lg:sticky lg:top-24">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
                        <h3 class="flex items-center gap-2 border-b border-amber-100 bg-amber-50 px-5 py-3 text-xs font-extrabold uppercase tracking-wider text-navy">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6h11M9 12h11M9 18h11M4 6l1 1 2-2M4 12l1 1 2-2M4 18l1 1 2-2"/></svg>
                            Have these ready
                        </h3>
                        <ul class="divide-y divide-slate-100">
                            @foreach ($checklist as [$title, $hint, $icon])
                                <li class="flex items-start gap-3 px-5 py-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-navy">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-navy">{{ $title }}</span>
                                        <span class="block text-xs text-slate-500">{{ $hint }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">License Fee</h3>
                            <span class="rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">Official AAP Tariff</span>
                        </div>
                        <div class="mt-3 flex items-start justify-between gap-3 text-sm">
                            <span class="min-w-0">
                                <span class="block font-medium text-slate-800">{{ $picked?->name ?? 'Choose a discipline' }}</span>
                                <span class="block text-xs text-slate-400">Race-day license</span>
                            </span>
                            <span class="shrink-0 font-semibold tabular-nums text-slate-800">{{ $picked ? '₱'.number_format($total, 2) : '—' }}</span>
                        </div>

                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Amount Due</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600">PHP</span>
                            </div>
                            <div class="mt-1 text-3xl font-extrabold tabular-nums text-navy">₱{{ number_format($total, 2) }}</div>
                        </div>

                        <button type="submit" form="application-form" wire:loading.attr="disabled" wire:target="submit,id_photo"
                            class="group mt-5 w-full h-13 py-3.5 rounded-xl bg-brand-yellow hover:brightness-95 active:brightness-90 disabled:opacity-50 text-navy text-sm font-extrabold tracking-wide uppercase shadow-lg shadow-yellow-500/20 transition inline-flex items-center justify-center gap-2">
                            <svg wire:loading wire:target="submit" class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>
                            Continue to Verify
                            <svg wire:loading.remove wire:target="submit" class="w-5 h-5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                        <p class="mt-3 text-center text-xs text-slate-500">Next step: verify your mobile number with a one-time code, then pay online.</p>
                    </div>
                </aside>
            </div>

        @endif
    </div>
</div>
