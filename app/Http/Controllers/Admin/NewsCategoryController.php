<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class NewsCategoryController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');
        $categories = NewsCategory::with('parent')
            ->when($q, fn($query) => $query->where('name', 'like', "%{$q}%"))
            ->orderByRaw('COALESCE(parent_id, id)')
            ->orderBy('sort_order')
            ->paginate(20)
            ->withQueryString();

        $total   = NewsCategory::count();
        $active  = NewsCategory::where('is_active', true)->count();
        $parents = NewsCategory::whereNull('parent_id')->count();

        return view('admin.news-categories.index', compact('categories', 'q', 'total', 'active', 'parents'));
    }

    public function create()
    {
        return view('admin.news-categories.form', [
            'category' => new NewsCategory(),
            'tree'     => NewsCategory::flatTree(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        NewsCategory::create($data);

        return redirect()->route('admin.news-categories.index')
            ->with('success', 'Đã tạo danh mục.');
    }

    public function edit(NewsCategory $newsCategory)
    {
        return view('admin.news-categories.form', [
            'category'  => $newsCategory,
            'tree'      => NewsCategory::flatTree($newsCategory->id),
            'postCount' => $newsCategory->posts()->count(),
        ]);
    }

    public function update(Request $request, NewsCategory $newsCategory)
    {
        $data = $this->validated($request, $newsCategory);
        $data['is_active'] = $request->boolean('is_active');
        $newsCategory->update($data);

        return redirect()->route('admin.news-categories.index')
            ->with('success', 'Đã cập nhật danh mục.');
    }

    public function destroy(NewsCategory $newsCategory)
    {
        // Chuyển con về root trước khi xóa
        NewsCategory::where('parent_id', $newsCategory->id)
            ->update(['parent_id' => $newsCategory->parent_id]);

        $newsCategory->delete();

        return redirect()->route('admin.news-categories.index')
            ->with('success', 'Đã xóa danh mục.');
    }

    private function validated(Request $request, ?NewsCategory $category = null): array
    {
        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'slug'       => ['nullable', 'string', 'max:255',
                Rule::unique('news_categories', 'slug')->ignore($category?->id)],
            'parent_id'  => ['nullable', 'exists:news_categories,id'],
            'sort_order' => 'nullable|integer|min:0',
        ], [
            'name.required' => 'Vui lòng nhập tên danh mục.',
            'slug.unique'   => 'Đường dẫn này đã được dùng cho danh mục khác.',
        ]);

        // Không cho chọn chính nó hoặc danh mục con của nó làm cha (tránh vòng lặp cây).
        if ($category && filled($data['parent_id'] ?? null) && in_array((int) $data['parent_id'], $category->descendantIdsWithSelf(), true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'Không thể chọn chính danh mục này hoặc danh mục con của nó làm danh mục cha.']);
        }

        $data['slug']       = Str::slug(($data['slug'] ?? null) ?: $data['name']);
        validator(['slug' => $data['slug']], ['slug' => ['required', Rule::unique('news_categories', 'slug')->ignore($category?->id)]], [
            'slug.required' => 'Không tạo được đường dẫn từ tên này, vui lòng nhập slug.',
            'slug.unique'   => 'Đường dẫn này đã được dùng cho danh mục khác.',
        ])->validate();
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
