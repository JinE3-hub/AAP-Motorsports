@php
    [$headline, $detail, $tone, $icon] = [
        'valid' => ['Valid today', 'This Day License is good for today\'s race.', 'bg-emerald-600', 'M20 6 9 17l-5-5'],
        'upcoming' => ['Not today', 'Valid only on '.$application->race_date->format('l, M d, Y').'.', 'bg-amber-500', 'M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'expired' => ['Expired', 'This license was for '.$application->race_date->format('l, M d, Y').'.', 'bg-slate-600', 'M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        'invalid' => ['Not valid', 'Do not admit. This license is no longer valid.', 'bg-red-600', 'M18 6 6 18M6 6l12 12'],
    ][$state];
@endphp

<x-layouts.app :title="'License check · '.$application->license_no">
    <section class="{{ $tone }} text-white">
        <div class="mx-auto max-w-lg px-4 py-8 text-center">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/20">
                <svg class="h-9 w-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
            </span>
            <div class="mt-3 text-[11px] font-bold tracking-[0.25em] text-white/80">DAY LICENSE CHECK</div>
            <h1 class="text-4xl font-extrabold uppercase tracking-tight">{{ $headline }}</h1>
            <p class="mt-1 text-sm text-white/90">{{ $detail }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-lg px-4 py-6 space-y-4">
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="flex items-center gap-4 p-5">
                <img src="{{ route('licenses.photo', $application->license_token) }}" alt="ID photo of {{ $application->fullName() }}"
                    class="h-24 w-24 shrink-0 rounded-2xl object-cover bg-slate-100 ring-1 ring-slate-200">
                <div class="min-w-0">
                    <div class="text-xl font-extrabold leading-tight text-navy break-words">{{ $application->fullName() }}</div>
                    @if ($application->nickname)
                        <div class="text-sm text-slate-500">“{{ $application->nickname }}”</div>
                    @endif
                    <div class="mt-1 font-mono text-sm font-bold text-slate-700">{{ $application->license_no }}</div>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-px border-t border-slate-100 bg-slate-100 text-sm">
                @foreach ([
                    'Event' => $event?->title ?? '—',
                    'Discipline' => $application->discipline_name,
                    'Round' => $application->round,
                    'Race date' => $application->race_date->format('D, M d, Y'),
                ] as $label => $value)
                    <div class="bg-white px-5 py-3 {{ $label === 'Event' ? 'col-span-2' : '' }}">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-bold text-navy break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <p class="text-center text-xs text-slate-500">
            Match the photo to the racer's ID. Checked {{ $checkedAt->format('M d, Y · g:i A') }}.
        </p>
    </div>
</x-layouts.app>
