<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Honor;
use App\Models\HonorType;
use App\Models\Media;
use Illuminate\Http\Request;

class HonorController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['type', 'year', 'q']);

        $honors = Honor::with(['image', 'honorType'])
            ->when($filters['type'] ?? null, fn($q, $v) => $q->where('honor_type_id', $v))
            ->when($filters['year'] ?? null, fn($q, $v) => $q->where('year', $v))
            ->when($filters['q'] ?? null, fn($q, $v) => $q->where('title', 'like', "%{$v}%"))
            ->orderBy('year', 'desc')
            ->orderBy('sort_order')
            ->paginate(20)
            ->withQueryString();

        $honorTypes = HonorType::active()->orderBy('sort_order')->get();
        $years = Honor::distinct()->orderByDesc('year')->pluck('year');

        return view('admin.honors.index', compact('honors', 'honorTypes', 'years', 'filters'));
    }

    public function create()
    {
        $media = Media::orderBy('created_at', 'desc')->get();
        $years = range(date('Y') + 100, 1900);
        $honorTypes = HonorType::active()->orderBy('sort_order')->get();
        
        return view('admin.honors.form', [
            'honor' => new Honor(),
            'media' => $media,
            'years' => $years,
            'honorTypes' => $honorTypes,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'honor_type_id' => 'required|exists:honor_types,id',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 100),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image_id' => 'nullable|exists:media,id',
            'link' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Honor::create($validated);

        return redirect()
            ->route('admin.honors.index')
            ->with('success', 'Vinh danh đã được tạo thành công!');
    }

    public function edit(Honor $honor)
    {
        $media = Media::orderBy('created_at', 'desc')->get();
        $years = range(date('Y') + 100, 1900);
        $honorTypes = HonorType::active()->orderBy('sort_order')->get();
        
        return view('admin.honors.form', [
            'honor' => $honor,
            'media' => $media,
            'years' => $years,
            'honorTypes' => $honorTypes,
        ]);
    }

    public function update(Request $request, Honor $honor)
    {
        $validated = $request->validate([
            'honor_type_id' => 'required|exists:honor_types,id',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 100),
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image_id' => 'nullable|exists:media,id',
            'link' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $honor->update($validated);

        return redirect()
            ->route('admin.honors.index')
            ->with('success', 'Vinh danh đã được cập nhật thành công!');
    }

    public function destroy(Honor $honor)
    {
        $honor->delete();

        return redirect()
            ->route('admin.honors.index')
            ->with('success', 'Vinh danh đã được xóa thành công!');
    }
}
