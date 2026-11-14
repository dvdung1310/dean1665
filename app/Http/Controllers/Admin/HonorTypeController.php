<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HonorType;
use Illuminate\Http\Request;

class HonorTypeController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:7',
        ]);

        $validated['color'] = $validated['color'] ?? '#2366d8';
        $validated['sort_order'] = HonorType::max('sort_order') + 1;
        $validated['is_active'] = true;

        $honorType = HonorType::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'honorType' => [
                    'id' => $honorType->id,
                    'name' => $honorType->name,
                    'color' => $honorType->color,
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Loại vinh danh đã được thêm!');
    }
}
