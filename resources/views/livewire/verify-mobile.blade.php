@php
    $input = 'w-full h-12 px-3.5 rounded-xl border border-slate-300 bg-white text-base sm:text-sm placeholder:text-slate-400 focus:outline-none focus:border-navy focus:ring-4 focus:ring-navy/10 transition';
    $event = $application->event;
@endphp

<div>
    {{-- Hero --}}
    <section class="hero-race text-white" style="{{ $event->heroStyle() }}">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 pt-7 pb-6 lg:pt-10 lg:pb-10">
            <div class="flex items-center gap-2 text-brand-yellow text-[11px] font-bold tracking-[0.25em] uppercase">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M4 21V4h2v.5C7.5 3.7 9 3.5 10.5 4s3 1.2 4.5 1c1.2-.1 2.4-.5 3.5-1.2L20 3v10l-1 .5c-1.3.7-2.7 1.1-4 1.2-1.6.1-3.1-.5-4.5-1-1.5-.5-3-.7-4.5.1V21H4Z"/></svg>
                Official Race Day Application
            </div>
            <h1 class="mt-2 text-3xl sm:text-4xl lg:text-5xl font-extrabold uppercase leading-[1.05] tracking-tight break-words">{{ $event?->title ?? 'AAP Motorsports' }}</h1>
            <p class="mt-2 text-sm text-slate-300">Reference no. <span class="font-mono font-semibold text-white">{{ $application->reference_no }}</span></p>
        </div>
        <div class="checker h-2.5"></div>
    </section>

    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-6 lg:py-8">
        <x-stepper current="otp" class="mb-5 lg:mb-6" />

        @unless ($mine)
            <section class="mx-auto max-w-lg bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-8 text-center">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-navy text-brand-yellow flex items-center justify-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18h2"/></svg>
                </div>
                <h2 class="mt-4 text-lg font-bold text-navy">Continue on the device you applied from</h2>
                <p class="mt-1 text-sm text-slate-500">For your security, the mobile number can only be verified in the browser where this application was submitted.</p>
            </section>
        @else
            <div class="grid gap-5 lg:gap-6 lg:grid-cols-[minmax(0,1fr)_330px] lg:items-start">
                <section class="mx-auto w-full max-w-xl lg:max-w-none bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-hidden">
                    <div class="px-5 sm:px-8 pt-7 pb-6 text-center">
                        <div class="mx-auto w-14 h-14 rounded-2xl bg-navy text-brand-yellow flex items-center justify-center shadow-sm">
                            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M11 18h2"/></svg>
                        </div>
                        <h2 class="mt-4 text-xl sm:text-2xl font-extrabold text-navy">Verify your mobile number</h2>

                        @if ($changingNumber)
                            <form wire:submit="changeNumber" class="mx-auto mt-4 max-w-sm text-left">
                                <x-field label="New mobile number" name="new_mobile_no" required>
                                    <div @class([
                                        'flex h-12 items-stretch overflow-hidden rounded-xl border bg-white transition focus-within:ring-4 focus-within:ring-navy/10',
                                        'border-red-300' => $errors->has('new_mobile_no'),
                                        'border-slate-300 focus-within:border-navy' => ! $errors->has('new_mobile_no'),
                                    ])>
                                        <span class="flex items-center gap-1.5 border-r border-slate-200 bg-slate-50 px-3 text-sm font-semibold text-slate-700"><span aria-hidden="true">🇵🇭</span> +63</span>
                                        <input id="new_mobile_no" type="tel" inputmode="numeric" wire:model="new_mobile_no" placeholder="917 123 4567" maxlength="13" autofocus
                                            class="min-w-0 flex-1 border-0 bg-transparent px-3 text-base sm:text-sm placeholder:text-slate-400 focus:outline-none focus:ring-0">
                                    </div>
                                </x-field>
                                <div class="mt-3 flex gap-2">
                                    <button type="button" wire:click="cancelChangingNumber" class="h-11 flex-1 rounded-xl border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="changeNumber"
                                        class="h-11 flex-1 rounded-xl bg-navy text-sm font-bold text-white hover:bg-navy/90 disabled:opacity-50">Save &amp; send code</button>
                                </div>
                            </form>
                        @else
                            <p class="mt-1.5 text-sm text-slate-500">
                                Enter the 6-digit code we sent by SMS to
                                <span class="whitespace-nowrap font-bold text-navy">{{ $application->maskedMobile() }}</span>
                            </p>
                            <button type="button" wire:click="startChangingNumber" class="mt-1 text-sm font-semibold text-navy underline decoration-brand-yellow decoration-2 underline-offset-4 hover:text-navy/80">
                                Wrong number? Change it
                            </button>
                        @endif
                    </div>

                    @unless ($changingNumber)
                        <form wire:submit="verify" class="px-5 sm:px-8 pb-7"
                            x-data="{
                                digits: Array(6).fill(''),
                                sync() { $wire.code = this.digits.join(''); },
                                focusAt(i) { this.$refs['d' + i]?.focus(); this.$refs['d' + i]?.select(); },
                                type(i, event) {
                                    const value = event.target.value.replace(/\D/g, '');
                                    if (value.length > 1) { this.fill(value, i); return; }
                                    this.digits[i] = value;
                                    this.sync();
                                    if (value && i < 5) this.focusAt(i + 1);
                                    this.submitIfDone();
                                },
                                back(i, event) {
                                    if (! this.digits[i] && i > 0) { event.preventDefault(); this.digits[i - 1] = ''; this.sync(); this.focusAt(i - 1); }
                                },
                                fill(text, from = 0) {
                                    const value = (text || '').replace(/\D/g, '').slice(0, 6 - from);
                                    [...value].forEach((digit, k) => this.digits[from + k] = digit);
                                    this.sync();
                                    this.focusAt(Math.min(from + value.length, 5));
                                    this.submitIfDone();
                                },
                                submitIfDone() { if (this.digits.every(d => d !== '')) $wire.verify(); },
                                reset() { this.digits = Array(6).fill(''); this.sync(); this.$nextTick(() => this.focusAt(0)); },
                            }"
                            x-init="$nextTick(() => focusAt(0))"
                            @otp-reset.window="reset()">

                            @if ($showPreview)
                                <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-center text-sm text-amber-900">
                                    <span class="font-bold">Dev mode:</span> SMS is off. Your code is
                                    <span class="font-mono text-base font-extrabold tracking-widest">{{ $previewCode }}</span>
                                </div>
                            @endif

                            <div class="flex justify-center gap-2 sm:gap-3" @paste.prevent="fill($event.clipboardData.getData('text'))">
                                @for ($i = 0; $i < 6; $i++)
                                    <input x-ref="d{{ $i }}" x-model="digits[{{ $i }}]" @input="type({{ $i }}, $event)" @keydown.backspace="back({{ $i }}, $event)"
                                        @keydown.arrow-left.prevent="focusAt({{ max(0, $i - 1) }})" @keydown.arrow-right.prevent="focusAt({{ min(5, $i + 1) }})"
                                        type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6"
                                        autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" aria-label="Digit {{ $i + 1 }}"
                                        @class([
                                            'h-14 w-11 sm:h-16 sm:w-14 rounded-xl border-2 bg-white text-center text-2xl font-extrabold text-navy caret-brand-yellow transition focus:outline-none focus:ring-4',
                                            'border-red-300 focus:border-red-400 focus:ring-red-100' => $errors->has('code'),
                                            'border-slate-300 focus:border-navy focus:ring-navy/10' => ! $errors->has('code'),
                                        ])>
                                @endfor
                            </div>

                            <div class="mt-3 min-h-5 text-center text-sm">
                                @error('code')
                                    <p class="font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                @error('send')
                                    <p class="font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                @if (! $errors->any() && $notice)
                                    <p class="text-emerald-700">{{ $notice }}</p>
                                @endif
                            </div>

                            {{-- Timers: the code's expiry and when a new one may be requested --}}
                            <div class="mt-4 flex flex-col items-center gap-3 text-sm sm:flex-row sm:justify-between"
                                wire:key="timers-{{ $expiresAt }}-{{ $cooldown }}"
                                x-data="{
                                    expiresIn: {{ $expiresAt ? max(0, $expiresAt - now()->getTimestamp()) : 0 }},
                                    wait: {{ $cooldown }},
                                    timer: null,
                                    clock(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); },
                                    init() { this.timer = setInterval(() => { if (this.expiresIn > 0) this.expiresIn--; if (this.wait > 0) this.wait--; }, 1000); },
                                    destroy() { clearInterval(this.timer); },
                                }">
                                <span class="inline-flex items-center gap-1.5 text-slate-500">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    <span x-show="expiresIn > 0">Code expires in <span class="font-semibold tabular-nums text-navy" x-text="clock(expiresIn)"></span></span>
                                    <span x-show="expiresIn <= 0" x-cloak class="font-semibold text-red-600">Code expired, send a new one</span>
                                </span>
                                <button type="button" wire:click="resend" :disabled="wait > 0" wire:loading.attr="disabled" wire:target="resend"
                                    class="inline-flex items-center gap-1.5 font-semibold text-navy hover:underline disabled:cursor-not-allowed disabled:text-slate-400 disabled:no-underline">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 15.5-6.3L21 8M21 3v5h-5M21 12a9 9 0 0 1-15.5 6.3L3 16M3 21v-5h5"/></svg>
                                    <span x-show="wait > 0">Resend code in <span class="tabular-nums" x-text="clock(wait)"></span></span>
                                    <span x-show="wait <= 0" x-cloak>Resend code</span>
                                </button>
                            </div>

                            <button type="submit" wire:loading.attr="disabled" wire:target="verify"
                                class="group mt-6 w-full h-13 py-3.5 rounded-xl bg-brand-yellow hover:brightness-95 active:brightness-90 disabled:opacity-50 text-navy text-sm font-extrabold tracking-wide uppercase shadow-lg shadow-yellow-500/20 transition inline-flex items-center justify-center gap-2">
                                <svg wire:loading wire:target="verify" class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"></circle><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path></svg>
                                Verify Mobile Number
                                <svg wire:loading.remove wire:target="verify" class="w-5 h-5 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </button>
                            <p class="mt-3 text-center text-xs text-slate-500">Never share this code. AAP will never ask for it by call or chat.</p>
                        </form>
                    @endunless
                </section>

                {{-- Desktop: help --}}
                <aside class="hidden lg:block lg:sticky lg:top-24 space-y-4">
                    <div class="rounded-2xl bg-ink p-5 text-white">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-brand-yellow">Didn't get the code?</h3>
                        <ul class="mt-3 space-y-2.5 text-sm text-slate-300">
                            @foreach ([
                                'Check that '.$application->maskedMobile().' is your number. If not, change it.',
                                'SMS can take up to a minute. Keep this page open.',
                                'Still nothing? Tap "Resend code" once the timer ends.',
                                'Each code works for 10 minutes and 5 tries.',
                            ] as $tip)
                                <li class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 mt-0.5 shrink-0 text-brand-yellow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    <span>{{ $tip }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 text-sm">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Your application</h3>
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Discipline</dt><dd class="text-right font-semibold text-slate-800">{{ $application->discipline_name }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-slate-500">Race date</dt><dd class="text-right font-semibold text-slate-800">{{ $application->race_date->format('M j, Y') }}</dd></div>
                            <div class="flex justify-between gap-3 border-t border-slate-100 pt-2"><dt class="text-slate-500">License fee</dt><dd class="text-right font-extrabold text-navy">₱{{ number_format((float) $application->prize_amount, 2) }}</dd></div>
                        </dl>
                    </div>
                </aside>
            </div>
        @endunless
    </div>
</div>
