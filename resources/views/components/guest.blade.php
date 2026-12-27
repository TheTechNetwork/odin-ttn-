@props(['title', 'action'])
<x-page :$title>
    <main class="mx-auto mt-16 w-full max-w-sm px-4">
        <img src="{{ asset('logo.svg') }}" alt="{{ config('app.name') }}" class="mx-auto mb-10 h-10 w-auto">

        <x-flash />

        <form action="{{ $action }}" method="POST" class="panel space-y-5">
            @csrf
            <h1 class="text-xl font-semibold text-gray-900">{{ $title }}</h1>

            {{ $slot }}
        </form>

        <p class="mt-10 text-center text-xs text-gray-500">
            &copy;{{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </main>
</x-page>
