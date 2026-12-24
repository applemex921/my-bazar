<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** All fixed words of the shop: buttons, headings, messages. */
class WordController extends Controller
{
    public function index(Request $request): View
    {
        $found = Words::found();
        $changed = Words::changed();
        $page = array_key_exists((string) $request->query('page'), Words::PAGES) ? $request->query('page') : 'all';
        $search = trim((string) $request->string('q')->limit(80, ''));
        $list = $found[$page] ?? [];
        if ($search !== '') {
            $list = array_filter(array_merge(...array_values($found)), fn ($word) => mb_stripos($word, $search) !== false || mb_stripos($changed[$word] ?? '', $search) !== false);
        }

        return view('admin.words', ['words' => array_values($list), 'changed' => $changed, 'page' => $page, 'search' => $search, 'counts' => array_map(fn ($words) => count(array_intersect($words, array_keys($changed))), $found)]);
    }

    public function save(Request $request): RedirectResponse
    {
        $request->validate(['words' => ['required', 'array', 'max:900'], 'words.*' => ['nullable', 'string', 'max:500']]);
        $known = [];
        foreach (array_merge(...array_values(Words::found())) as $word) {
            $known[md5($word)] = $word;
        }
        $changed = Words::changed();
        foreach ($request->input('words') as $key => $text) {
            if (! isset($known[$key])) {
                continue;
            }
            $word = $known[$key];
            // :n and :name stand for a number or a name, so they must stay.
            preg_match_all('/:[a-z]+/', $word, $holders);
            foreach ($holders[0] as $holder) {
                if ($text !== null && $text !== Words::HIDE && ! str_contains($text, $holder)) {
                    return back()->withInput()->withErrors(["\"{$text}\" must have {$holder} in it. The shop writes a number or a name there."]);
                }
            }
            if ($text === null || $text === $word) {
                unset($changed[$word]);
            } else {
                $changed[$word] = $text;
            }
        }
        Setting::put(['words' => $changed ? json_encode($changed, JSON_UNESCAPED_UNICODE) : null]);
        app('translator')->setLoaded([]);

        return back()->with('ok', 'Words saved. Open the shop to see them.');
    }
}
