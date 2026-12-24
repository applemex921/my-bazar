<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\SeoController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\MissingPage;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\IndexNow;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Titles, descriptions and keywords of many pages at once, and the links nobody finds any more. */
class SeoPageController extends Controller
{
    private const KINDS = ['products' => Product::class, 'categories' => Category::class, 'brands' => Brand::class, 'pages' => Page::class, 'posts' => Post::class];

    private const LABELS = ['products' => 'Products', 'categories' => 'Categories', 'brands' => 'Brands', 'pages' => 'Pages', 'posts' => 'Articles'];

    public function index(Request $request)
    {
        $kind = $this->kind($request);
        $name = in_array($kind, ['pages', 'posts'], true) ? 'title' : 'name';
        $search = Str::limit((string) $request->string('q'), 80, '');

        return view('admin.seo-pages', [
            'kind' => $kind,
            'kinds' => self::LABELS,
            'search' => $search,
            'rows' => self::KINDS[$kind]::query()->when($search !== '', fn ($q) => $q->where($name, 'like', "%{$search}%"))->orderBy($name)->paginate(15)->withQueryString(),
        ]);
    }

    public function update(Request $request)
    {
        $kind = $this->kind($request);
        $data = $request->validate([
            'rows' => ['required', 'array', 'max:50'],
            'rows.*.meta_title' => ['nullable', 'string', 'max:100'],
            'rows.*.meta_description' => ['nullable', 'string', 'max:300'],
            'rows.*.meta_keywords' => ['nullable', 'string', 'max:500'],
            'rows.*.focus_keyword' => ['nullable', 'string', 'max:100'],
            'rows.*.is_noindex' => ['nullable', 'boolean'],
        ]);
        DB::transaction(function () use ($data, $kind) {
            foreach (self::KINDS[$kind]::whereKey(array_keys($data['rows']))->get() as $model) {
                $row = $data['rows'][$model->getKey()];
                $model->update(collect($row)->only(['meta_title', 'meta_description', 'meta_keywords', 'focus_keyword'])->all() + ['is_noindex' => (bool) ($row['is_noindex'] ?? false)]);
            }
        });

        return back()->with('ok', 'SEO saved for '.count($data['rows']).' pages');
    }

    /** Writes a description, taken from the text, for every page that has none. What the admin wrote stays. */
    public function fill()
    {
        $count = 0;
        foreach (self::KINDS as $class) {
            foreach ($class::where('is_active', true)->where(fn ($q) => $q->whereNull('meta_description')->orWhere('meta_description', ''))->get() as $model) {
                $text = Str::limit(Seo::description($model), 160, '');
                if (mb_strlen($text) >= 50) {
                    $model->update(['meta_description' => $text]);
                    $count++;
                }
            }
        }

        return back()->with('ok', $count ? "{$count} descriptions written from the texts. Please read them once." : 'Every page with enough text already has a description.');
    }

    public function tell(IndexNow $index)
    {
        if (! $index->on()) {
            return back()->with('error', 'This works only on the live site, after "Tell Bing and Yandex" is turned on in SEO settings.');
        }

        return $index->tell(SeoController::links()->pluck('url')->map($index->live(...))->all())
            ? back()->with('ok', 'Bing and Yandex got the list of all your pages.')
            : back()->with('error', 'Bing did not take the list now. Please try again later.');
    }

    public function forget()
    {
        MissingPage::query()->delete();

        return back()->with('ok', 'The list is empty again');
    }

    private function kind(Request $request): string
    {
        return isset(self::KINDS[$request->input('kind')]) ? $request->input('kind') : 'products';
    }
}
