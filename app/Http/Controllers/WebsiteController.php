<?php

namespace App\Http\Controllers;

use App\Website;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    private const PER_PAGE = 20;

    private const MAX_PER_PAGE = 100;

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $perPage = $request->integer('per_page', self::PER_PAGE);

        $websites = Website::query()
            ->when($search !== '', fn ($query) => $query->whereLike('url', '%'.$search.'%'))
            ->orderBy('id')
            ->paginate(min(max($perPage, 1), self::MAX_PER_PAGE))
            ->withQueryString();

        return view('websites-index', [
            'websites' => $websites,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('websites-create');
    }

    public function store(Request $request): RedirectResponse
    {
        $website = new Website($this->validated($request));
        $website->user_id = $request->user()->id;
        $website->save();

        $website->runInitialScans();

        return redirect()->route('websites.edit', $website)
            ->with('flash', 'Website Added - Monitoring will start immediately.');
    }

    public function show(Website $website): RedirectResponse
    {
        return redirect()->route('websites.edit', $website);
    }

    public function edit(Website $website): View
    {
        return view('websites-show', ['entry' => $website]);
    }

    public function update(Request $request, Website $website): RedirectResponse
    {
        $website->update($this->validated($request));

        return redirect()->route('websites.edit', $website)->with('flash', 'Changes saved.');
    }

    public function destroy(Website $website): RedirectResponse
    {
        $website->delete();

        return redirect()->route('websites.index')->with('flash', 'Website removed.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => 'required|in:delete',
            'selected' => 'required|array',
            'selected.*' => 'integer',
        ]);

        $deleted = Website::query()->whereKey($data['selected'])->get()->each->delete()->count();

        return redirect()->route('websites.index')
            ->with('flash', trans_choice('{1} :count website removed.|[0,*] :count websites removed.', $deleted));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'url' => 'required|url:http,https',
            'ssl_enabled' => 'boolean',
            'robots_enabled' => 'boolean',
            'dns_enabled' => 'boolean',
            'uptime_enabled' => 'boolean',
            'uptime_keyword' => 'nullable|string|max:191|required_if:uptime_enabled,1',
            'cron_enabled' => 'boolean',
            'cron_key' => 'nullable|string|max:191|required_if:cron_enabled,1',
            'crawler_enabled' => 'boolean',
            'visual_diff_enabled' => 'boolean',
            'visual_diff_urls' => 'nullable|string',
        ]);
    }
}
