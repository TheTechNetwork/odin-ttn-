<?php

namespace App;

use App\Jobs\CertificateCheck;
use App\Jobs\DnsCheck;
use App\Jobs\OpenGraphCheck;
use App\Jobs\RobotsCheck;
use App\Jobs\UptimeCheck;
use App\Jobs\VisualDiffCheck;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Website extends Model
{
    use HasCertificates;
    use HasCrawledPages;
    use HasCrons;
    use HasDns;
    use HasOpenGraph;
    use HasRobots;
    use HasUptime;
    use HasVisualDiffs;

    protected $fillable = [
        'url',
        'user_id',
        'ssl_enabled',
        'uptime_enabled',
        'uptime_keyword',
        'robots_enabled',
        'dns_enabled',
        'cron_enabled',
        'crawler_enabled',
        'cron_key',
        'visual_diff_urls',
        'visual_diff_enabled',
    ];

    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('team', function (Builder $builder) {
            $request = request();

            // Cron pings identify themselves with the key of the website.
            // Everywhere else a website belongs to whoever is signed in.
            if ($request->routeIs('ping.*') && is_string($request->input('key'))) {
                $builder->where('cron_key', $request->input('key'));
            } elseif (! app()->runningInConsole()) {
                if (auth()->check()) {
                    $builder->where('user_id', auth()->id());
                } else {
                    $builder->where('user_id', '-1');
                }
            }
        });
    }

    /**
     * @return BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeNotAlreadyQueued($builder, $type)
    {
        $builder->where('in_queue_'.$type, 0);
    }

    public function scopeCanScanCertificates($builder)
    {
        $builder->notAlreadyQueued('ssl')
            ->where('ssl_enabled', 1);
    }

    public function scopeCanCrawl($builder)
    {
        $builder->notAlreadyQueued('crawler')
            ->where('crawler_enabled', 1);
    }

    public function scopeCanScanDns($builder)
    {
        $builder->notAlreadyQueued('dns')
            ->where('dns_enabled', 1);
    }

    public function scopeCanScanOpenGraph($builder)
    {
        $builder->notAlreadyQueued('og');
    }

    public function scopeCanScanRobots($builder)
    {
        $builder->notAlreadyQueued('robots')
            ->where('robots_enabled', 1);
    }

    public function scopeCanScanUptime($builder)
    {
        $builder->notAlreadyQueued('uptime')
            ->where('uptime_enabled', 1);
    }

    public function scopeCanScanVisualDiffs($builder)
    {
        $builder->where('visual_diff_enabled', 1);
    }

    /**
     * Runs all the checks for the website.
     */
    public function runInitialScans()
    {
        try {
            OpenGraphCheck::dispatch($this);

            if ($this->ssl_enabled) {
                CertificateCheck::dispatch($this);
            }

            if ($this->dns_enabled) {
                DnsCheck::dispatch($this);
            }

            if ($this->robots_enabled) {
                RobotsCheck::dispatch($this);
            }

            if ($this->uptime_enabled) {
                UptimeCheck::dispatch($this);
            }

            if ($this->visual_diff_enabled) {
                $this->visual_urls_to_scan->each(function ($url) {
                    VisualDiffCheck::dispatch($this, $url);
                });
            }
        } catch (Exception $e) {
            logger($e->getMessage());
        }
    }

    public function queue(string $type)
    {
        $this->{'in_queue_'.$type} = 1;
        $this->save();
    }

    public function unqueue(string $type)
    {
        $this->{'in_queue_'.$type} = 0;
        $this->save();
    }

    /**
     * @return string
     */
    public function getEditLinkAttribute()
    {
        return route('websites.edit', $this->id);
    }

    /**
     * @return string
     */
    public function getShowLinkAttribute()
    {
        return route('websites.show', $this->id);
    }

    public function setUrlAttribute($value)
    {
        $parts = parse_url($value);

        $this->attributes['url'] = sprintf('%s://%s', $parts['scheme'], $parts['host'])
            .(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
