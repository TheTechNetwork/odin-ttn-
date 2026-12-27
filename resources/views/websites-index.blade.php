@php($monitors = [
    'ssl_enabled' => 'SSL',
    'dns_enabled' => 'DNS',
    'uptime_enabled' => 'Uptime',
    'robots_enabled' => 'Robots',
    'cron_enabled' => 'Crons',
    'crawler_enabled' => 'Crawler',
    'visual_diff_enabled' => 'Visual Diffs',
])

<x-layout title="Websites">
    <x-slot:actions>
        <a class="button button-primary" href="{{ route('websites.create') }}">Add Website</a>
    </x-slot:actions>

    <div class="panel">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('websites.index') }}" class="flex gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search by URL" aria-label="Search by URL" class="input w-72">
                <button class="button">Search</button>
            </form>

            <button form="bulk" class="button button-danger" data-needs-selection disabled>Delete selected</button>
        </div>

        <form id="bulk" action="{{ route('websites.bulk') }}" method="POST" data-confirm="Are you sure you want to delete the selected websites and their history?">
            @csrf
            <input type="hidden" name="action" value="delete">

            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-gray-200 bg-gray-50 text-gray-900">
                        <tr>
                            <th class="w-10 px-3 py-3"><input type="checkbox" data-select-all aria-label="Select all websites"></th>
                            <th class="px-3 py-3 font-medium">URL</th>
                            @foreach ($monitors as $label)
                                <th class="px-3 py-3 text-center font-medium">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($websites as $website)
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-3"><input type="checkbox" name="selected[]" value="{{ $website->id }}" aria-label="Select {{ $website->url }}"></td>
                                <td class="px-3 py-3"><a href="{{ $website->edit_link }}">{{ $website->url }}</a></td>
                                @foreach ($monitors as $column => $label)
                                    <td class="px-3 py-3 text-center">
                                        @if ($website->$column)
                                            <span class="text-green-600" role="img" aria-label="{{ $label }} on">✔</span>
                                        @else
                                            <span class="text-red-500" role="img" aria-label="{{ $label }} off">✘</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($monitors) + 2 }}" class="px-3 py-12 text-center text-gray-500">
                                    {{ $search === '' ? 'No websites yet.' : 'No website matches your search.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        <div class="mt-5">{{ $websites->links() }}</div>
    </div>
</x-layout>
