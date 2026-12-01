@props(['active'])

@php
$isAdmin = Auth::user()?->isAdmin() ?? false;
$activeClasses = $isAdmin
    ? 'border-indigo-500 text-indigo-700 bg-indigo-50 focus:text-indigo-800 focus:bg-indigo-100 focus:border-indigo-700 focus-visible:ring-indigo-500'
    : 'border-emerald-500 text-emerald-700 bg-emerald-50 focus:text-emerald-800 focus:bg-emerald-100 focus:border-emerald-700 focus-visible:ring-emerald-500';
$inactiveFocus = $isAdmin
    ? 'focus-visible:ring-indigo-500'
    : 'focus-visible:ring-emerald-500';

$classes = ($active ?? false)
            ? "block w-full ps-3 pe-4 py-2 border-l-4 {$activeClasses} text-start text-base font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-inset transition duration-150 ease-in-out"
            : "block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-50 hover:border-gray-300 focus:outline-none focus:text-gray-800 focus:bg-gray-50 focus:border-gray-300 focus-visible:ring-2 {$inactiveFocus} focus-visible:ring-inset transition duration-150 ease-in-out";
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
