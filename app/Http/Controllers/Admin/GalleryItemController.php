<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\Media;
use Illuminate\Http\Request;

class GalleryItemController extends Controller
{
    public function index(GalleryCategory $galleryCategory)
    {
        $items = $galleryCategory->items()
            ->with('image')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20);

        return view('admin.gallery-items.index', compact('galleryCategory', 'items'));
    }

    public function create(GalleryCategory $galleryCategory)
    {
        return view('admin.gallery-items.form', [
            'galleryCategory' => $galleryCategory,
            'item'            => new GalleryItem(),
            'media'           => Media::latest()->get(),
        ]);
    }

    public function store(Request $request, GalleryCategory $galleryCategory)
    {
        $data = $this->validated($request);
        $data['gallery_category_id'] = $galleryCategory->id;
        $data['is_active'] = $request->boolean('is_active');

        $item = GalleryItem::create($data);

        return redirect()->route('admin.gallery-categories.items.edit', [$galleryCategory, $item])
            ->with('success', 'Đã tạo ảnh. Bạn có thể thêm ảnh vào thư viện bên dưới.');
    }

    public function edit(GalleryCategory $galleryCategory, GalleryItem $item)
    {
        return view('admin.gallery-items.form', [
            'galleryCategory' => $galleryCategory,
            'item'            => $item->load('photos.media'),
            'media'           => Media::latest()->get(),
        ]);
    }

    public function update(Request $request, GalleryCategory $galleryCategory, GalleryItem $item)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $item->update($data);

        return redirect()->route('admin.gallery-categories.items.index', $galleryCategory)
            ->with('success', 'Đã cập nhật ảnh.');
    }

    public function destroy(GalleryCategory $galleryCategory, GalleryItem $item)
    {
        $item->delete();

        return redirect()->route('admin.gallery-categories.items.index', $galleryCategory)
            ->with('success', 'Đã xóa ảnh.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'image_id'   => 'nullable|exists:media,id',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
