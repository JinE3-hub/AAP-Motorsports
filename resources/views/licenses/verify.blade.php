@php
    $clock = 'M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z';
    [$headline, $pill, $detail, $strip, $iconTone, $text, $pillTone, $icon] = [
        'valid' => ['Valid today', 'Admit', 'Valid for today\'s race, '.$application->race_date->format('D, M d, Y').'.',
            'bg-emerald-50 border-emerald-200', 'bg-emerald-600', 'text-emerald-900', 'border-emerald-300 text-emerald-800', 'M20 6 9 17l-5-5'],
        'upcoming' => ['Not valid today', 'Hold entry', 'This Day License is valid only on <strong>'.e($application->race_date->format('l, M d, Y')).'</strong>.',
            'bg-amber-50 border-amber-200', 'bg-amber-500', 'text-amber-900', 'border-amber-300 text-amber-800', $clock],
        'expired' => ['Expired', 'Do not admit', 'This license was only for <strong>'.e($application->race_date->format('l, M d, Y')).'</strong>. That race day has passed.',
            'bg-red-50 border-red-200', 'bg-red-600', 'text-red-900', 'border-red-300 text-red-800', $clock],
        'invalid' => ['Invalid license', 'Do not admit', 'This license was cancelled or its event was removed. Refer the driver to the AAP officials.',
            'bg-red-50 border-red-200', 'bg-red-600', 'text-red-900', 'border-red-300 text-red-800', 'M18 6 6 18M6 6l12 12'],
    ][$state];
@endphp

<x-layouts.app :title="'License check · '.$application->license_no">
    <section class="hero-race text-white border-b-4 border-brand-yellow" style="{{ $event?->heroStyle() }}">
        <div class="mx-auto max-w-3xl px-4 pt-6 pb-20 sm:pt-8 sm:pb-24 flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-[0.2em] text-white/70">QR Credential Scan</div>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold tracking-tight">Day License Gate Check</h1>
            </div>
            <div class="hidden sm:block rounded-xl border border-white/15 bg-ink/60 px-4 py-2 text-right">
                <div class="text-[10px] font-bold uppercase tracking-wider text-white/60">Checked</div>
                <div class="font-mono text-sm font-bold">{{ $checkedAt->format('M d, Y · g:i A') }}</div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-3xl px-4 -mt-16 sm:-mt-20 pb-8">
        <section class="overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-slate-200">
            <div class="flex items-center gap-4 border-b p-4 sm:p-5 {{ $strip }}">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-white {{ $iconTone }}">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
                </span>
                <div class="min-w-0 flex-1 {{ $text }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-extrabold uppercase tracking-tight">{{ $headline }}</h2>
                        <span class="rounded-full border bg-white px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider {{ $pillTone }}">{{ $pill }}</span>
                    </div>
                    <p class="mt-0.5 text-sm">{!! $detail !!}</p>
                </div>
                <div class="hidden sm:block shrink-0 rounded-xl border border-slate-200 bg-white px-4 py-2 text-center">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">License No.</div>
                    <div class="font-mono text-lg font-bold text-navy">{{ $application->license_no }}</div>
                </div>
            </div>

            <div class="flex items-center gap-4 p-4 sm:p-6">
                <img src="{{ route('licenses.photo', $application->license_token) }}" alt="ID photo of {{ $application->fullName() }}"
                    class="h-24 w-24 sm:h-28 sm:w-28 shrink-0 rounded-2xl object-cover bg-slate-100 ring-1 ring-slate-200">
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Driver</div>
                        <span class="sm:hidden rounded-md bg-navy px-2 py-0.5 font-mono text-xs font-bold text-brand-yellow">#{{ $application->license_no }}</span>
                    </div>
                    <div class="text-xl sm:text-2xl font-extrabold uppercase leading-tight text-navy break-words">{{ $application->fullName() }}</div>
                    @if ($application->nickname)
                        <div class="text-sm text-slate-500">Racing name: <span class="font-semibold text-slate-700">“{{ $application->nickname }}”</span></div>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 px-4 pb-4 sm:px-6 sm:pb-6 text-sm">
                @foreach ([
                    'Event' => $event?->title ?? '—',
                    'Discipline' => $application->discipline_name,
                    'Round' => $application->round,
                    'Race date' => $application->race_date->format('D, M d, Y'),
                ] as $label => $value)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                        <dd class="mt-0.5 font-bold text-navy break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="border-t border-slate-100 bg-slate-50 px-4 py-3 sm:px-6 text-center sm:text-left">
                <p class="text-xs font-semibold text-navy">Match the photo to the driver's valid ID before admitting.</p>
                <p class="sm:hidden mt-0.5 font-mono text-[11px] text-slate-500">Checked {{ $checkedAt->format('M d, Y · g:i A') }}</p>
            </div>
        </section>
    </div>
</x-layouts.app>
