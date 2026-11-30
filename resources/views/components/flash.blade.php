@props([
    'type' => 'success',
    'dismissible' => false,
])

@php
    $styles = match ($type) {
        'success' => [
            'bg' => 'bg-green-50',
            'border' => 'border-green-200',
            'text' => 'text-green-800',
            'icon' => '✓',
            'iconColor' => 'text-green-500',
        ],
        'error' => [
            'bg' => 'bg-red-50',
            'border' => 'border-red-200',
            'text' => 'text-red-800',
            'icon' => '✕',
            'iconColor' => 'text-red-500',
        ],
        'info' => [
            'bg' => 'bg-blue-50',
            'border' => 'border-blue-200',
            'text' => 'text-blue-800',
            'icon' => 'ℹ',
            'iconColor' => 'text-blue-500',
        ],
        default => [
            'bg' => 'bg-gray-50',
            'border' => 'border-gray-200',
            'text' => 'text-gray-800',
            'icon' => 'ℹ',
            'iconColor' => 'text-gray-500',
        ],
    };
@endphp

<div
    {{ $attributes->merge(['class' => "rounded-lg border {$styles['bg']} {$styles['border']} {$styles['text']} p-4"]) }}
    x-data="{ show: true }"
    x-show="show"
    x-transition
>
    <div class="flex items-start gap-3">
        <span class="flex-shrink-0 text-lg {{ $styles['iconColor'] }}">{{ $styles['icon'] }}</span>
        <div class="flex-1 text-sm">{{ $slot }}</div>
        @if ($dismissible)
            <button
                x-on:click="show = false"
                type="button"
                class="flex-shrink-0 p-1 rounded-md hover:bg-black/5 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
            >
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        @endif
    </div>
</div>
