<x-layouts.app :title="'Application received · AAP Motorsports'">
    <section class="hero-race text-white" style="{{ $application->event?->heroStyle() }}">
        <div class="mx-auto max-w-2xl px-4 pt-7 pb-8">
            <div class="flex items-center gap-3">
                <span class="w-11 h-11 shrink-0 rounded-full bg-emerald-400 text-navy flex items-center justify-center">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <div>
                    <div class="text-brand-yellow text-[11px] font-bold tracking-[0.25em]">APPLICATION RECEIVED</div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold uppercase leading-tight">You're on the grid!</h1>
                </div>
            </div>
            <p class="mt-3 text-sm text-indigo-100/80">Keep your reference number. You'll need it for the next steps.</p>
        </div>
        <div class="checker h-3"></div>
    </section>

    <div class="mx-auto max-w-2xl px-4 py-6 space-y-5">
        @php
            $verified = $application->status !== \App\Models\MotorsportApplication::STATUS_PENDING_OTP;
            $licensed = $application->isLicensed();
            $paying = $verified && ! $licensed && config('services.motorsports.payment_enabled');
            $step = ! $verified ? 'otp' : ($paying ? 'payment' : 'license');
        @endphp
        <x-stepper :current="$step" />

        @if ($verified)
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                </span>
                <div class="text-sm">
                    <div class="font-bold text-emerald-800">Mobile number verified</div>
                    <div class="text-emerald-700">{{ $application->maskedMobile() }}</div>
                </div>
            </div>
        @endif

        <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
            <div class="p-5 text-center">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Reference no.</div>
                <div class="mt-2 inline-flex items-center rounded-xl border-2 border-dashed border-navy/30 bg-indigo-50/60 px-5 py-3">
                    <span class="font-mono text-2xl sm:text-3xl font-extrabold tracking-wider text-navy">{{ $application->reference_no }}</span>
                </div>
            </div>

            <div class="relative">
                <div class="absolute -left-3 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-100 ring-1 ring-slate-200"></div>
                <div class="absolute -right-3 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-100 ring-1 ring-slate-200"></div>
                <div class="mx-5 border-t-2 border-dashed border-slate-200"></div>
            </div>

            <dl class="p-5 grid grid-cols-2 gap-3 text-sm">
                <div class="col-span-2">
                    <dt class="text-xs text-slate-500">Event</dt>
                    <dd class="font-bold text-navy uppercase">{{ $application->event?->title }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Discipline</dt>
                    <dd class="font-semibold text-slate-800">{{ $application->discipline_name }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Fee</dt>
                    <dd class="font-semibold text-slate-800">₱{{ number_format((float) $application->prize_amount, 2) }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Round</dt>
                    <dd class="font-semibold text-slate-800">{{ $application->round }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Race date</dt>
                    <dd class="font-semibold text-slate-800">{{ $application->race_date->format('M d, Y') }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl bg-navy text-white p-5 flex items-start gap-4">
            <span class="w-10 h-10 shrink-0 rounded-xl bg-brand-yellow text-navy flex items-center justify-center">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18h2"/></svg>
            </span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-bold">
                        @if ($licensed)
                            Your Day License is ready
                        @elseif ($paying)
                            Next: pay the license fee
                        @elseif ($verified)
                            Next: get your Day License
                        @else
                            Next: verify your mobile number
                        @endif
                    </h2>
                    @if ($paying)
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-white/15 text-brand-yellow">Coming soon</span>
                    @endif
                </div>
                <p class="mt-1 text-sm text-indigo-100/80">
                    @if ($licensed)
                        We sent the link to {{ $application->maskedEmail() }}. Open it to show your license and its QR code at the gate.
                    @elseif ($paying)
                        Pay ₱{{ number_format((float) $application->prize_amount, 2) }} by GCash, Maya or card, then receive your e-license by email.
                    @elseif ($verified)
                        Open this application on the device you applied from to get your license.
                    @else
                        Open this application on the device you applied from to enter the code we sent by SMS.
                    @endif
                </p>
            </div>
        </section>
    </div>
</x-layouts.app>
