<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\Media;
use Illuminate\Http\Request;

class GalleryCategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q']);

        $categories = GalleryCategory::with('image')
            ->when($filters['q'] ?? null, fn($q, $v) => $q->where('title', 'like', "%{$v}%"))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.gallery-categories.index', compact('categories', 'filters'));
    }

    public function create()
    {
        return view('admin.gallery-categories.form', [
            'category' => new GalleryCategory(),
            'media'    => Media::latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        GalleryCategory::create($data);

        return redirect()->route('admin.gallery-categories.index')
            ->with('success', 'Đã tạo danh mục hình ảnh.');
    }

    public function edit(GalleryCategory $galleryCategory)
    {
        return view('admin.gallery-categories.form', [
            'category' => $galleryCategory,
            'media'    => Media::latest()->get(),
        ]);
    }

    public function update(Request $request, GalleryCategory $galleryCategory)
    {
        $data = $this->validated($request, $galleryCategory);
        $data['is_active'] = $request->boolean('is_active');

        $galleryCategory->update($data);

        return redirect()->route('admin.gallery-categories.index')
            ->with('success', 'Đã cập nhật danh mục hình ảnh.');
    }

    public function destroy(GalleryCategory $galleryCategory)
    {
        $galleryCategory->delete();

        return redirect()->route('admin.gallery-categories.index')
            ->with('success', 'Đã xóa danh mục hình ảnh.');
    }

    private function validated(Request $request, ?GalleryCategory $category = null): array
    {
        return $request->validate([
            'title'      => 'required|string|max:255',
            'image_id'   => 'nullable|exists:media,id',
            'sort_order' => 'nullable|integer|min:0',
        ]) + ['sort_order' => 0];
    }
}
