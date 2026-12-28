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
    'validFor',
    'birthdate' => null,
    'birthplace' => null,
    'address' => null,
    'photoUrl' => null,
    'logoUrl' => null,
    'fiaLogoUrl' => null,
    'expired' => false,
    'qrSvg' => null,
    'licenseNo' => null,
])

@php
    $logoUrl ??= asset('images/aap-logo-card.png');
    $fiaLogoUrl ??= asset('images/fia-emblem-white.png');

    $middleInitial = filled($middleName) ? mb_substr(trim($middleName), 0, 1).'.' : null;
    $holder = mb_strtoupper(implode(' ', array_filter([trim((string) $givenNames), $middleInitial, trim((string) $lastName)])));
    $fullName = mb_strtoupper(implode(' ', array_filter([trim((string) $givenNames), trim((string) $middleName), trim((string) $lastName)])));
    $initials = mb_substr((string) $givenNames, 0, 1).mb_substr((string) $lastName, 0, 1);
    $upper = fn ($value) => filled($value) ? mb_strtoupper(trim($value)) : '—';

    // Long text shrinks, then wraps, so it is never cut off. Sized by length here rather than measured
    // in the browser, so the saved image matches the screen. Tiers: max characters => classes.
    $fit = function (string $text, array $tiers): string {
        foreach ($tiers as $max => $classes) {
            if (mb_strlen($text) <= $max) {
                return $classes;
            }
        }

        return end($tiers);
    };
    $halfWidth = [18 => 'text-[1.85cqw]', 23 => 'text-[1.5cqw]', PHP_INT_MAX => 'text-[1.35cqw] line-clamp-2'];
    $fullWidth = [38 => 'text-[1.85cqw]', 76 => 'text-[1.55cqw] line-clamp-2', 105 => 'text-[1.35cqw] line-clamp-2', PHP_INT_MAX => 'text-[1.2cqw] line-clamp-3'];

    $holderSize = $fit($holder, [17 => 'text-[4.4cqw]', 21 => 'text-[3.6cqw]', 25 => 'text-[3cqw]', PHP_INT_MAX => 'text-[2.5cqw] line-clamp-2']);
    $signatureSize = $fit($fullName, [26 => 'text-[2.3cqw]', 34 => 'text-[1.8cqw]', 70 => 'text-[1.6cqw] line-clamp-2', PHP_INT_MAX => 'text-[1.4cqw] line-clamp-3']);
    $details = collect([
        ['Assumed Name', $upper($nickname), 'col-span-2', $fullWidth],
        ['Date of Birth', $upper($birthdate), '', $halfWidth],
        ['Place of Birth', $upper($birthplace), '', $halfWidth],
        ['Address', $upper($address), 'col-span-2', $fullWidth],
    ])->map(fn ($row) => [$row[0], $row[1], $row[2], $fit($row[1], $row[3])]);
    $eventRow = [
        ['Discipline', $upper($discipline), 'text-[#111827]'],
        ['Valid For', $upper($validFor), 'text-[#17398C]'],
    ];
@endphp

@once
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900;1,300;1,400;1,500;1,800;1,900&display=swap">
@endonce

<div {{ $attributes->class('ms-flip select-none') }}>
    <div class="ms-flip-inner" data-flip-inner>
        {{-- Front --}}
        <div class="ms-flip-face" data-card-face="front">
            <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 63.08" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="81.3,18.5 100,6.4 100,52.2 92.8,52.2" fill="#ECEFF6" />
                <polygon points="84,20.6 100,8.6 100,52.2 94.6,52.2" fill="#D9DFEC" />
                <polygon points="86.4,23.6 100,10.4 100,52.2 96.4,52.2" fill="#C3CCE0" />
                <polygon points="100,12 88.6,27.6 98,52.2 100,52.2" fill="#17398C" />
            </svg>

            <div class="absolute left-[5cqw] top-[3.6cqw] flex items-center gap-[1.6cqw]">
                <img src="{{ $logoUrl }}" alt="AAP" class="h-[9cqw] w-auto shrink-0 object-contain" draggable="false">
                <p class="text-[4.1cqw] font-black uppercase italic leading-[1.05] tracking-tight text-[#111827]">
                    Automobile Association<br>Philippines
                </p>
            </div>

            @if ($expired)
                <span data-expired-stamp class="absolute right-[3cqw] top-[2.2cqw] inline-flex items-center gap-[0.6cqw] rounded-full bg-[#DC2626] px-[1.6cqw] py-[0.5cqw] text-[1.8cqw] font-extrabold uppercase leading-none tracking-wider text-white">
                    <svg class="h-[1.9cqw] w-[1.9cqw]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> Expired
                </span>
            @endif

            <div class="absolute left-[5cqw] top-[17.9cqw] h-[28.7cqw] w-[24.9cqw] overflow-hidden border-[0.12cqw] border-[#374151] bg-white">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="Photo of {{ $givenNames }} {{ $lastName }}" class="h-full w-full object-cover" draggable="false">
                @else
                    <span class="flex h-full w-full items-center justify-center text-[8cqw] font-extrabold text-[#D1D5DB]">{{ $initials }}</span>
                @endif
            </div>

            @if (filled($licenseNo))
                <div data-license-no class="absolute left-[5cqw] top-[47.3cqw] w-[24.9cqw] text-center leading-none">
                    <p class="text-[1.5cqw] font-medium uppercase italic text-[#6B7280]">License No.</p>
                    <p class="mt-[0.4cqw] whitespace-nowrap text-[1.9cqw] font-bold text-[#111827]">{{ $licenseNo }}</p>
                </div>
            @endif

            <div class="absolute left-[31.6cqw] right-[20cqw] top-[17.8cqw]">
                <p class="text-[1.95cqw] font-medium uppercase italic leading-none text-[#111827]">Issued to</p>
                <p class="mt-[0.5cqw] break-words {{ $holderSize }} font-bold uppercase leading-[1.05] text-[#111827]">{{ $holder }}</p>

                <dl class="mt-[1.3cqw] grid grid-cols-2 gap-x-[1.6cqw] gap-y-[1.1cqw]">
                    @foreach ($details as [$label, $value, $span, $size])
                        <div class="{{ $span }} min-w-0">
                            <dt class="text-[1.95cqw] font-medium uppercase italic leading-none text-[#111827]">{{ $label }}</dt>
                            <dd class="mt-[0.4cqw] break-words {{ $size }} font-bold uppercase leading-tight text-[#111827]">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="mt-[1.1cqw] flex items-end gap-[1.6cqw] border-t-[0.12cqw] border-[#E5E7EB] pt-[0.6cqw]">
                    <dl class="grid min-w-0 flex-1 grid-cols-2 gap-x-[1.6cqw]">
                        @foreach ($eventRow as [$label, $value, $color])
                            <div class="min-w-0">
                                <dt class="text-[1.95cqw] font-medium uppercase italic leading-none text-[#6B7280]">{{ $label }}</dt>
                                <dd class="mt-[0.4cqw] break-words {{ $fit($value, $halfWidth) }} font-bold uppercase leading-tight {{ $color }}">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    @if ($qrSvg)
                        <div data-gate-qr class="w-[6.5cqw] shrink-0 rounded-[0.5cqw] border-[0.12cqw] border-[#E5E7EB] bg-white p-[0.35cqw] [&>svg]:block [&>svg]:h-auto [&>svg]:w-full"
                            role="img" aria-label="Gate check QR">{!! $qrSvg !!}</div>
                    @endif
                </div>
            </div>

            <div class="absolute inset-x-0 bottom-0 h-[10.9cqw] overflow-hidden bg-[#17398C] text-white">
                <div class="absolute left-[5cqw] top-1/2 -translate-y-1/2 leading-none">
                    <p class="text-[1.85cqw] font-bold uppercase">Motorsport</p>
                    <p class="mt-[0.4cqw] text-[4.3cqw] font-black uppercase italic tracking-tight">Day License</p>
                </div>

                <div class="absolute inset-y-0 left-[73cqw] flex gap-[1.6cqw]" aria-hidden="true">
                    <span class="h-full w-[1.3cqw] -skew-x-[24deg] bg-[#FFD400]"></span>
                    <span class="h-full w-[1.3cqw] -skew-x-[24deg] bg-[#FFD400]"></span>
                </div>

                <img src="{{ $fiaLogoUrl }}" alt="FIA" class="absolute right-[6.4cqw] top-1/2 h-[8.4cqw] w-auto -translate-y-1/2 object-contain" draggable="false">
            </div>
        </div>

        {{-- Back --}}
        <div class="ms-flip-face ms-flip-back" data-card-face="back">
            <svg class="pointer-events-none absolute inset-0 h-full w-full" viewBox="0 0 100 63.08" preserveAspectRatio="none" aria-hidden="true">
                <polygon points="64.3,45.8 100,36.3 100,63.08 62.4,63.08" fill="#ECEFF6" />
                <polygon points="63.4,51.5 100,40.6 100,63.08 62.8,63.08" fill="#D9DFEC" />
                <polygon points="62.6,57.5 98,44.2 100,44.6 100,63.08 63,63.08" fill="#C3CCE0" />
                <polygon points="63,63.08 96.7,43.9 100,45.6 100,63.08" fill="#17398C" />
            </svg>

            <div class="absolute inset-x-[4.5cqw] top-[11.2cqw] text-center">
                <h3 class="text-[4.7cqw] font-extrabold uppercase leading-none tracking-tight text-[#111827]">Acknowledgement of Risk</h3>
                <p class="mt-[1.4cqw] text-[1.93cqw] font-medium uppercase italic leading-[1.23] text-[#111827]">
                    Motorsport and high-performance driving are inherently dangerous and carry significant risks of injury, permanent disability, death, or property damage to competitors, crew, and spectators. By applying for or holding this licence, I voluntarily accept these risks including collisions, mechanical failure, loss of control, weather or track hazards, and the actions of others—and participate at my own risk.
                </p>
            </div>

            <div class="absolute left-1/2 top-[41.3cqw] w-[38.2cqw] -translate-x-1/2 border-t-[0.25cqw] border-[#111827] text-center">
                <p class="absolute inset-x-0 bottom-full break-words px-[1cqw] pb-[0.8cqw] {{ $signatureSize }} font-bold uppercase leading-[1.1] text-[#111827]">{{ $fullName }}</p>
                <p class="pt-[1.2cqw] text-[1.85cqw] uppercase italic leading-none text-[#111827]">Name of License Holder</p>
            </div>
        </div>
    </div>
</div>
