@props(['title', 'breadcrumbs' => []])
<x-page :$title>
    <header class="flex items-center justify-between bg-white px-6 py-3 shadow-sm">
        <a href="{{ route('home') }}" class="block">
            <img src="{{ asset('logo.svg') }}" alt="{{ config('app.name') }}" class="h-8 w-auto">
        </a>

        <nav class="flex items-center gap-3">
            <a class="button" href="{{ route('account.edit') }}">{{ auth()->user()->name }}</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="button">Logout</button>
            </form>
        </nav>
    </header>

    <main class="mx-auto max-w-screen-2xl p-6">
        <x-flash />

        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                @if ($breadcrumbs)
                    <nav aria-label="Breadcrumb" class="mb-1 text-gray-500">
                        @foreach ($breadcrumbs as $label => $url)
                            <a href="{{ $url }}">{{ $label }}</a> /
                        @endforeach
                    </nav>
                @endif
                <h1 class="text-2xl font-semibold text-gray-900">{{ $title }}</h1>
            </div>

            {{ $actions ?? '' }}
        </div>

        {{ $slot }}
    </main>
</x-page>
