@props(['active' => false])

@php
    $classes = ($active ?? false)
        ? 'block px-4 py-2 text-sm font-semibold text-white bg-slate-900 rounded-lg shadow-inner'
        : 'block px-4 py-2 text-sm font-medium text-slate-300 transition duration-150 ease-in-out rounded-lg hover:bg-slate-700 hover:text-white';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    <div class="flex items-center">
        {{ $slot }}
    </div>
</a>