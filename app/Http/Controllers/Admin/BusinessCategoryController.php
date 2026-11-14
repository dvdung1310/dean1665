<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessCategory;
use App\Models\Media;
use Illuminate\Http\Request;

class BusinessCategoryController extends Controller
{
    public function index()
    {
        $categories = BusinessCategory::with('image')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);
        
        return view('admin.business-categories.index', compact('categories'));
    }

    public function create()
    {
        $media = Media::orderBy('created_at', 'desc')->get();
        
        return view('admin.business-categories.form', [
            'category' => new BusinessCategory(),
            'media' => $media,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:business_categories,slug',
            'description' => 'nullable|string|max:1000',
            'image_id' => 'nullable|exists:media,id',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        BusinessCategory::create($validated);

        return redirect()
            ->route('admin.business-categories.index')
            ->with('success', 'Loại kinh doanh đã được tạo thành công!');
    }

    public function edit(BusinessCategory $businessCategory)
    {
        $media = Media::orderBy('created_at', 'desc')->get();
        
        return view('admin.business-categories.form', [
            'category' => $businessCategory,
            'media' => $media,
        ]);
    }

    public function update(Request $request, BusinessCategory $businessCategory)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:business_categories,slug,' . $businessCategory->id,
            'description' => 'nullable|string|max:1000',
            'image_id' => 'nullable|exists:media,id',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $businessCategory->update($validated);

        return redirect()
            ->route('admin.business-categories.index')
            ->with('success', 'Loại kinh doanh đã được cập nhật thành công!');
    }

    public function destroy(BusinessCategory $businessCategory)
    {
        $businessCategory->delete();

        return redirect()
            ->route('admin.business-categories.index')
            ->with('success', 'Loại kinh doanh đã được xóa thành công!');
    }
}
