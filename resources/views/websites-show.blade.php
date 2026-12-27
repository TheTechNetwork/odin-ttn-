@php($reports = array_filter([
    'OpenGraph' => route('opengraph', $entry),
    'UptimeReport' => $entry->uptime_enabled ? route('uptime', $entry) : null,
    'CertificateReport' => $entry->ssl_enabled ? route('ssl', $entry) : null,
    'RobotsReport' => $entry->robots_enabled ? route('robots', $entry) : null,
    'DnsReport' => $entry->dns_enabled ? route('dns', $entry) : null,
    'VisualDiff' => $entry->visual_diff_enabled ? route('visual-diffs', $entry) : null,
    'CronReport' => $entry->cron_enabled ? route('crons', $entry) : null,
    'CrawlReport' => $entry->crawler_enabled ? route('problems', $entry) : null,
]))

<x-layout title="Monitor for: {{ $entry->url }}" :breadcrumbs="['Websites' => route('websites.index')]">
    <div role="tablist" class="mb-6 flex gap-6 border-b border-gray-300">
        <button type="button" role="tab" class="tab" id="monitor-tab" aria-controls="monitor" aria-selected="{{ $errors->any() ? 'false' : 'true' }}">Monitor</button>
        <button type="button" role="tab" class="tab" id="settings-tab" aria-controls="settings" aria-selected="{{ $errors->any() ? 'true' : 'false' }}">Settings</button>
    </div>

    <div id="monitor" role="tabpanel" aria-labelledby="monitor-tab" class="space-y-10" @if ($errors->any()) hidden @endif>
        @foreach ($reports as $component => $endpoint)
            <div data-component="{{ $component }}" data-endpoint="{{ $endpoint }}"></div>
        @endforeach
    </div>

    <div id="settings" role="tabpanel" aria-labelledby="settings-tab" class="panel" @unless ($errors->any()) hidden @endunless>
        <form id="website" action="{{ route('websites.update', $entry) }}" method="POST">
            @csrf
            @method('PUT')
            @include('websites-form', ['entry' => $entry])
        </form>

        <div class="mt-10 flex gap-3">
            <button class="button button-primary" form="website">Save</button>
            <a class="button" href="{{ route('websites.index') }}">Back</a>
            <form action="{{ route('websites.destroy', $entry) }}" method="POST" class="ml-auto" data-confirm="Are you sure you want to delete this website and its history?">
                @csrf
                @method('DELETE')
                <button class="button button-danger">Delete</button>
            </form>
        </div>
    </div>
</x-layout>
