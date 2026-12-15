@props(['label' => null, 'for' => null, 'hint' => null, 'wajib' => false])

<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    @if ($label)
        <label for="{{ $for }}" class="mb-1 block text-sm font-medium text-slate-700">
            {{ $label }}@if ($wajib)<span class="text-rose-600"> *</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
