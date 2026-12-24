<?php

namespace App\Http\Middleware;

use App\Models\Visit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records each storefront page view. The browser is known only by a random cookie.
 */
class TrackVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $visitor = $request->cookie('visitor');
        if (! is_string($visitor) || ! Str::isUuid($visitor)) {
            $visitor = (string) Str::uuid();
            Cookie::queue('visitor', $visitor, 60 * 24 * 365);
        }
        $request->attributes->set('visitor', $visitor);

        $response = $next($request);

        if ($this->counts($request, $response)) {
            $agent = (string) $request->userAgent();
            $visit = Visit::create([
                'visitor_id' => $visitor,
                'user_id' => $request->user()?->id,
                'ip' => $request->ip(),
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'title' => preg_match('~<title>(.*?)</title>~s', (string) $response->getContent(), $m) ? Str::limit(html_entity_decode($m[1]), 250, '') : null,
                'referrer' => $this->referrer($request),
                'source' => $this->source($request),
                'device' => preg_match('/iPad|Tablet/i', $agent) ? 'Tablet' : (preg_match('/Mobi|Android|iPhone/i', $agent) ? 'Mobile' : 'Desktop'),
                'browser' => $this->match($agent, ['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung', 'Firefox' => 'Firefox', 'FBAN|FBAV' => 'Facebook app', 'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari']),
                'os' => $this->match($agent, ['Windows' => 'Windows', 'Android' => 'Android', 'iPhone|iPad' => 'iOS', 'Mac OS' => 'macOS', 'Linux' => 'Linux']),
            ]);
            $response->setContent(str_replace('data-visit=""', 'data-visit="'.$visit->id.'"', $response->getContent()));
        }

        return $response;
    }

    private function counts(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ! $request->expectsJson()
            && ! $request->user()?->isStaff()
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && ! preg_match('/bot|crawl|spider|slurp|preview|lighthouse|^$/i', (string) $request->userAgent());
    }

    private function referrer(Request $request): ?string
    {
        $referrer = (string) $request->headers->get('referer');
        $host = parse_url($referrer, PHP_URL_HOST);

        return $host && $host !== $request->getHost() ? Str::limit($referrer, 250, '') : null;
    }

    private function source(Request $request): string
    {
        if ($request->query('gclid')) {
            return 'Google Ads';
        }
        if (is_string($request->query('utm_source'))) {
            return Str::limit(ucfirst($request->query('utm_source')), 55, '');
        }
        $host = (string) parse_url((string) $this->referrer($request), PHP_URL_HOST);
        if ($host === '') {
            return 'Direct';
        }

        return $this->match($host, ['google\.' => 'Google', 'facebook\.|fb\.' => 'Facebook', 'instagram\.' => 'Instagram', 'youtube\.' => 'YouTube', 'bing\.' => 'Bing', 't\.co|twitter|x\.com' => 'X'], Str::limit($host, 55, ''));
    }

    private function match(string $text, array $patterns, string $default = 'Other'): string
    {
        foreach ($patterns as $pattern => $name) {
            if (preg_match('/'.$pattern.'/i', $text)) {
                return $name;
            }
        }

        return $default;
    }
}
