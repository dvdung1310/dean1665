<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, Media, Post};
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};

class DashboardController extends Controller
{
    public function __invoke(Request $request, CompetitionTableManager $tables)
    {
        $user = $request->user();
        $competitions = Competition::visibleTo($user)->with('image')->latest()->get()
            ->filter(fn (Competition $competition) => $user->canOpenCompetitionSection($competition, 'statistics'))
            ->map(function(Competition $competition) use ($tables, $user) {
            $names=collect(['projects','rounds','judges','project_judge','scores'])->mapWithKeys(fn($suffix)=>[$suffix=>$tables->table($competition,$suffix)]);
            $canSeeScores = $user->canOpenCompetitionSection($competition, 'scoring');
            if(!$names->every(fn($table)=>Schema::hasTable($table)))return (object)['competition'=>$competition,'ready'=>false,'canSeeScores'=>$canSeeScores,'projects'=>0,'visible'=>0,'semifinal'=>0,'judges'=>0,'assignments'=>0,'scored'=>0,'progress'=>0,'average'=>null,'rounds'=>0,'latest_project'=>null];
            $semifinalId=DB::table($names['rounds'])->where('name','Vòng bán kết')->value('id');
            $assignments=$canSeeScores ? DB::table($names['project_judge'].' as assignment')->join($names['projects'].' as project','project.id','=','assignment.project_id')->when($semifinalId,fn($query)=>$query->where('project.current_round_id',$semifinalId))->count() : 0;
            $scored=$canSeeScores ? DB::table($names['scores'].' as score')->join($names['projects'].' as project','project.id','=','score.project_id')->when($semifinalId,fn($query)=>$query->where('score.round_id',$semifinalId)->where('project.current_round_id',$semifinalId))->whereNotNull('score.total_score')->count() : 0;
            return (object)['competition'=>$competition,'ready'=>true,'canSeeScores'=>$canSeeScores,'projects'=>DB::table($names['projects'])->count(),'visible'=>DB::table($names['projects'])->whereIn('status',['submitted','reviewed'])->count(),'semifinal'=>$semifinalId?DB::table($names['projects'])->where('current_round_id',$semifinalId)->count():0,'judges'=>$canSeeScores ? DB::table($names['judges'])->where('is_active',true)->count() : 0,'assignments'=>$assignments,'scored'=>$scored,'progress'=>$assignments?min(100,round($scored/$assignments*100)):0,'average'=>$canSeeScores && $semifinalId ? DB::table($names['scores'])->where('round_id',$semifinalId)->avg('total_score') : null,'rounds'=>DB::table($names['rounds'])->count(),'latest_project'=>$user->canOpenCompetitionSection($competition, 'projects') ? DB::table($names['projects'])->whereNotNull('submitted_at')->latest('submitted_at')->first(['id','title','submitted_at']) : null];
        });
        $assignments=$competitions->sum('assignments');
        $summary=(object)['competitions'=>$competitions->count(),'active'=>$competitions->filter(fn($item)=>$item->competition->is_active)->count(),'projects'=>$competitions->sum('projects'),'semifinal'=>$competitions->sum('semifinal'),'judges'=>$competitions->sum('judges'),'assignments'=>$assignments,'scored'=>$competitions->sum('scored'),'progress'=>$assignments?round($competitions->sum('scored')/$assignments*100):0];
        return view('admin.dashboard',['posts'=>Post::count(),'media'=>Media::count(),'competitions'=>$competitions,'summary'=>$summary]);
    }
}
