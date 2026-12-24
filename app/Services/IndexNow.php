<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\SiteAddress;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Tells Bing, Yandex and the others behind IndexNow that pages have changed. Google does not take part. */
class IndexNow
{
    /** Only these change what a visitor reads. Stock and view counts do not. */
    private const TEXTS = ['name', 'title', 'slug', 'price', 'description', 'content', 'short_description', 'is_active', 'is_noindex', 'meta_title', 'meta_description', 'image'];

    /** @var array<string, true> */
    private array $waiting = [];

    public function on(): bool
    {
        return setting('indexnow') && ! setting('seo_noindex') && SiteAddress::live() !== null;
    }

    public static function key(): string
    {
        if (! setting('indexnow_key')) {
            Setting::put(['indexnow_key' => Str::lower(bin2hex(random_bytes(16)))]);
        }

        return setting('indexnow_key');
    }

    public function changed(Model $model): void
    {
        if (! $this->on() || $model->is_noindex || ! ($model->wasRecentlyCreated || $model->wasChanged(self::TEXTS))) {
            return;
        }
        if ($this->waiting === []) {
            // After the answer has gone to the admin, so saving stays fast.
            app()->terminating(function () {
                $links = array_keys($this->waiting);
                $this->waiting = [];
                $this->tell($links);
            });
        }
        $this->waiting[$this->live($model->url())] = true;
    }

    /** @param  list<string>  $links */
    public function tell(array $links): bool
    {
        $root = (string) SiteAddress::live();
        try {
            $response = Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
                'host' => parse_url($root, PHP_URL_HOST), 'key' => self::key(), 'keyLocation' => $root.'/'.self::key().'.txt', 'urlList' => array_slice(array_values($links), 0, 10000),
            ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('IndexNow: '.$e->getMessage());

            return false;
        }
    }

    public function live(string $url): string
    {
        return (string) preg_replace('~^'.preg_quote(url('/'), '~').'~', (string) SiteAddress::live(), $url);
    }
}
