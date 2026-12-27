<?php

namespace App\Checkers;

use App\Notifications\VisualDifferenceFound;
use App\Support\Browser;
use App\Support\ImageDiff;
use App\VisualDiff as Scan;
use App\Website;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VisualDiff
{
    // Fewer changed pixels than this are rendering noise.
    private const TOLERATED_PIXELS = 40;

    public function __construct(private Website $website, private string $url) {}

    public function run(): void
    {
        try {
            $scan = $this->fetch();
            $this->compare($scan);
        } catch (Exception $exception) {
            logger()->error($exception->getMessage(), ['url' => $this->url]);

            return;
        }

        if ($scan->diff_found) {
            $this->website->user->notify(new VisualDifferenceFound($this->website, $scan));
        }
    }

    private function fetch(): Scan
    {
        $disk = Storage::disk('screenshots');
        $filename = Str::uuid().'.png';

        // The browser writes the file itself, so the folder has to be there.
        $disk->makeDirectory('');

        app(Browser::class)->open($this->url)
            ->windowSize(1440, 1024)
            ->fullPage()
            ->waitUntilNetworkIdle()
            ->setDelay(5000)
            ->save($disk->path($filename));

        return $this->website->visualDiffs()->create([
            'url' => $this->url,
            'screenshot' => $filename,
        ]);
    }

    private function compare(Scan $scan): void
    {
        $lastScan = $this->website->visualDiffs()
            ->latest()
            ->whereKeyNot($scan->id)
            ->where('url', $this->url)
            ->first();

        if (! $lastScan || ! Storage::disk('screenshots')->exists($lastScan->screenshot)) {
            return;
        }

        $path = 'diff-'.$scan->id.'-'.$lastScan->id.'.png';

        $pixels = app(ImageDiff::class)->save(
            $lastScan->full_screenshot_path,
            $scan->full_screenshot_path,
            Storage::disk('screenshots')->path($path)
        );

        $scan->update([
            'diff_path' => $path,
            'compared_with' => $lastScan->id,
            'diff_found' => $pixels > self::TOLERATED_PIXELS,
        ]);
    }
}
