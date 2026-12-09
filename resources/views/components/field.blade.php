@props(['label', 'name', 'required' => false, 'hint' => null])

<div {{ $attributes->class(['min-w-0']) }}>
    <label for="{{ $name }}" class="flex items-baseline gap-1 text-xs font-semibold uppercase tracking-wide text-slate-600 mb-1.5">
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @else
            <span class="text-[11px] font-normal normal-case tracking-normal text-slate-400">(optional)</span>
        @endif
    </label>
    {{ $slot }}
    @error($name)
        <p class="mt-1.5 flex items-start gap-1 text-xs text-red-600">
            <svg class="w-3.5 h-3.5 mt-px shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v5M12 16.5v.01"/></svg>
            <span>{{ $message }}</span>
        </p>
    @else
        @if ($hint)
            <p class="mt-1.5 text-xs text-slate-400">{{ $hint }}</p>
        @endif
    @enderror
</div>
