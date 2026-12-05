<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Competition,CompetitionAudience};
use Illuminate\Http\Request;
class CompetitionAudienceController extends Controller
{
    public function updateQuota(Request $request, Competition $competition, CompetitionAudience $audience)
    {
        abort_unless($audience->competition_id === $competition->id, 404);
        $data = $request->validate([
            'project_limit' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'extended_project_limit' => $audience->isSchoolAudience() && $request->filled('project_limit')
                ? ['nullable', 'integer', 'gte:project_limit', 'max:65535']
                : ['prohibited'],
        ], [], [
            'project_limit' => 'hạn mức mỗi đơn vị',
            'extended_project_limit' => 'hạn mức mở rộng',
        ]);
        $audience->update([
            'project_limit' => $data['project_limit'] ?? null,
            'extended_project_limit' => $data['extended_project_limit'] ?? null,
        ]);

        return back()->with('success', 'Đã lưu hạn mức dự án.');
    }
    public function store(Request $request,Competition $competition){$data=$request->validate(['name'=>'required|string|max:150','description'=>'nullable|string|max:1000']);$competition->audiences()->create($data);return back()->with('success','Đã thêm đối tượng dự thi.');}
    public function destroy(Competition $competition,CompetitionAudience $audience){abort_unless($audience->competition_id===$competition->id,404);$audience->delete();return back()->with('success','Đã xóa đối tượng dự thi.');}
}
