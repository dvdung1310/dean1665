<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Banner, Media};
use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Str;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::with('image')->latest()->get()]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.banners.index');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->data($request);
        try {
            Banner::create($data);
            return redirect()->route('admin.banners.index')->with('success', 'Đã tải ảnh banner lên thành công.');
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['image' => 'Không thể tải ảnh lên. Vui lòng kiểm tra định dạng ảnh và thử lại.']);
        }
    }

    public function edit(Banner $banner): RedirectResponse
    {
        return redirect()->route('admin.banners.index');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $this->data($request, $banner);
        try {
            $banner->update($data);
            return redirect()->route('admin.banners.index')->with('success', 'Đã thay ảnh banner thành công.');
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['image' => 'Không thể thay ảnh. Vui lòng kiểm tra định dạng ảnh và thử lại.']);
        }
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();
        return back()->with('success', 'Đã xóa banner.');
    }

    private function data(Request $request, ?Banner $banner = null): array
    {
        $validated = $request->validate([
            'image' => [$banner ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
        ], [
            'image.required' => 'Vui lòng chọn ảnh banner.',
            'image.image' => 'File đã chọn không phải là ảnh hợp lệ.',
            'image.mimes' => 'Ảnh banner chỉ hỗ trợ JPG, PNG hoặc WEBP.',
            'image.max' => 'Ảnh banner không được lớn hơn 50MB.',
        ]);

        if (! isset($validated['image'])) {
            return [];
        }

        $file = $validated['image'];
        $storedName = Str::uuid().'.'.$file->extension();
        $path = $file->storeAs('media/'.date('Y/m'), $storedName, 'public');
        $media = Media::create([
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_name' => $file->getClientOriginalName(),
            'path' => $path,
            'disk' => 'public',
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'alt_text' => 'Ảnh banner',
        ]);

        return [
            'image_id' => $media->id,
            'placement' => 'home',
            'display_mode' => 'image_only',
            'title' => '',
            'text_color' => 'dark',
            'sort_order' => $banner?->sort_order ?? ((int) Banner::max('sort_order') + 1),
            'is_active' => true,
        ];
    }
}
