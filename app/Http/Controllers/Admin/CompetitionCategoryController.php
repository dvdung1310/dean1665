<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Competition,CompetitionCategory};
use Illuminate\Http\Request;
class CompetitionCategoryController extends Controller
{
    public function store(Request $request,Competition $competition){$data=$request->validate(['name'=>'required|string|max:150','description'=>'nullable|string|max:1000']);$competition->categories()->create($data);return back()->with('success','Đã thêm lĩnh vực dự thi.');}
    public function destroy(Competition $competition,CompetitionCategory $category){abort_unless($category->competition_id===$competition->id,404);$category->delete();return back()->with('success','Đã xóa lĩnh vực dự thi.');}
}
