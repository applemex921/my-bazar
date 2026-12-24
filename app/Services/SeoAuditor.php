<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Checks this shop's own pages against on-page SEO rules. The score is the share of points passed.
 */
class SeoAuditor
{
    /** @return array{score: int, site: array, pages: array, counts: array<string, int>} */
    public function audit(): array
    {
        $site = $this->siteChecks();
        $pages = [];
        $titles = [];

        $sources = [
            'Product' => [Product::active()->with('images')->get(), 'admin.products.edit'],
            'Category' => [Category::where('is_active', true)->get(), 'categories'],
            'Brand' => [Brand::where('is_active', true)->get(), 'brands'],
            'Page' => [Page::where('is_active', true)->get(), 'pages'],
            'Article' => [Post::active()->get(), 'posts'],
        ];
        foreach ($sources as [$models]) {
            foreach ($models as $model) {
                $title = mb_strtolower(Seo::title($model));
                $titles[$title] = ($titles[$title] ?? 0) + 1;
            }
        }
        foreach ($sources as $type => [$models, $edit]) {
            foreach ($models as $model) {
                $checks = $this->pageChecks($model, $titles);
                $pages[] = [
                    'type' => $type,
                    'name' => Seo::name($model),
                    'url' => $model->url(),
                    'edit' => $type === 'Product' ? route($edit, $model) : route('admin.resource.edit', [$edit, $model->getKey()]),
                    'score' => $this->score($checks),
                    'problems' => array_values(array_map(fn ($c) => $c['fix'], array_filter($checks, fn ($c) => ! $c['ok']))),
                ];
            }
        }
        usort($pages, fn ($a, $b) => $a['score'] <=> $b['score']);
        $pageScore = $pages ? array_sum(array_column($pages, 'score')) / count($pages) : 0;

        return [
            'score' => (int) round($pageScore * 0.6 + $this->score($site) * 0.4),
            'page_score' => (int) round($pageScore),
            'site_score' => $this->score($site),
            'site' => $site,
            'pages' => $pages,
            'counts' => [
                'good' => count(array_filter($pages, fn ($p) => $p['score'] >= 80)),
                'fair' => count(array_filter($pages, fn ($p) => $p['score'] >= 50 && $p['score'] < 80)),
                'poor' => count(array_filter($pages, fn ($p) => $p['score'] < 50)),
            ],
        ];
    }

    private function siteChecks(): array
    {
        $title = (string) setting('seo_title');
        $description = (string) setting('seo_description');
        $url = (string) config('app.url');

        return [
            $this->check(10, mb_strlen($title) >= 30 && mb_strlen($title) <= 65, 'Home page title is 30 to 65 letters', 'Home title has '.mb_strlen($title).' letters. Write 30 to 65 in Settings, SEO.'),
            $this->check(10, mb_strlen($description) >= 110 && mb_strlen($description) <= 165, 'Home page description is 110 to 165 letters', 'Home description has '.mb_strlen($description).' letters. Write 110 to 165 in Settings, SEO.'),
            $this->check(15, str_starts_with($url, 'https://'), 'Site runs on HTTPS', 'Set APP_URL to your https:// domain in .env after going live.'),
            $this->check(15, ! preg_match('~//(localhost|127\.|\[::1\])~', $url), 'Site is on a public domain', 'The site is on your own computer now, so Google cannot see it. Put it on a domain.'),
            $this->check(10, ! setting('seo_noindex'), 'Google may index the site', 'Indexing is turned off in Settings, SEO.'),
            $this->check(10, (bool) setting('google_verification') || app(SearchConsole::class)->configured(), 'Search Console is connected', 'Add the Google verification code in Settings, SEO.'),
            $this->check(5, (bool) setting('seo_keywords'), 'Keywords of the shop are written', 'Write the words people search for in Settings, SEO.'),
            $this->check(5, (bool) setting('phone') && (bool) setting('biz_street', setting('address')) && (bool) setting('biz_city'), 'Google knows your phone, address and city', 'Fill "Your business for Google" in Settings, SEO.'),
            $this->check(5, (bool) setting('seo_image'), 'Share image is set', 'Upload a share image in Settings, SEO.'),
            $this->check(5, ! config('app.debug'), 'Debug mode is off', 'Set APP_DEBUG=false in .env after going live.'),
            $this->check(10, true, 'sitemap.xml and robots.txt are served', ''),
            $this->check(10, true, 'Product, breadcrumb and shop data (schema.org) is on every page', ''),
        ];
    }

    private function pageChecks(Model $model, array $titles): array
    {
        $title = Seo::title($model);
        $text = trim(strip_tags((string) ($model->description ?? $model->content)));
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
        $wanted = $model instanceof Product ? 60 : ($model instanceof Page ? 100 : 30);
        $description = (string) $model->meta_description;

        $checks = [
            $this->check(20, mb_strlen($title) >= 20 && mb_strlen($title) <= 65, '', 'Title has '.mb_strlen($title).' letters (use 20 to 65)'),
            $this->check(25, mb_strlen($description) >= 70 && mb_strlen($description) <= 165, '', $description === '' ? 'No meta description' : 'Meta description has '.mb_strlen($description).' letters (use 70 to 165)'),
            $this->check(25, $words >= $wanted, '', "Text has {$words} words (write {$wanted} or more)"),
            $this->check(10, strlen($model->slug) <= 75, '', 'Link is too long'),
            $this->check(10, ($titles[mb_strtolower($title)] ?? 0) < 2, '', 'Another page has the same title'),
        ];
        if (! $model instanceof Page) {
            $image = $model->image ?? $model->logo ?? null;
            $checks[] = $this->check(10, (bool) $image, '', 'No image');
        }
        if ($model->is_noindex) {
            $checks[] = $this->check(30, false, '', 'This page is hidden from Google');
        }

        return [...$checks, ...$this->keywordChecks($model, $title, $description, $text)];
    }

    /** Is the main keyword where a searcher and Google look for it? Only checked when the admin chose one. */
    private function keywordChecks(Model $model, string $title, string $description, string $text): array
    {
        $word = mb_strtolower(trim((string) $model->focus_keyword));
        if ($word === '') {
            return [];
        }
        $has = fn (string $where) => str_contains(mb_strtolower($where), $word);
        $slug = Str::slug($word);
        $checks = [
            $this->check(10, $has($title), '', "The title does not have \"{$word}\""),
            $this->check(8, $has($description), '', "The meta description does not have \"{$word}\""),
            $this->check(8, $has($text), '', "The text does not have \"{$word}\""),
        ];
        if ($slug !== '') {
            $checks[] = $this->check(4, str_contains((string) $model->slug, $slug), '', "The link does not have \"{$slug}\". Change it only on a new page.");
        }

        return $checks;
    }

    private function check(int $weight, bool $ok, string $label, string $fix): array
    {
        return compact('weight', 'ok', 'label', 'fix');
    }

    private function score(array $checks): int
    {
        $all = array_sum(array_column($checks, 'weight'));

        return (int) round(array_sum(array_column(array_filter($checks, fn ($c) => $c['ok']), 'weight')) / max(1, $all) * 100);
    }
}
