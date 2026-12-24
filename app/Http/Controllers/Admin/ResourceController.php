<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\AdminResources;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    public function index(Request $request, string $resource)
    {
        $config = AdminResources::get($resource);
        $search = Str::limit((string) $request->string('q'), 80, '');
        $sortable = isset($config['columns']['sort']);
        $rows = $config['model']::query()->with($config['with'] ?? [])
            ->when($search !== '', fn ($q) => $q->where($config['search'], 'like', "%{$search}%"))
            ->when($resource === 'menu-items', fn ($q) => $q->orderBy('location'))
            ->when($sortable, fn ($q) => $q->orderBy('sort')->orderBy('id'), fn ($q) => $q->latest('id'))
            ->paginate(25)->withQueryString();

        return view('admin.resource.index', compact('config', 'rows', 'search'));
    }

    public function create(Request $request, string $resource)
    {
        $config = AdminResources::get($resource);
        $row = new $config['model'];
        foreach ($config['fields'] as $field) {
            $row->{$field[0]} = $config['defaults'][$field[0]] ?? ($field[0] === 'is_active' ? true : (['item_limit' => 10, 'rating' => 5][$field[0]] ?? null));
        }
        // A link such as "Set up this company" or "Make a redirect" brings the first values along.
        foreach (['name', 'api_url', 'from_path'] as $name) {
            if (in_array($name, array_column($config['fields'], 0), true) && is_string($request->query($name))) {
                $row->{$name} = Str::limit($request->query($name), 190, '');
            }
        }

        return view('admin.resource.form', compact('config', 'row'));
    }

    public function edit(string $resource, int $id)
    {
        $config = AdminResources::get($resource);

        return view('admin.resource.form', ['config' => $config, 'row' => $config['model']::findOrFail($id)]);
    }

    public function store(Request $request, string $resource)
    {
        $config = AdminResources::get($resource);

        return $this->save($request, $config, new $config['model']);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $config = AdminResources::get($resource);

        return $this->save($request, $config, $config['model']::findOrFail($id));
    }

    public function destroy(string $resource, int $id)
    {
        $config = AdminResources::get($resource);
        $config['model']::findOrFail($id)->delete();

        return redirect()->route('admin.resource.index', $resource)->with('ok', $config['single'].' deleted');
    }

    private function save(Request $request, array $config, Model $row)
    {
        $rules = [];
        foreach ($config['fields'] as [$name, , $type, $rule]) {
            if ($type === 'image') {
                $rules[$name] = [in_array('required', $rule, true) && ! $row->{$name} ? 'required' : 'nullable', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];
            } elseif ($type !== 'checkbox') {
                $rules[$name] = $rule;
            }
            if ($name === 'from_path') {
                $request->merge([$name => '/'.trim((string) $request->string($name), "/ \t")]);
            }
        }
        $table = $row->getTable();
        if (isset($config['upper'])) {
            $request->merge([$config['upper'] => strtoupper((string) $request->string($config['upper']))]);
        }
        foreach (array_filter([isset($config['slug']) ? 'slug' : null, $config['unique'] ?? null]) as $unique) {
            $rules[$unique][] = Rule::unique($table, $unique)->ignore($row->getKey());
        }

        $data = $request->validate($rules);
        foreach ($config['fields'] as [$name, , $type]) {
            if ($type === 'checkbox') {
                $data[$name] = $request->boolean($name);
            } elseif ($type === 'image') {
                unset($data[$name]);
                if ($request->hasFile($name)) {
                    $data[$name] = 'uploads/'.$request->file($name)->store($config['key'], 'uploads');
                }
            } elseif ($type === 'secret' && blank($data[$name] ?? null)) {
                // Left empty: the saved one stays.
                unset($data[$name]);
            } elseif ($type === 'number' && ($data[$name] ?? null) === null && in_array($name, ['sort', 'min_order'], true)) {
                $data[$name] = 0;
            }
        }
        if (isset($config['slug']) && empty($data['slug'])) {
            $data['slug'] = $this->slug($data[$config['slug']], $table, $row->getKey());
        }
        if ($row instanceof Category && $row->exists && ! empty($data['parent_id'])) {
            $this->refuseLoop($row, (int) $data['parent_id']);
        }
        if (($data['type'] ?? null) === 'percent' && $data['value'] > 100) {
            throw ValidationException::withMessages(['value' => 'A percent cannot be above 100.']);
        }
        $row->fill($data)->save();

        return redirect()->route('admin.resource.index', $config['key'])->with('ok', $config['single'].' saved');
    }

    private function refuseLoop(Category $row, int $parentId): void
    {
        for ($seen = 0; $parentId && $seen < 20; $seen++) {
            if ($parentId === $row->id) {
                throw ValidationException::withMessages(['parent_id' => 'A category cannot be inside itself.']);
            }
            $parentId = (int) Category::whereKey($parentId)->value('parent_id');
        }
    }

    public static function slug(string $text, string $table, mixed $ignore = null): string
    {
        $base = Str::limit(Str::slug($text), 90, '') ?: Str::lower(Str::random(8));
        $slug = $base;
        for ($i = 2; DB::table($table)->where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
