<?php

namespace Tests\Feature;

use App\Models\{Competition, Setting, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleted_competition_menu_item_is_not_added_back(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create([
            'name'=>'Cuộc thi cần ẩn',
            'slug'=>'cuoc-thi-can-an',
            'submission_starts_at'=>now()->subDay(),
            'submission_ends_at'=>now()->addMonth(),
            'is_active'=>true,
        ]);

        $this->actingAs($admin)->put(route('admin.settings.update'),[
            'site_name'=>'Dean1665',
            'menu_items'=>[
                ['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>null,'enabled'=>1],
            ],
        ])->assertSessionHasNoErrors();

        $excluded=json_decode(Setting::where('key','menu.excluded_judge_competitions')->value('value'),true);
        $this->assertContains('judging_competition_'.$competition->id,$excluded);
        $this->get(route('admin.settings.edit'))->assertOk()->assertDontSee('/cham-thi/'.$competition->slug);
        $this->refreshApplication();
        $this->get(route('home'))->assertOk()->assertDontSee('/cham-thi/'.$competition->slug);
    }
}
