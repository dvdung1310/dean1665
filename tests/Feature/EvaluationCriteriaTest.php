<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EvaluationCriteriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_unlimited_hierarchical_criteria_by_round_and_audience(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create(['name'=>'SVS 2027','slug'=>'svs-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $audience=CompetitionAudience::create(['competition_id'=>$competition->id,'name'=>'Sinh viên']);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);
        $roundId=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');

        $this->actingAs($admin)->post(route('admin.competitions.criteria.store',$competition),[
            'round_id'=>$roundId,'audience_id'=>$audience->id,'name'=>'Tính sáng tạo','max_score'=>30,'sort_order'=>1,
        ])->assertSessionHasNoErrors();
        $criteria=$this->criteria($competition,$roundId,$tables);$parentId=$criteria[0]['id'];

        $this->post(route('admin.competitions.criteria.store',$competition),[
            'round_id'=>$roundId,'audience_id'=>$audience->id,'parent_id'=>$parentId,'name'=>'Tính mới','max_score'=>15,'sort_order'=>1,
        ])->assertSessionHasNoErrors();
        $criteria=$this->criteria($competition,$roundId,$tables);$childId=$criteria[1]['id'];

        $this->post(route('admin.competitions.criteria.store',$competition),[
            'round_id'=>$roundId,'audience_id'=>$audience->id,'parent_id'=>$childId,'name'=>'Khác biệt với giải pháp hiện có','max_score'=>5,'sort_order'=>1,
        ])->assertSessionHasNoErrors();

        $this->get(route('admin.competitions.criteria.index',[$competition,'round_id'=>$roundId,'audience_id'=>$audience->id]))
            ->assertOk()->assertSee('Tính sáng tạo')->assertSee('Tính mới')->assertSee('Khác biệt với giải pháp hiện có');
        $this->assertCount(3,$this->criteria($competition,$roundId,$tables));
    }

    public function test_parent_cannot_be_moved_below_its_descendant_and_deleting_parent_removes_branch(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create(['name'=>'SVS 2027','slug'=>'svs-2027','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $audience=CompetitionAudience::create(['competition_id'=>$competition->id,'name'=>'Sinh viên']);
        $tables=app(CompetitionTableManager::class);$tables->provision($competition);
        $roundId=DB::table($tables->table($competition,'rounds'))->where('name','Vòng bán kết')->value('id');
        $parentId='11111111-1111-4111-8111-111111111111';$childId='22222222-2222-4222-8222-222222222222';
        DB::table($tables->table($competition,'rounds'))->where('id',$roundId)->update(['criteria'=>json_encode([
            ['id'=>$parentId,'audience_id'=>$audience->id,'parent_id'=>null,'name'=>'Cha','max_score'=>20,'sort_order'=>0],
            ['id'=>$childId,'audience_id'=>$audience->id,'parent_id'=>$parentId,'name'=>'Con','max_score'=>10,'sort_order'=>0],
        ])]);

        $this->actingAs($admin)->put(route('admin.competitions.criteria.update',[$competition,$parentId]),[
            'round_id'=>$roundId,'audience_id'=>$audience->id,'parent_id'=>$childId,'name'=>'Cha','max_score'=>20,'sort_order'=>0,
        ])->assertStatus(422);
        $this->delete(route('admin.competitions.criteria.destroy',[$competition,$parentId]),['round_id'=>$roundId])->assertSessionHasNoErrors();
        $this->assertSame([],$this->criteria($competition,$roundId,$tables));
    }

    private function criteria(Competition $competition,int $roundId,CompetitionTableManager $tables): array
    {
        return json_decode(DB::table($tables->table($competition,'rounds'))->where('id',$roundId)->value('criteria'),true) ?: [];
    }
}
