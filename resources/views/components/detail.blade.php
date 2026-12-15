@props(['label', 'inline' => false])

<div {{ $attributes->merge(['class' => $inline ? 'flex items-start justify-between gap-4' : '']) }}>
    <dt class="text-sm text-slate-500">{{ $label }}</dt>
    <dd class="{{ $inline ? 'text-right' : 'mt-1' }} text-sm font-medium text-slate-900">{{ $slot }}</dd>
</div>
