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
        $savedMenu=json_decode(Setting::where('key','menu.items')->value('value'),true);
        $this->assertCount(1,$savedMenu);
        $this->assertSame('home',$savedMenu[0]['id']);
        $this->get(route('admin.settings.edit'))->assertOk()->assertDontSee('/cham-thi/'.$competition->slug);
        $this->refreshApplication();
        $this->get(route('home'))->assertOk()->assertDontSee('/cham-thi/'.$competition->slug);
    }

    public function test_saving_menu_keeps_labels_order_and_parent_items(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);

        $this->actingAs($admin)->put(route('admin.settings.update'),[
            'site_name'=>'Dean1665',
            'menu_items'=>[
                ['id'=>'news','label'=>'Tin mới','url'=>'/tin-tuc-su-kien','parent_id'=>null,'enabled'=>1],
                ['id'=>'archive','label'=>'Kho tin','url'=>'/kho-tin','parent_id'=>'news','enabled'=>0],
            ],
        ])->assertSessionHasNoErrors();

        $savedMenu=json_decode(Setting::where('key','menu.items')->value('value'),true);
        $this->assertCount(2,$savedMenu);
        $this->assertSame('Tin mới',$savedMenu[0]['label']);
        $this->assertSame(0,$savedMenu[0]['order']);
        $this->assertSame('news',$savedMenu[1]['parent_id']);
        $this->assertFalse($savedMenu[1]['enabled']);
    }

    public function test_missing_menu_items_does_not_erase_saved_menu(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $menu='[{"id":"news","label":"Tin mới","url":"/tin-tuc-su-kien","parent_id":null,"enabled":true,"order":0}]';
        Setting::put('menu','menu.items',$menu);

        $this->actingAs($admin)->put(route('admin.settings.update'),[
            'site_name'=>'Dean1665',
        ])->assertSessionHasErrors('menu_items');

        $this->assertSame($menu,Setting::where('key','menu.items')->value('value'));
    }

    public function test_empty_saved_menu_displays_defaults_for_recovery(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        Setting::put('menu','menu.items','[]');

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('name="menu_items[0][label]"',false)
            ->assertSee('value="Trang chủ"',false);
        $this->get(route('home'))->assertOk()->assertSee('Tin tức');
    }
}
