@props(['active'])

@php
$isAdmin = Auth::user()?->isAdmin() ?? false;
$activeAccent = $isAdmin
    ? 'border-indigo-500 text-indigo-950 focus-visible:border-indigo-700 focus-visible:ring-indigo-500'
    : 'border-emerald-500 text-emerald-950 focus-visible:border-emerald-700 focus-visible:ring-emerald-500';
$inactiveFocus = $isAdmin
    ? 'focus-visible:ring-indigo-500'
    : 'focus-visible:ring-emerald-500';

$fontSize = $isAdmin ? 'text-xs' : 'text-xs xl:text-sm';

$classes = ($active ?? false)
            ? "inline-flex items-center px-1 pt-1 border-b-2 {$activeAccent} {$fontSize} font-semibold leading-5 whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 rounded-sm transition duration-150 ease-in-out"
            : "inline-flex items-center px-1 pt-1 border-b-2 border-transparent {$fontSize} font-medium leading-5 text-gray-500 whitespace-nowrap hover:text-gray-700 hover:border-gray-300 focus:outline-none focus-visible:text-gray-700 focus-visible:border-gray-300 focus-visible:ring-2 {$inactiveFocus} focus-visible:ring-offset-2 rounded-sm transition duration-150 ease-in-out";
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
