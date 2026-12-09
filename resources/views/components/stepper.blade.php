@props(['current' => 'details'])

@php
    // Payment is left out while it is switched off, so the numbers stay right either way.
    $keys = array_values(array_filter(
        ['details', 'otp', config('services.motorsports.payment_enabled') ? 'payment' : null, 'license']
    ));
    $labels = ['details' => 'Applicant Details', 'otp' => 'Mobile OTP', 'payment' => 'Payment', 'license' => 'e-License Pass'];
    $steps = [];
    foreach ($keys as $index => $key) {
        $steps[$index + 1] = $labels[$key];
    }
    $current = array_search($current, $keys, true) + 1;
@endphp

<nav {{ $attributes->class(['rounded-xl bg-white px-4 sm:px-5 py-3 sm:py-4 shadow-sm ring-1 ring-slate-200']) }} aria-label="Application progress">
    {{-- Phone: current step with progress dashes --}}
    <div class="flex items-center justify-between gap-3 sm:hidden">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 shrink-0 rounded-full bg-brand-yellow text-navy text-sm font-bold flex items-center justify-center ring-4 ring-brand-yellow/25">{{ $current }}</span>
            <span class="leading-tight min-w-0">
                <span class="block text-[10px] font-bold tracking-widest uppercase text-slate-500">Step {{ $current }} of {{ count($steps) }}</span>
                <span class="block text-sm font-semibold text-navy truncate" aria-current="step">{{ $steps[$current] }}</span>
            </span>
        </div>
        <div class="flex gap-1 shrink-0">
            @foreach ($steps as $number => $label)
                <span @class(['h-1.5 w-5 rounded-full', 'bg-brand-yellow' => $number <= $current, 'bg-slate-200' => $number > $current])></span>
            @endforeach
        </div>
    </div>

    {{-- Tablet and desktop: every step, joined by lines --}}
    <ol class="hidden sm:flex items-center gap-3 lg:gap-4">
        @foreach ($steps as $number => $label)
            @php $state = $number < $current ? 'done' : ($number === $current ? 'current' : 'next'); @endphp
            <li class="flex items-center gap-2 lg:gap-3 {{ $loop->last ? '' : 'flex-1' }}" @if ($state === 'current') aria-current="step" @endif>
                <span @class([
                    'w-8 h-8 lg:w-9 lg:h-9 shrink-0 rounded-full flex items-center justify-center text-sm font-bold',
                    'bg-navy text-white' => $state === 'done',
                    'bg-brand-yellow text-navy ring-4 ring-brand-yellow/25' => $state === 'current',
                    'bg-white text-slate-400 ring-1 ring-slate-300' => $state === 'next',
                ])>
                    @if ($state === 'done')
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                    @else
                        {{ $number }}
                    @endif
                </span>
                <span class="leading-tight whitespace-nowrap">
                    <span @class(['block text-[10px] font-bold tracking-widest uppercase', 'text-slate-500' => $state !== 'next', 'text-slate-400' => $state === 'next'])>Step {{ $number }}</span>
                    <span @class(['block text-xs lg:text-sm font-semibold', 'text-navy' => $state !== 'next', 'text-slate-400' => $state === 'next'])>{{ $label }}</span>
                </span>
                @unless ($loop->last)
                    <span @class(['h-0.5 flex-1 rounded-full', 'bg-brand-yellow' => $state !== 'next', 'bg-slate-200' => $state === 'next'])></span>
                @endunless
            </li>
        @endforeach
    </ol>
</nav>
