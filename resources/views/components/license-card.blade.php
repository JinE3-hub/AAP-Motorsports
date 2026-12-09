{{--
    The Day License (Navy & Gold edition) as a card that turns over: front (racer) and back (restrictions and QR).
    Mobility X keeps a copy at components/motorsports/license-card.blade.php; change both together.
    Sizes are in cqw (percent of the card's width, drawn at 480px), so the card scales as one piece on any screen.
--}}
@props([
    'lastName',
    'givenNames',
    'nickname' => null,
    'discipline',
    'licenseNo',
    'round',
    'raceDate',
    'birthdate' => null,
    'birthplace' => null,
    'address' => null,
    'photoUrl' => null,
    'logoUrl' => null,
    'fiaLogoUrl' => null,
    'chairmanName' => null,
    'chairmanTitle' => null,
    'expired' => false,
])

@php
    $logoUrl ??= asset('images/aap-logo-card.png');
    $fiaLogoUrl ??= asset('images/fia-emblem.png');
    $chairmanName ??= config('services.motorsports.chairman_name');
    $chairmanTitle ??= config('services.motorsports.chairman_title');

    // "Jose Armando L. Eduque" signs as "J.A. Eduque": initials of the given names, skipping middle initials.
    $chairmanWords = preg_split('/\s+/', trim((string) $chairmanName)) ?: [];
    $chairmanSurname = array_pop($chairmanWords);
    $chairmanInitials = collect($chairmanWords)
        ->reject(fn ($word) => mb_strlen(rtrim($word, '.')) <= 1)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)).'.')
        ->implode('');
    $chairmanSignature = trim($chairmanInitials.' '.$chairmanSurname);

    $holder = mb_strtoupper(trim($lastName.', '.$givenNames, ', '));
    $initials = mb_substr((string) $givenNames, 0, 1).mb_substr((string) $lastName, 0, 1);
    $details = [
        'Issued to:' => [$holder, 'font-extrabold text-[#0F172A]'],
        'Callsign:' => [filled($nickname) ? '"'.mb_strtoupper($nickname).'"' : '—', 'font-bold text-[#002F6C]'],
        'Birthdate:' => [$birthdate ?: '—', 'font-semibold tabular-nums text-[#0F172A]'],
        'Birthplace:' => [filled($birthplace) ? mb_strtoupper($birthplace) : '—', 'font-semibold text-[#0F172A]'],
        'Address:' => [filled($address) ? mb_strtoupper($address) : '—', 'font-semibold text-[#0F172A] line-clamp-2'],
    ];
@endphp

@once
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Caveat:wght@600&family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&family=Space+Mono:wght@400;700&display=swap">
@endonce

<div {{ $attributes->class('ms-flip select-none') }}>
    <div class="ms-flip-inner" data-flip-inner role="button" tabindex="0" aria-label="Day License card. Press to turn it over.">
        {{-- Front --}}
        <div class="ms-flip-face flex flex-col" data-card-face="front">
            <div class="flex items-start justify-between gap-[1.67cqw] border-b-[0.83cqw] border-[#FFD400] bg-[#002F6C] px-[3.33cqw] pb-[1.67cqw] pt-[2.08cqw] text-white">
                <img src="{{ $fiaLogoUrl }}" alt="FIA" class="h-[7.5cqw] w-auto shrink-0 object-contain" draggable="false">
                <div class="min-w-0 flex-1 text-center leading-tight">
                    <p class="text-[2.08cqw] italic text-white/85">Federation Internationale de l'Automobile</p>
                    <p class="text-[2.5cqw] font-extrabold uppercase tracking-tight">Automobile Association Philippines</p>
                    <p class="text-[1.98cqw] text-white/80">10th floor AAP Tower, 683 Aurora Boulevard, Quezon City</p>
                    <p class="mt-[0.2cqw] text-[2.19cqw] font-bold uppercase tracking-wide text-[#FFD400]">Motorsports Committee</p>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-[0.2cqw]">
                    <img src="{{ $logoUrl }}" alt="AAP" class="h-[6.67cqw] w-auto object-contain" draggable="false">
                    <span class="ms-card-mono whitespace-nowrap text-[2.29cqw] font-bold text-[#FFD400]">No. {{ $licenseNo }}</span>
                </div>
            </div>

            <div class="relative border-b border-[#CBD5E1] bg-white py-[1.25cqw] text-center">
                <h3 class="text-[3.33cqw] font-extrabold uppercase leading-none tracking-wider text-[#002F6C]">Competition Day License</h3>
                @if ($expired)
                    <span data-expired-stamp class="absolute right-[2.5cqw] top-1/2 inline-flex -translate-y-1/2 items-center gap-[0.6cqw] rounded-full bg-[#DC2626] px-[1.67cqw] py-[0.5cqw] text-[1.98cqw] font-extrabold uppercase leading-none tracking-wider text-white">
                        <svg class="h-[2cqw] w-[2cqw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Expired
                    </span>
                @endif
            </div>

            <div class="grid min-h-0 flex-1 grid-cols-[29cqw_minmax(0,1fr)] items-center gap-[2.92cqw] px-[3.33cqw] py-[2.08cqw]">
                <div class="h-[36cqw] w-full overflow-hidden rounded-[1.25cqw] border-[0.42cqw] border-[#002F6C]/20 bg-white">
                    @if ($photoUrl)
                        <img src="{{ $photoUrl }}" alt="Photo of {{ $givenNames }} {{ $lastName }}" class="h-full w-full object-cover" draggable="false">
                    @else
                        <span class="flex h-full w-full items-center justify-center bg-[#002F6C]/5 text-[8cqw] font-extrabold text-[#002F6C]/40">{{ $initials }}</span>
                    @endif
                </div>

                <div class="flex min-w-0 flex-col gap-[1.25cqw]">
                    <div class="flex flex-wrap items-baseline gap-x-[1.25cqw] border-b border-[#CBD5E1] pb-[0.83cqw]">
                        <span class="text-[2.29cqw] font-semibold text-[#475569]">LICENSE TYPE:</span>
                        <span class="text-[2.4cqw] font-extrabold uppercase text-[#002F6C]">Day License ({{ $discipline }})</span>
                    </div>
                    <dl class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-x-[1.67cqw] gap-y-[0.83cqw] text-[2.29cqw] leading-snug">
                        @foreach ($details as $label => [$value, $tone])
                            <dt class="font-medium text-[#475569]">{{ $label }}</dt>
                            <dd class="break-words uppercase {{ $tone }}">{{ $value }}</dd>
                        @endforeach
                    </dl>
                </div>
            </div>
        </div>

        {{-- Back --}}
        <div class="ms-flip-face ms-flip-back flex flex-col" data-card-face="back">
            <div class="border-b-[0.83cqw] border-[#FFD400] bg-[#002F6C] px-[4.17cqw] pb-[1.67cqw] pt-[2.08cqw] text-center">
                <h3 class="text-[3.75cqw] font-extrabold uppercase leading-none tracking-widest text-white">Restrictions</h3>
            </div>

            <div class="flex items-center justify-between gap-[3.33cqw] border-b border-[#CBD5E1] bg-white px-[4.17cqw] py-[2.08cqw]">
                <div class="min-w-0">
                    <p class="text-[1.98cqw] font-bold uppercase tracking-wider text-[#475569]">Discipline</p>
                    <p class="truncate text-[2.5cqw] font-extrabold uppercase tracking-wide text-[#002F6C]">{{ $discipline }}</p>
                </div>
                <div class="flex shrink-0 flex-col items-end">
                    <p class="text-[1.98cqw] font-bold uppercase tracking-wider text-[#475569]">Validity</p>
                    <p class="flex items-center gap-[1.67cqw] text-[2.5cqw]">
                        <span class="font-extrabold uppercase text-[#002F6C]">{{ $round }}</span>
                        <span class="text-[#CBD5E1]" aria-hidden="true">|</span>
                        <span class="ms-card-mono font-bold uppercase text-[#0F172A]">{{ $raceDate }}</span>
                    </p>
                </div>
            </div>

            <div class="space-y-[1.25cqw] px-[4.17cqw] py-[1.67cqw] text-[2.08cqw] leading-snug text-[#0F172A]">
                <p>To be valid this digital license shall be verified by the holder who hereby acknowledges his/her acquaintance with the Competition Rules of the Federation Internationale de l'Automobile and undertakes to respect them. This single-event day license is not transferable and may be withdrawn at any time by the Automobile Association Philippines.</p>
                <p>Possession of this digital credential is essential before participating in any scheduled {{ mb_strtolower($discipline) }} run or tech inspection governed by the AAP Motorsports Committee. Any competitor suspended shall immediately forfeit active trackside clearance.</p>
            </div>

            <div class="mt-auto flex items-end justify-between gap-[4cqw] px-[4.17cqw] pb-[2.5cqw]">
                <div class="flex flex-1 justify-center">
                    <div class="flex w-[48cqw] flex-col items-center text-center">
                        <span class="ms-card-sign -mb-[0.4cqw] text-[5cqw] leading-none text-[#002F6C]">{{ $chairmanSignature }}</span>
                        <div class="w-full border-t border-[#0F172A] pt-[0.83cqw]">
                            <p class="text-[2.29cqw] font-extrabold uppercase leading-tight text-[#0F172A]">{{ $chairmanName }}</p>
                            <p class="text-[2.08cqw] font-medium text-[#475569]">{{ $chairmanTitle }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col items-center gap-[0.6cqw]">
                    <div class="relative aspect-square w-[15cqw] rounded-[1cqw] bg-white p-[0.6cqw] ring-1 ring-[#CBD5E1]">
                        {{-- After race day the QR is blurred and stamped, so a screenshot can't pass for a live license. --}}
                        <div @class(['h-full w-full', 'blur-[0.5cqw] grayscale opacity-50' => $expired])>
                            @if (isset($qr))
                                {{ $qr }}
                            @else
                                <div class="flex h-full w-full items-center justify-center rounded-[0.6cqw] bg-slate-50 text-slate-300">
                                    <i class="fa-solid fa-qrcode text-[9cqw]"></i>
                                </div>
                            @endif
                        </div>
                        @if ($expired)
                            <span data-expired-stamp class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-[20deg] whitespace-nowrap rounded-[0.6cqw] border-[0.42cqw] border-[#DC2626] bg-white/90 px-[1cqw] py-[0.3cqw] text-[2.5cqw] font-extrabold uppercase leading-none tracking-widest text-[#DC2626]">Expired</span>
                        @endif
                    </div>
                    <span @class(['ms-card-mono text-[1.67cqw] font-bold uppercase tracking-wider', 'text-[#DC2626]' => $expired, 'text-[#475569]' => ! $expired])>{{ $expired ? 'Expired' : 'Scan to verify' }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
