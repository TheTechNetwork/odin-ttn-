<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class VisualDiff extends Model
{
    protected $fillable = [
        'url',
        'screenshot',
        'diff_found',
        'diff_path',
        'compared_with',
    ];

    protected $casts = [
        'diff_found' => 'boolean',
    ];

    public function comparedWith()
    {
        return $this->belongsTo(VisualDiff::class, 'compared_with');
    }

    public function getFullScreenshotPathAttribute()
    {
        return Storage::disk('screenshots')->path($this->screenshot);
    }

    public function getScreenshotUrlAttribute()
    {
        return Storage::disk('screenshots')->url($this->screenshot);
    }

    public function getDiffUrlAttribute()
    {
        return Storage::disk('screenshots')->url($this->diff_path);
    }
}
