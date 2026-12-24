<?php

namespace App\Services;

use App\Models\MissingPage;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Every address that would end in "not found" comes by here: redirected when the admin said so, or else written down. */
class OldLinks
{
    private const KEEP = 500;

    public function answer(Request $request): ?RedirectResponse
    {
        if (! $request->isMethod('GET')) {
            return null;
        }
        $path = '/'.trim(rawurldecode($request->path()), '/');
        if (strlen($path) > 190 || ! mb_check_encoding($path, 'UTF-8')) {
            return null;
        }
        $row = Redirect::where('from_path', $path)->where('is_active', true)->first();
        if ($row) {
            Redirect::whereKey($row->id)->toBase()->increment('hits');

            return redirect()->to(str_starts_with($row->to_url, '/') ? url($row->to_url) : $row->to_url, $row->code);
        }
        // Robots looking for weak spots ask for .php files and hidden folders. Those are of no use to the admin.
        if (! preg_match('~^/(\.|wp-|admin|order/|payment/)|\.(php|env|git|sql|zip|bak|xml|json|js|css|map|ico|png|jpe?g|webp|txt)\b~i', $path)) {
            $this->note($path, $request->headers->get('referer'));
        }

        return null;
    }

    private function note(string $path, ?string $referrer): void
    {
        $referrer = $referrer ? Str::limit($referrer, 250, '') : null;
        $known = MissingPage::where('path', $path)->first();
        if ($known) {
            $known->increment('hits', 1, $referrer ? ['referrer' => $referrer] : []);

            return;
        }
        if (MissingPage::count() >= self::KEEP) {
            MissingPage::orderBy('hits')->orderBy('updated_at')->limit(50)->get()->each->delete();
        }
        MissingPage::createOrFirst(['path' => $path], ['referrer' => $referrer]);
    }
}
