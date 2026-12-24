<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\Catalog;
use App\Support\Storefront;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ShopController extends Controller
{
    public function __construct(private Catalog $catalog) {}

    public function home()
    {
        $banners = Banner::where('is_active', true)->orderBy('sort')->get()->groupBy('position');
        $sections = HomeSection::with('category')->where('is_active', true)->orderBy('sort')->get()
            ->each(fn (HomeSection $section) => $section->setRelation('rows', $this->sectionRows($section)))
            ->filter(fn (HomeSection $section) => $section->type === 'banner' || $section->rows->isNotEmpty());

        return view('shop.home', [
            'sliders' => $banners->get('slider', collect()),
            'sides' => $banners->get('side', collect()),
            'strips' => $banners->get('strip', collect()),
            'categories' => Storefront::featuredCategories(),
            'sections' => $sections,
        ]);
    }

    public function justForYou(Request $request)
    {
        $products = $this->suggested()->paginate(10);

        return response()->json([
            'html' => $products->map(fn ($product) => view('partials.card', compact('product'))->render())->implode(''),
            'more' => $products->hasMorePages(),
        ]);
    }

    /** Any address that is not a page of the shop: known old names go to the right page, the rest gets a 404. */
    public function missing(Request $request)
    {
        $path = strtolower(trim($request->path(), '/'));
        $names = [
            'account' => 'account', 'my-account' => 'account', 'dashboard' => 'account', 'profile' => 'account.profile', 'my/account' => 'account',
            'signin' => 'login', 'sign-in' => 'login', 'user/login' => 'login', 'customer/login' => 'login',
            'signup' => 'register', 'sign-up' => 'register', 'user/register' => 'register',
            'track' => 'track', 'order-tracking' => 'track', 'index.php' => 'home', 'articles' => 'blog', 'news' => 'blog',
            'admin/dashboard' => 'admin.dashboard', 'admin/home' => 'admin.dashboard', 'manager/login' => 'manager', 'seller/login' => 'seller', 'admin/admins' => 'admin.staff',
        ];
        if (isset($names[$path])) {
            return redirect()->route($names[$path]);
        }
        if (str_starts_with($path, 'admin/') && ! $request->user()?->isStaff()) {
            return redirect()->route($request->user() ? 'account' : 'admin.login');
        }
        foreach (['POST', 'PUT', 'DELETE'] as $method) {
            // Opened by hand or with the back button, although only a form uses it.
            if ($this->isFormAddress($request, $method)) {
                return redirect()->route(str_starts_with($path, 'admin/') ? 'admin.dashboard' : ($request->user() ? 'account' : 'home'));
            }
        }
        abort(404);
    }

    private function isFormAddress(Request $request, string $method): bool
    {
        try {
            return ! Route::getRoutes()->match(Request::create('/'.ltrim($request->path(), '/'), $method))->isFallback;
        } catch (HttpExceptionInterface) {
            return false;
        }
    }

    /** Read by the future Android app: its version, notice and the address to open. */
    public function appConfig()
    {
        return response()->json([
            'name' => setting('app_name') ?: setting('site_name'),
            'web_url' => setting('app_web_url') ?: url('/'),
            'latest_version' => setting('app_version'),
            'oldest_version' => setting('app_min_version'),
            'download_url' => setting('app_apk_url') ?: setting('play_store'),
            'maintenance' => (bool) setting('app_paused'),
            'notice' => setting('app_notice'),
            'color' => setting('color_main', '#e88327'),
            'logo' => image_url(setting('logo')),
        ]);
    }

    public function collection(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $ids = $category->children()->pluck('id')->push($category->id);
        $base = Product::query()->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $ids));

        return view('shop.listing', $this->catalog->listing($request, $base, $category) + [
            'title' => $category->name,
            'category' => $category,
            'seoOf' => $category,
        ]);
    }

    public function offers(Request $request)
    {
        return view('shop.listing', $this->catalog->listing($request, Product::query()->whereColumn('compare_price', '>', 'price')) + ['title' => __('Offer Zone')]);
    }

    public function products(Request $request)
    {
        return view('shop.listing', $this->catalog->listing($request, Product::query()) + ['title' => __('All Products')]);
    }

    public function search(Request $request)
    {
        $text = Str::limit((string) $request->string('q'), 80, '');

        return view('shop.listing', $this->catalog->listing($request, $this->catalog->search($text)) + [
            'title' => $text === '' ? __('All Products') : __('Search:').' '.$text,
            'searched' => $text,
        ]);
    }

    public function suggest(Request $request)
    {
        $text = Str::limit((string) $request->string('q'), 80, '');
        $products = trim($text) === '' ? collect() : $this->catalog->search($text)->with('brand:id,name')->orderByDesc('sold')->orderBy('name')->limit(10)->get();

        return response()->json(['html' => view('partials.suggest', compact('products', 'text'))->render()]);
    }

    public function combos()
    {
        return view('shop.combos', ['products' => Product::active()->where('is_combo', true)->with('comboItems.product')->orderBy('sort')->orderBy('id')->paginate(16)]);
    }

    public function brands()
    {
        return view('shop.brands', ['brands' => Brand::where('is_active', true)->withCount(['products' => fn ($q) => $q->active()])->orderBy('sort')->get()]);
    }

    public function brand(string $slug)
    {
        $brand = Brand::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('shop.brand', [
            'brand' => $brand,
            'seoOf' => $brand,
            'products' => $brand->products()->active()->with('comboItems.product')->orderBy('sort')->orderBy('id')->paginate(20),
        ]);
    }

    public function product(string $slug)
    {
        $product = Product::active()->with(['brand', 'categories', 'images', 'comboItems.product'])->where('slug', $slug)->firstOrFail();
        Product::whereKey($product->id)->toBase()->increment('views');
        $reviews = $product->reviews()->where('is_approved', true)->latest()->get();

        return view('shop.product', [
            'product' => $product,
            'seoOf' => $product,
            'schema' => $this->schema($product, $reviews),
            'reviews' => $reviews,
            'average' => round((float) $reviews->avg('rating'), 1),
            'related' => Product::active()->with('comboItems.product')->whereKeyNot($product->id)
                ->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $product->categories->pluck('id')))
                ->orderByDesc('sold')->orderBy('sort')->limit(10)->get(),
            'wished' => auth()->check() && auth()->user()->wishlist()->whereKey($product->id)->exists(),
        ]);
    }

    /** The product for Google, with what it needs to show price, stock, stars and delivery cost in the results. */
    private function schema(Product $product, Collection $reviews): array
    {
        return array_filter([
            '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'sku' => $product->sku ?: (string) $product->id,
            'image' => collect([$product->image, ...$product->images->pluck('path')])->filter()->map(fn ($path) => image_url($path))->values()->all(),
            'description' => trim(strip_tags($product->short_description ?: (string) $product->description)),
            'brand' => $product->brand ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
            'offers' => [
                '@type' => 'Offer', 'url' => $product->url(), 'priceCurrency' => 'BDT', 'price' => $product->price, 'itemCondition' => 'https://schema.org/NewCondition',
                'availability' => 'https://schema.org/'.($product->available() > 0 ? 'InStock' : 'OutOfStock'), 'seller' => ['@id' => url('/').'#shop'],
                'shippingDetails' => ['@type' => 'OfferShippingDetails', 'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => $product->free_delivery ? 0 : (float) setting('shipping_outside', 0), 'currency' => 'BDT'], 'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'BD']],
            ],
            'aggregateRating' => $reviews->isNotEmpty() ? ['@type' => 'AggregateRating', 'ratingValue' => round((float) $reviews->avg('rating'), 1), 'reviewCount' => $reviews->count()] : null,
            'review' => $reviews->take(5)->map(fn ($review) => ['@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $review->name], 'datePublished' => $review->created_at->toDateString(), 'reviewBody' => $review->body, 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $review->rating]])->values()->all() ?: null,
        ]);
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('shop.page', ['page' => $page, 'seoOf' => $page, 'faqs' => $slug === 'faq' ? Faq::where('is_active', true)->orderBy('sort')->orderBy('id')->get() : collect()]);
    }

    public function blog()
    {
        $posts = Post::active()->latest('id')->paginate(12);
        abort_if($posts->isEmpty(), 404);

        return view('shop.blog', compact('posts'));
    }

    public function post(string $slug)
    {
        $post = Post::active()->where('slug', $slug)->firstOrFail();

        return view('shop.post', ['post' => $post, 'seoOf' => $post]);
    }

    private function sectionRows(HomeSection $section): Collection
    {
        $products = Product::active()->with('comboItems.product')->orderBy('sort')->orderBy('id')->limit($section->item_limit);

        return match ($section->type) {
            'top_selling' => $products->where('is_top_selling', true)->get(),
            'combos' => $products->where('is_combo', true)->get(),
            'just_for_you' => $this->suggested()->limit(10)->get(),
            'brands' => Brand::where('is_active', true)->orderBy('sort')->get(),
            'testimonials' => Testimonial::where('is_active', true)->orderBy('sort')->get(),
            'category' => $section->category
                ? $products->where('is_combo', false)->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $section->category->children()->pluck('id')->push($section->category_id)))->get()
                : collect(),
            default => collect(),
        };
    }

    private function suggested()
    {
        return Product::active()->with('comboItems.product')->where('is_combo', false)->orderByDesc('is_suggested')->orderBy('sort')->orderBy('id');
    }
}
