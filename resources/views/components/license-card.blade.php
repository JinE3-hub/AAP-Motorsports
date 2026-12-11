{{--
    The Day License as a card that turns over: front (racer) and back (acknowledgement of risk).
    Mobility X keeps a copy at components/motorsports/license-card.blade.php; change both together.
    Sizes are in cqw (percent of the card's width), so the card scales as one piece on any screen.
--}}
@props([
    'lastName',
    'givenNames',
    'middleName' => null,
    'nickname' => null,
    'discipline',
    'round',
    'raceDate',
    'birthdate' => null,
    'birthplace' => null,
    'address' => null,
    'photoUrl' => null,
    'logoUrl' => null,
    'fiaLogoUrl' => null,
    'expired' => false,
])

@php
    $logoUrl ??= asset('images/aap-logo-card.png');
    $fiaLogoUrl ??= asset('images/fia-emblem-white.png');

    $middleInitial = filled($middleName) ? mb_substr(trim($middleName), 0, 1).'.' : null;
    $holder = mb_strtoupper(implode(' ', array_filter([trim((string) $givenNames), $middleInitial, trim((string) $lastName)])));
    $fullName = mb_strtoupper(implode(' ', array_filter([trim((string) $givenNames), trim((string) $middleName), trim((string) $lastName)])));
    $initials = mb_substr((string) $givenNames, 0, 1).mb_substr((string) $lastName, 0, 1);
    $upper = fn ($value) => filled($value) ? mb_strtoupper(trim($value)) : '—';

    // Long text shrinks, then wraps to two lines, so it is never cut off. Sized by length here rather
    // than measured in the browser, so the saved image matches the screen. Tiers: max characters => classes.
    $fit = function (string $text, array $tiers): string {
        foreach ($tiers as $max => $classes) {
            if (mb_strlen($text) <= $max) {
                return $classes;
            }
        }

        return end($tiers);
    };
    $halfWidth = [19 => 'text-[1.85cqw]', 24 => 'text-[1.5cqw]', PHP_INT_MAX => 'text-[1.4cqw] line-clamp-2'];
    $fullWidth = [40 => 'text-[1.85cqw]', 80 => 'text-[1.6cqw] line-clamp-2', 110 => 'text-[1.4cqw] line-clamp-2', PHP_INT_MAX => 'text-[1.25cqw] line-clamp-3'];

    $holderSize = $fit($holder, [17 => 'text-[4.6cqw]', 21 => 'text-[3.8cqw]', 25 => 'text-[3.2cqw]', PHP_INT_MAX => 'text-[2.7cqw] line-clamp-2']);
    $validity = mb_strtoupper(trim($raceDate.' · '.$round, ' ·'));
    $validitySize = $fit($validity, [24 => 'text-[1.8cqw]', 30 => 'text-[1.5cqw]', PHP_INT_MAX => 'text-[1.3cqw] line-clamp-2']);
    $signatureSize = $fit($fullName, [26 => 'text-[2.3cqw]', 34 => 'text-[1.8cqw]', 70 => 'text-[1.6cqw] line-clamp-2', PHP_INT_MAX => 'text-[1.4cqw] line-clamp-3']);
    $details = collect([
        ['License Type', 'DRIVER', '', $halfWidth],
        ['Discipline', $upper($discipline), '', $halfWidth],
        ['Place of Birth', $upper($birthplace), '', $halfWidth],
        ['Date of Birth', $upper($birthdate), '', $halfWidth],
        ['Assumed Name', $upper($nickname), 'col-span-2', $fullWidth],
        ['Address', $upper($address), 'col-span-2', $fullWidth],
    ])->map(fn ($row) => [$row[0], $row[1], $row[2], $fit($row[1], $row[3])]);
@endphp

@once
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,300;1,400;1,800;1,900&display=swap">
@endonce

<div {{ $attributes->class('ms-flip select-none') }}>
    <div class="ms-flip-inner" data-flip-inner role="button" tabindex="0" aria-label="Day License card. Press to turn it over.">
        {{-- Front --}}
        <div class="ms-flip-face" data-card-face="front">
            <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 63.08" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="78,20 100,6 100,53 90,53" fill="#E6EBF5" />
                <polygon points="84,22 100,10 100,53 95,53 88,33" fill="#C9D3EA" />
                <polygon points="100,12 89,31 98.5,53 100,53" fill="#1E3F94" />
            </svg>

            <div class="absolute left-[3.5cqw] top-[2.6cqw] flex items-center gap-[1.6cqw]">
                <img src="{{ $logoUrl }}" alt="AAP" class="h-[8.5cqw] w-auto shrink-0 object-contain" draggable="false">
                <p class="text-[4.1cqw] font-black uppercase italic leading-[1.05] tracking-tight text-[#111827]">
                    Automobile Association<br>Philippines
                </p>
            </div>

            @if ($expired)
                <span data-expired-stamp class="absolute right-[3cqw] top-[3cqw] inline-flex items-center gap-[0.6cqw] rounded-full bg-[#DC2626] px-[1.6cqw] py-[0.5cqw] text-[1.8cqw] font-extrabold uppercase leading-none tracking-wider text-white">
                    <svg class="h-[1.9cqw] w-[1.9cqw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Expired
                </span>
            @endif

            <div class="absolute left-[3.5cqw] top-[17.5cqw] h-[29.5cqw] w-[24.5cqw] overflow-hidden bg-black">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="Photo of {{ $givenNames }} {{ $lastName }}" class="h-full w-full object-cover" draggable="false">
                @else
                    <span class="flex h-full w-full items-center justify-center text-[8cqw] font-extrabold text-white/30">{{ $initials }}</span>
                @endif
            </div>

            <div class="absolute left-[31cqw] right-[17cqw] top-[16.8cqw]">
                <p class="text-[1.9cqw] font-light uppercase italic leading-none text-[#374151]">Issued to</p>
                <p class="mt-[0.5cqw] break-words {{ $holderSize }} font-bold uppercase leading-[1.05] text-[#111827]">{{ $holder }}</p>

                <dl class="mt-[1.6cqw] grid grid-cols-2 gap-x-[2.5cqw] gap-y-[1.2cqw]">
                    @foreach ($details as [$label, $value, $span, $size])
                        <div class="{{ $span }} min-w-0">
                            <dt class="text-[1.75cqw] font-light uppercase italic leading-none text-[#374151]">{{ $label }}</dt>
                            <dd class="mt-[0.45cqw] break-words {{ $size }} font-bold uppercase leading-tight text-[#111827]">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="absolute inset-x-0 bottom-0 flex h-[10.6cqw] items-center bg-[#17398C] px-[4cqw] text-white">
                <div class="w-[30cqw] shrink-0 leading-none">
                    <p class="text-[1.85cqw] font-bold uppercase">Motorsport</p>
                    <p class="mt-[0.4cqw] text-[4.3cqw] font-black uppercase italic tracking-tight">Day License</p>
                </div>

                <div class="w-[27cqw] shrink-0 leading-none">
                    <p class="text-[1.85cqw] font-bold uppercase">Validity</p>
                    <p class="mt-[0.6cqw] break-words border-b-[0.25cqw] border-white pb-[0.4cqw] {{ $validitySize }} font-semibold uppercase leading-tight">{{ $validity }}</p>
                </div>

                <div class="ml-[3cqw] flex h-full shrink-0 gap-[1.2cqw]" aria-hidden="true">
                    <span class="h-full w-[1.1cqw] -skew-x-[22deg] bg-[#FFD400]"></span>
                    <span class="h-full w-[1.1cqw] -skew-x-[22deg] bg-[#FFD400]"></span>
                </div>

                <img src="{{ $fiaLogoUrl }}" alt="FIA" class="ml-auto h-[7.6cqw] w-auto shrink-0 object-contain" draggable="false">
            </div>
        </div>

        {{-- Back --}}
        <div class="ms-flip-face ms-flip-back" data-card-face="back">
            <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 63.08" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="62,63.08 100,36 100,63.08" fill="#E6EBF5" />
                <polygon points="73,63.08 100,40 100,63.08" fill="#C9D3EA" />
                <polygon points="84,63.08 100,47 100,63.08" fill="#1E3F94" />
            </svg>

            <div class="absolute inset-x-[5cqw] top-[10cqw] text-center">
                <h3 class="text-[4.4cqw] font-extrabold uppercase leading-none tracking-tight text-[#111827]">Acknowledgement of Risk</h3>
                <p class="mt-[2cqw] text-[1.72cqw] uppercase italic leading-[1.4] text-[#1F2937]">
                    Motorsport and high-performance driving are inherently dangerous and carry significant risks of injury, permanent disability, death, or property damage to competitors, crew, and spectators. By applying for or holding this licence, I voluntarily accept these risks including collisions, mechanical failure, loss of control, weather or track hazards, and the actions of others—and participate at my own risk.
                </p>
            </div>

            <div class="absolute left-1/2 top-[38.5cqw] w-[42cqw] -translate-x-1/2 text-center">
                <p class="break-words px-[1cqw] pb-[0.8cqw] {{ $signatureSize }} font-bold uppercase leading-[1.1] text-[#111827]">{{ $fullName }}</p>
                <p class="border-t-[0.25cqw] border-[#111827] pt-[0.9cqw] text-[1.85cqw] uppercase italic leading-none text-[#1F2937]">License Placeholder</p>
            </div>
        </div>
    </div>
</div>
