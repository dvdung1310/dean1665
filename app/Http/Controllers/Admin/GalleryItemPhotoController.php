<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryItem;
use App\Models\GalleryItemPhoto;
use Illuminate\Http\Request;

class GalleryItemPhotoController extends Controller
{
    public function store(Request $request, GalleryCategory $galleryCategory, GalleryItem $item)
    {
        $request->validate([
            'media_ids'   => 'required|array',
            'media_ids.*' => 'exists:media,id',
        ]);

        $maxOrder = $item->photos()->max('sort_order') ?? 0;

        foreach ($request->media_ids as $i => $mediaId) {
            // Bỏ qua nếu đã tồn tại
            if ($item->photos()->where('media_id', $mediaId)->exists()) continue;

            GalleryItemPhoto::create([
                'gallery_item_id' => $item->id,
                'media_id'        => $mediaId,
                'sort_order'      => $maxOrder + $i + 1,
            ]);
        }

        return back()->with('success', 'Đã thêm ' . count($request->media_ids) . ' ảnh.');
    }

    public function destroy(GalleryCategory $galleryCategory, GalleryItem $item, GalleryItemPhoto $photo)
    {
        $photo->delete();

        return back()->with('success', 'Đã xóa ảnh.');
    }
}
