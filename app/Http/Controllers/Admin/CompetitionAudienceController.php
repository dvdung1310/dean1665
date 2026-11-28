<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Competition,CompetitionAudience};
use Illuminate\Http\Request;
class CompetitionAudienceController extends Controller
{
    public function store(Request $request,Competition $competition){$data=$request->validate(['name'=>'required|string|max:150','description'=>'nullable|string|max:1000']);$competition->audiences()->create($data);return back()->with('success','Đã thêm đối tượng dự thi.');}
    public function destroy(Competition $competition,CompetitionAudience $audience){abort_unless($audience->competition_id===$competition->id,404);$audience->delete();return back()->with('success','Đã xóa đối tượng dự thi.');}
}
