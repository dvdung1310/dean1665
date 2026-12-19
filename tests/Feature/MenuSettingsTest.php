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

    public function test_header_logos_and_texts_are_configurable(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $media=fn(string $name)=>\App\Models\Media::create(['name'=>$name,'file_name'=>$name.'.png','path'=>"media/$name.png",'disk'=>'public','mime_type'=>'image/png','size'=>10]);
        [$left,$right]=[$media('logo-trai-moi'),$media('logo-phai-moi')];
        $reload=function(){(new \App\Providers\AppServiceProvider($this->app))->boot();return $this->get(route('home'))->assertOk();};
        $save=fn(array $fields)=>$this->actingAs($admin)->put(route('admin.settings.update'),['site_name'=>'Dean1665','menu_items'=>[['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>null,'enabled'=>1]]]+$fields)->assertSessionHasNoErrors();

        $reload()->assertSee('Ministry of Education and Training')->assertSee(Setting::HEADER_TEXTS['left'])->assertSee(Setting::HEADER_TEXTS['right']);

        $save(['header_brand_logo_image_id'=>$left->id,'header_right_logo_image_id'=>$right->id,'header_left_text'=>'Chữ trái mới','header_right_text'=>'Chữ phải mới']);
        $reload()->assertSee('logo-trai-moi.png')->assertSee('logo-phai-moi.png')->assertSee('Chữ trái mới')->assertSee('Chữ phải mới')
            ->assertDontSee('Ministry of Education and Training')->assertDontSee(Setting::HEADER_TEXTS['left']);
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('value="Chữ trái mới"',false)->assertSee('name="header_brand_logo_image_id"',false);
        $this->delete(route('admin.media.destroy',$left))->assertSessionHas('error');

        // Link logo: trái mặc định về trang chủ, phải mặc định không có link.
        $reload()->assertSee('<a class="header-partner" href="'.route('home').'">',false)->assertSee('<div class="header-partner"',false);
        $save(['header_left_url'=>'/gioi-thieu','header_right_url'=>'https://novaedu.vn/?a=1&b=2']);
        $reload()->assertSee('<a class="header-partner" href="'.url('/gioi-thieu').'">',false)
            ->assertSee('<a class="header-partner" href="https://novaedu.vn/?a=1&amp;b=2" target="_blank" rel="noopener">',false);
        foreach(['javascript:alert(1)','//evil.example','novaedu.vn'] as $bad){
            $this->put(route('admin.settings.update'),['site_name'=>'Dean1665','menu_items'=>[['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>null,'enabled'=>1]],'header_right_url'=>$bad])->assertSessionHasErrors('header_right_url');
        }
        $save(['header_left_url'=>'','header_right_url'=>'']);
        $reload()->assertSee('<a class="header-partner" href="'.route('home').'">',false)->assertDontSee('novaedu.vn/?a=1');

        // Để trống chữ thì ẩn, không quay về chữ mặc định.
        $save(['header_left_text'=>'','header_right_text'=>'']);
        $reload()->assertDontSee('class="header-partner__note',false)->assertSee('Ministry of Education and Training');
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
