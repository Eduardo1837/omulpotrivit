@props([
    'variant' => 'gray',
])

@php
    $styles = match ($variant) {
        'amber' => 'bg-amber-100 text-amber-800 border-amber-200',
        'emerald' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'indigo' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
        'rose' => 'bg-rose-100 text-rose-700 border-rose-200',
        'blue' => 'bg-blue-100 text-blue-800 border-blue-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {$styles}"]) }}>
    {{ $slot }}
</span>
