<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HonorIndividual;
use App\Models\Honor;
use App\Models\Media;
use Illuminate\Http\Request;

class HonorIndividualController extends Controller
{
    public function index($honorId)
    {
        $honor = Honor::with(['honorType', 'individuals.image'])->findOrFail($honorId);
        $individuals = $honor->individuals()->orderBy('sort_order')->paginate(20);
        
        return view('admin.honor-individuals.index', compact('honor', 'individuals'));
    }

    public function create($honorId)
    {
        $honor = Honor::with('honorType')->findOrFail($honorId);
        $media = Media::orderBy('created_at', 'desc')->get();
        
        return view('admin.honor-individuals.form', [
            'honor' => $honor,
            'individual' => new HonorIndividual(['honor_id' => $honorId]),
            'media' => $media,
        ]);
    }

    public function store(Request $request, $honorId)
    {
        $honor = Honor::findOrFail($honorId);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:255',
            'detail' => 'nullable|string',
            'image_id' => 'nullable|exists:media,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['honor_id'] = $honorId;
        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        HonorIndividual::create($validated);

        return redirect()
            ->route('admin.honors.individuals.index', $honorId)
            ->with('success', 'Cá nhân đã được thêm thành công!');
    }

    public function edit($honorId, HonorIndividual $individual)
    {
        $honor = Honor::with('honorType')->findOrFail($honorId);
        $media = Media::orderBy('created_at', 'desc')->get();
        
        return view('admin.honor-individuals.form', [
            'honor' => $honor,
            'individual' => $individual,
            'media' => $media,
        ]);
    }

    public function update(Request $request, $honorId, HonorIndividual $individual)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'position' => 'nullable|string|max:255',
            'detail' => 'nullable|string',
            'image_id' => 'nullable|exists:media,id',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $individual->update($validated);

        return redirect()
            ->route('admin.honors.individuals.index', $honorId)
            ->with('success', 'Cá nhân đã được cập nhật thành công!');
    }

    public function destroy($honorId, HonorIndividual $individual)
    {
        $individual->delete();

        return redirect()
            ->route('admin.honors.individuals.index', $honorId)
            ->with('success', 'Cá nhân đã được xóa thành công!');
    }
}
