<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Services\CompetitionTableManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EvaluationCriterionController extends Controller
{
    public function index(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        $rounds=$this->defaultRounds($competition,$tables);
        $audiences=$competition->audiences()->get();
        $roundId=(int)($request->integer('round_id') ?: ($rounds->first()->id ?? 0));
        $audienceId=(int)($request->integer('audience_id') ?: ($audiences->first()->id ?? 0));
        $round=$rounds->firstWhere('id',$roundId);
        $criteria=$round ? $this->criteria($round) : [];
        $filtered=array_values(array_filter($criteria,fn($item)=>(int)($item['audience_id']??0)===$audienceId));

        return view('admin.competitions.criteria.index',[
            'competition'=>$competition,
            'rounds'=>$rounds,
            'audiences'=>$audiences,
            'selectedRound'=>$round,
            'selectedAudience'=>$audiences->firstWhere('id',$audienceId),
            'criteria'=>$filtered,
            'tree'=>$this->tree($filtered),
            'parentOptions'=>$this->parentOptions($filtered),
            'rootTotal'=>collect($filtered)->whereNull('parent_id')->sum(fn($item)=>(float)$item['max_score']),
        ]);
    }

    public function store(Request $request, Competition $competition, CompetitionTableManager $tables)
    {
        if(!$request->has('round_ids'))$request->merge(['round_ids'=>[$request->input('round_id')]]);
        if(!$request->has('audience_ids'))$request->merge(['audience_ids'=>[$request->input('audience_id')]]);
        $data=$request->validate([
            'round_ids'=>['required','array','min:1'],'round_ids.*'=>['integer',Rule::in($this->defaultRounds($competition,$tables)->pluck('id')->all())],
            'audience_ids'=>['required','array','min:1'],'audience_ids.*'=>['integer',Rule::exists('competition_audiences','id')->where('competition_id',$competition->id)],
            'parent_id'=>['nullable','uuid'],'name'=>['required','string','max:255'],'description'=>['nullable','string','max:2000'],'max_score'=>['required','numeric','min:0','max:100000'],'sort_order'=>['nullable','integer','min:0','max:10000'],
        ]);
        $roundIds=collect($data['round_ids'])->map(fn($id)=>(int)$id)->unique();$audienceIds=collect($data['audience_ids'])->map(fn($id)=>(int)$id)->unique();
        abort_if(filled($data['parent_id']??null)&&($roundIds->count()>1||$audienceIds->count()>1),422,'Chỉ có thể chọn tiêu chí cha khi thêm cho một vòng và một nhóm đối tượng.');
        foreach($roundIds as $roundId){$round=$this->round($competition,$roundId,$tables);$criteria=$this->criteria($round);foreach($audienceIds as $audienceId){$this->assertParent($criteria,$data['parent_id']??null,$audienceId);$criteria[]=['id'=>(string)Str::uuid(),'audience_id'=>$audienceId,'parent_id'=>$data['parent_id']??null,'name'=>$data['name'],'description'=>$data['description']??null,'max_score'=>(float)$data['max_score'],'sort_order'=>(int)($data['sort_order']??0)];}$this->save($competition,$roundId,$criteria,$tables);}
        return back()->with('success','Đã thêm tiêu chí đánh giá.');
    }

    public function update(Request $request, Competition $competition, string $criterion, CompetitionTableManager $tables)
    {
        $data=$this->validateData($request,$competition,$tables);
        $round=$this->round($competition,(int)$data['round_id'],$tables);
        $criteria=$this->criteria($round);
        $index=array_search($criterion,array_column($criteria,'id'),true);abort_if($index===false,404);
        abort_unless((int)($criteria[$index]['audience_id']??0)===(int)$data['audience_id'],422);
        $this->assertParent($criteria,$data['parent_id']??null,(int)$data['audience_id'],$criterion);
        $criteria[$index]=array_merge($criteria[$index],[
            'parent_id'=>$data['parent_id']??null,
            'name'=>$data['name'],
            'description'=>$data['description']??null,
            'max_score'=>(float)$data['max_score'],
            'sort_order'=>(int)($data['sort_order']??0),
        ]);
        $this->save($competition,(int)$round->id,$criteria,$tables);
        return back()->with('success','Đã cập nhật tiêu chí đánh giá.');
    }

    public function destroy(Request $request, Competition $competition, string $criterion, CompetitionTableManager $tables)
    {
        $data=$request->validate(['round_id'=>['required','integer']]);
        $round=$this->round($competition,(int)$data['round_id'],$tables);
        $criteria=$this->criteria($round);
        abort_unless(collect($criteria)->contains(fn($item)=>($item['id']??null)===$criterion),404);
        $remove=[$criterion];
        do {
            $before=count($remove);
            foreach($criteria as $item)if(in_array($item['parent_id']??null,$remove,true))$remove[]=$item['id'];
            $remove=array_values(array_unique($remove));
        } while(count($remove)>$before);
        $criteria=array_values(array_filter($criteria,fn($item)=>!in_array($item['id'],$remove,true)));
        $this->save($competition,(int)$round->id,$criteria,$tables);
        return back()->with('success',count($remove)>1?'Đã xóa tiêu chí và toàn bộ tiêu chí con.':'Đã xóa tiêu chí đánh giá.');
    }

    private function validateData(Request $request, Competition $competition, CompetitionTableManager $tables): array
    {
        return $request->validate([
            'round_id'=>['required','integer',Rule::in($this->defaultRounds($competition,$tables)->pluck('id')->all())],
            'audience_id'=>['required','integer',Rule::exists('competition_audiences','id')->where('competition_id',$competition->id)],
            'parent_id'=>['nullable','uuid'],
            'name'=>['required','string','max:255'],
            'description'=>['nullable','string','max:2000'],
            'max_score'=>['required','numeric','min:0','max:100000'],
            'sort_order'=>['nullable','integer','min:0','max:10000'],
        ]);
    }

    private function round(Competition $competition,int $id,CompetitionTableManager $tables): object
    {
        $round=$this->defaultRounds($competition,$tables)->firstWhere('id',$id);abort_unless($round,404);return $round;
    }
    private function defaultRounds(Competition $competition,CompetitionTableManager $tables)
    {
        $order=array_flip(CompetitionTableManager::DEFAULT_ROUNDS);
        return DB::table($tables->table($competition,'rounds'))->whereIn('name',CompetitionTableManager::DEFAULT_ROUNDS)->get()->sortBy(fn($round)=>$order[$round->name])->values();
    }
    private function criteria(object $round): array { return json_decode($round->criteria ?: '[]',true) ?: []; }
    private function save(Competition $competition,int $roundId,array $criteria,CompetitionTableManager $tables): void
    {
        DB::table($tables->table($competition,'rounds'))->where('id',$roundId)->update(['criteria'=>json_encode(array_values($criteria),JSON_UNESCAPED_UNICODE),'updated_at'=>now()]);
    }
    private function assertParent(array $criteria,?string $parentId,int $audienceId,?string $currentId=null): void
    {
        if(!$parentId)return;
        $items=collect($criteria)->keyBy('id');$parent=$items->get($parentId);
        abort_unless($parent&&(int)($parent['audience_id']??0)===$audienceId,422,'Tiêu chí cha không hợp lệ.');
        abort_if($parentId===$currentId,422,'Tiêu chí không thể là cha của chính nó.');
        $cursor=$parent;
        while($cursor){abort_if(($cursor['id']??null)===$currentId,422,'Không thể chuyển tiêu chí vào một tiêu chí con của nó.');$cursor=$items->get($cursor['parent_id']??null);}
    }
    private function tree(array $items,?string $parentId=null): array
    {
        $children=array_values(array_filter($items,fn($item)=>($item['parent_id']??null)===$parentId));
        usort($children,fn($a,$b)=>[$a['sort_order']??0,$a['name']]<=>[$b['sort_order']??0,$b['name']]);
        return array_map(function($item)use($items){$item['children']=$this->tree($items,$item['id']);return $item;},$children);
    }
    private function parentOptions(array $items): array
    {
        $options=[];$walk=function(array $nodes,int $depth=0)use(&$walk,&$options){foreach($nodes as $node){$options[]=['id'=>$node['id'],'label'=>str_repeat('— ',$depth).$node['name']];$walk($node['children'],$depth+1);}};$walk($this->tree($items));return $options;
    }
}
