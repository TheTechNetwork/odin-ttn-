@php($cronKey = $entry?->cron_key ?: Str::random(32))

<div class="space-y-8">
    <x-field name="url" label="Website URL" type="url" icon="🔗" :value="$entry?->url" required
        help="Please provide the full website url including protocol e.g. https://www.mywebsite.com" />

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <x-switch name="uptime_enabled" label="Enable Up-Time Monitoring?" :checked="$entry?->uptime_enabled" :shows="['uptime_keyword']" />
        <x-switch name="ssl_enabled" label="Enable SSL Monitoring?" :checked="$entry?->ssl_enabled" />
        <x-switch name="robots_enabled" label="Enable Robots.txt Monitoring?" :checked="$entry?->robots_enabled" />
        <x-switch name="dns_enabled" label="Enable DNS Monitoring?" :checked="$entry?->dns_enabled" />
        <x-switch name="cron_enabled" label="Enable Cron Monitoring?" :checked="$entry?->cron_enabled" :shows="['cron_key', 'cron_info']" />
        <x-switch name="crawler_enabled" label="Enable Crawler?" :checked="$entry?->crawler_enabled" />
        <x-switch name="visual_diff_enabled" label="Enable Visual Diff?" :checked="$entry?->visual_diff_enabled" :shows="['visual_diff_urls']" />
    </div>

    <x-field name="uptime_keyword" label="Uptime Keyword" icon="🔑" :value="$entry?->uptime_keyword"
        help="This word *must* exist on the web page to confirm the site is online." />

    <x-field name="cron_key" label="Cron API Key" icon="🔒" :value="$cronKey" autocomplete="off">
        <button type="button" class="button" data-randomise="cron_key">Regenerate</button>
    </x-field>

    <div id="cron_info_field" class="space-y-4">
        @if ($entry)
            <div>
                When your scheduled task starts, you should ping:
                <pre><code>{{ route('ping.start', ['website' => $entry, 'key' => $cronKey]) }}</code></pre>
            </div>
            <div>
                When your scheduled task finishes, you should ping:
                <pre><code>{{ route('ping.stop', ['website' => $entry, 'key' => $cronKey]) }}</code></pre>
            </div>
            <div>
                You can append extra query strings to the URL to help identify your events. e.g.
                <pre><code>{{ route('ping.stop', ['website' => $entry, 'key' => $cronKey, 'task' => 'Optimise-Images']) }}</code></pre>
            </div>
        @else
            <p>Once you've "Saved" this website, we'll provide you with your ping endpoints.</p>
        @endif
    </div>

    <x-field name="visual_diff_urls" label="URLs to visually monitor." type="textarea" :value="$entry?->visual_diff_urls"
        help="1 URL per line to check, Please include domain and protocol." />
</div>
