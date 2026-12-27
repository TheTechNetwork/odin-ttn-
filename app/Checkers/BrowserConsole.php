<?php

namespace App\Checkers;

use App\CrawledPage;
use App\Notifications\BrowserMessageDetected;
use App\Support\Browser;
use App\Website;
use Exception;
use Illuminate\Support\Str;

class BrowserConsole
{
    public function __construct(private Website $website, private CrawledPage $page) {}

    public function run(): void
    {
        $this->fetch();
        $this->notify();
    }

    private function fetch(): void
    {
        try {
            $messages = $this->messages();
        } catch (Exception $exception) {
            // The browser itself failed, which says nothing about the page.
            logger()->error($exception->getMessage());

            $messages = null;
        }

        $this->page->messages = $this->shouldReport($messages) ? $messages : null;
        $this->page->save();
    }

    private function messages(): string
    {
        $browser = app(Browser::class)->open($this->page->url)->windowSize(1440, 900);

        $console = collect($browser->consoleMessages())->map(fn (array $message) => trim(
            $message['message']."\n".$this->location($message['location'] ?? [])
        ));

        $errors = collect($browser->pageErrors())
            ->map(fn (array $error) => $error['name'].': '.$error['message']);

        return $console->merge($errors)->filter()->implode("\n\n");
    }

    /**
     * @param  array{url?: string, lineNumber?: int, columnNumber?: int}  $location
     */
    private function location(array $location): string
    {
        if (empty($location['url'])) {
            return '';
        }

        return $location['url'].(isset($location['lineNumber']) ? ':'.($location['lineNumber'] + 1) : '');
    }

    private function notify(): void
    {
        if (empty($this->page->messages)) {
            return;
        }

        $this->website->user->notify(new BrowserMessageDetected($this->website, $this->page));
    }

    private function shouldReport(?string $messages): bool
    {
        return filled($messages) && ! Str::contains($messages, config('app.ignore_console_errors'));
    }
}
