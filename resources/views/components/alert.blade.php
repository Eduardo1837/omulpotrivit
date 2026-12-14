@props([
    'type' => 'success',
    'message' => null,
])

@php
    $styles = match ($type) {
        'error' => 'bg-rose-50 border-rose-200 text-rose-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
        'info' => 'bg-indigo-50 border-indigo-200 text-indigo-800',
        default => 'bg-emerald-50 border-emerald-200 text-emerald-800',
    };
@endphp

@if($message || !$slot->isEmpty())
    <div {{ $attributes->merge(['class' => "mb-6 border px-4 py-3 rounded-xl text-sm font-medium {$styles}"]) }} role="alert">
        {{ $message ?? $slot }}
    </div>
@endif
