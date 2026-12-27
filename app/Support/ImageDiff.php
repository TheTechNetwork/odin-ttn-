<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;

class ImageDiff
{
    /**
     * Draw the differences between two PNG files into a third one.
     *
     * @return int how many pixels differ
     */
    public function save(string $before, string $after, string $output): int
    {
        $result = Process::timeout(300)->run([
            config('services.browser.node') ?: 'node',
            resource_path('node/image-diff.mjs'),
            $before,
            $after,
            $output,
        ])->throw();

        return json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR)['pixels'];
    }
}
