<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $search = Str::limit((string) $request->string('q'), 80, '');
        $show = (string) $request->string('show');
        $category = $request->integer('category');
        $products = Product::with(['brand:id,name', 'categories:id,name', 'comboItems.product'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('sku', 'like', "%{$search}%")))
            ->when($category, fn ($q) => $q->whereHas('categories', fn ($q) => $q->whereKey($category)))
            ->when($show === 'combo', fn ($q) => $q->where('is_combo', true))
            ->when($show === 'low', fn ($q) => $q->where('is_combo', false)->where('stock', '<=', (int) setting('low_stock', 10)))
            ->when($show === 'hidden', fn ($q) => $q->where('is_active', false))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.products.index', compact('products', 'search', 'show', 'category') + ['categories' => Category::orderBy('name')->pluck('name', 'id')]);
    }

    public function create(Request $request)
    {
        return $this->form(new Product(['is_active' => true, 'stock' => 100, 'is_combo' => $request->boolean('combo')]));
    }

    public function edit(Product $product)
    {
        return $this->form($product->load(['categories', 'images', 'comboItems']));
    }

    public function store(Request $request)
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, Product $product)
    {
        return $this->save($request, $product);
    }

    /** Price and stock typed straight into the list. */
    public function quick(Request $request, Product $product)
    {
        $product->update($request->validate(['price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999'], 'stock' => ['sometimes', 'required', 'integer', 'between:0,1000000']]));

        return response()->json(['message' => 'Saved']);
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('ok', 'Product deleted');
    }

    private function form(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::with('parent:id,name')->orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->pluck('name', 'id'),
            'parts' => Product::where('is_combo', false)->orderBy('name')->get(['id', 'name', 'price']),
        ]);
    }

    private function save(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'alpha_dash:ascii', 'max:150', Rule::unique('products')->ignore($product->id)],
            'sku' => ['nullable', 'string', 'max:60'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'compare_price' => ['nullable', 'numeric', 'gt:price', 'max:9999999'],
            'stock' => ['required', 'integer', 'between:0,1000000'],
            'flag' => ['nullable', 'string', 'max:40'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:100000'],
            'sort' => ['nullable', 'integer', 'between:0,9999'],
            'meta_title' => ['nullable', 'string', 'max:100'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'focus_keyword' => ['nullable', 'string', 'max:100'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'canonical_url' => ['nullable', 'url:https,http', 'max:500'],
            'main_image' => [$product->image ? 'nullable' : 'required', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'gallery' => ['nullable', 'array', 'max:10'],
            'gallery.*' => ['mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:categories,id'],
            'parts' => ['nullable', 'array', 'max:20'],
            'parts.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('is_combo', false)],
            'parts.*.quantity' => ['nullable', 'integer', 'between:1,50'],
        ], ['compare_price.gt' => 'The old price must be above the selling price.', 'main_image.required' => 'Please choose a main image.']);

        DB::transaction(function () use ($request, $product, $data) {
            $fields = collect($data)->except(['main_image', 'gallery', 'remove_images', 'categories', 'parts'])->all();
            $fields['sort'] ??= 0;
            $fields['slug'] = $data['slug'] ?? null ?: ResourceController::slug($data['name'], 'products', $product->id);
            foreach (['is_combo', 'free_delivery', 'is_top_selling', 'is_suggested', 'is_active', 'is_noindex'] as $box) {
                $fields[$box] = $request->boolean($box);
            }
            if ($request->hasFile('main_image')) {
                $fields['image'] = 'uploads/'.$request->file('main_image')->store('products', 'uploads');
            }
            $product->fill($fields)->save();
            $product->categories()->sync($data['categories'] ?? []);
            $product->images()->whereIn('id', $data['remove_images'] ?? [])->delete();
            foreach ($request->file('gallery', []) as $index => $file) {
                $product->images()->create(['path' => 'uploads/'.$file->store('products', 'uploads'), 'sort' => 100 + $index]);
            }
            $product->comboItems()->delete();
            if ($fields['is_combo']) {
                foreach ($data['parts'] ?? [] as $part) {
                    if (! empty($part['product_id'])) {
                        $product->comboItems()->create(['product_id' => $part['product_id'], 'quantity' => $part['quantity'] ?? 1]);
                    }
                }
            }
        });

        return redirect()->route('admin.products.edit', $product)->with('ok', 'Product saved');
    }
}
