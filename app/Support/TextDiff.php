<?php

namespace App\Support;

use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\StrictUnifiedDiffOutputBuilder;

class TextDiff
{
    /**
     * The changes between two texts, or null when there are none.
     */
    public static function between(?string $old, ?string $new): ?string
    {
        if ($old === $new) {
            return null;
        }

        $output = new StrictUnifiedDiffOutputBuilder([
            'header' => "--- Original\n+++ New\n",
            'addLineNumbers' => false,
            'emitNoLineEndEofWarning' => false,
        ]);

        return (new Differ($output))->diff((string) $old, (string) $new) ?: null;
    }
}
