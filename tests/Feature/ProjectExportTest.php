<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionCategory, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProjectExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_scoped_scoring_export_uses_the_page_filters_and_preserves_numeric_scores(): void
    {
        $competition = Competition::create([
            'name' => 'SVS 2027', 'slug' => 'svs-2027',
            'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth(),
        ]);
        $tables = app(CompetitionTableManager::class);
        $tables->provision($competition);
        $round = DB::table($tables->table($competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id');
        $projects = DB::table($tables->table($competition, 'projects'));
        $matching = $projects->insertGetId(['code' => 'DA-01', 'title' => '=1+1', 'status' => 'submitted']);
        $projects->insert(['code' => 'DA-02', 'title' => 'Dự án khác', 'status' => 'submitted']);
        $this->markProjectsValid($competition, $matching);
        $judges = DB::table($tables->table($competition, 'judges'));
        $judge = $judges->insertGetId(['name' => 'Giám khảo A', 'year' => 2027]);
        $pendingJudge = $judges->insertGetId(['name' => 'Giám khảo B', 'year' => 2027]);
        DB::table($tables->table($competition, 'project_judge'))->insert([
            ['project_id' => $matching, 'judge_id' => $judge],
            ['project_id' => $matching, 'judge_id' => $pendingJudge],
        ]);
        DB::table($tables->table($competition, 'scores'))->insert([
            'project_id' => $matching, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => 0,
        ]);

        $user = User::factory()->create();
        $url = route('admin.competitions.scoring.export', ['competition' => $competition, 'judge_id' => $judge]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $user->roles()->attach(Role::create([
            'name' => 'Tổng hợp điểm SVS', 'slug' => 'tong-hop-diem-svs',
            'permissions' => ['competition.'.$competition->id.'.scoring'],
        ]));
        $this->actingAs($user->fresh())->get(route('admin.competitions.scoring.index', ['competition' => $competition, 'judge_id' => $judge]))
            ->assertOk()->assertSee($url)->assertSee('Xuất Excel')->assertDontSee('Dự án khác');
        $response = $this->get($url);
        $response->assertOk()->assertDownload('tong-hop-diem-'.$competition->id.'.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporary = tempnam(sys_get_temp_dir(), 'scores-export-');
        try {
            file_put_contents($temporary, $response->streamedContent());
            $sheet = IOFactory::load($temporary)->getActiveSheet();
            $this->assertSame(3, $sheet->getHighestDataRow());
            $this->assertSame('=1+1', $sheet->getCell('B3')->getValue());
            $this->assertSame('s', $sheet->getCell('B3')->getDataType());
            $this->assertStringContainsString('Giám khảo B: Chưa chấm', $sheet->getCell('E3')->getValue());
            $this->assertSame('n', $sheet->getCell('F3')->getDataType());
            $this->assertEquals(0, $sheet->getCell('F3')->getValue());
            $this->assertSame('0.00', $sheet->getStyle('F3')->getNumberFormat()->getFormatCode());
            $this->assertSame('A2:F3', $sheet->getAutoFilter()->getRange());
        } finally {
            unlink($temporary);
        }
    }

    public function test_scoring_page_sorts_by_average_score_with_unscored_projects_last(): void
    {
        $competition = Competition::create([
            'name' => 'SVS 2028', 'slug' => 'svs-2028',
            'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth(),
        ]);
        $tables = app(CompetitionTableManager::class);
        $tables->provision($competition);
        $round = DB::table($tables->table($competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id');
        $projects = DB::table($tables->table($competition, 'projects'));
        $low = $projects->insertGetId(['code' => 'DA-01', 'title' => 'Dự án điểm thấp', 'status' => 'submitted']);
        $high = $projects->insertGetId(['code' => 'DA-02', 'title' => 'Dự án điểm cao', 'status' => 'submitted']);
        $none = $projects->insertGetId(['code' => 'DA-03', 'title' => 'Dự án chưa chấm', 'status' => 'submitted']);
        $this->markProjectsValid($competition, $low, $high, $none);
        $judge = DB::table($tables->table($competition, 'judges'))->insertGetId(['name' => 'Giám khảo A', 'year' => 2028]);
        DB::table($tables->table($competition, 'scores'))->insert([
            ['project_id' => $low, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => 40],
            ['project_id' => $high, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => 90],
        ]);
        $user = User::factory()->create();
        $user->roles()->attach(Role::create([
            'name' => 'Tổng hợp điểm', 'slug' => 'tong-hop-diem-2028',
            'permissions' => ['competition.'.$competition->id.'.scoring'],
        ]));
        $page = fn (string $sort) => $this->actingAs($user->fresh())
            ->get(route('admin.competitions.scoring.index', ['competition' => $competition, 'sort' => $sort]))->assertOk();

        $page('score_desc')->assertSeeInOrder(['Dự án điểm cao', 'Dự án điểm thấp', 'Dự án chưa chấm'])->assertSee('Bộ lọc');
        $page('score_asc')->assertSeeInOrder(['Dự án điểm thấp', 'Dự án điểm cao', 'Dự án chưa chấm']);

        // Trang quản lý dự án hiển thị dự án chưa chấm là 0 điểm nên sắp xếp cũng tính là 0.
        $admin = User::factory()->create(['is_admin' => true]);
        $list = fn (string $sort) => $this->actingAs($admin)
            ->get(route('admin.competitions.projects.index', ['competition' => $competition, 'sort' => $sort]))->assertOk();
        $list('score_asc')->assertSeeInOrder(['Dự án chưa chấm', 'Dự án điểm thấp', 'Dự án điểm cao']);
        $list('score_desc')->assertSeeInOrder(['Dự án điểm cao', 'Dự án điểm thấp', 'Dự án chưa chấm']);
    }

    public function test_admin_exports_only_projects_matching_the_current_filters(): void
    {
        $admin=User::factory()->create(['is_admin'=>true]);
        $competition=Competition::create(['name'=>'SV Startup','slug'=>'sv-startup','submission_starts_at'=>now()->subDay(),'submission_ends_at'=>now()->addMonth(),'is_active'=>true]);
        $category=CompetitionCategory::create(['competition_id'=>$competition->id,'name'=>'Công nghệ','sort_order'=>1]);
        $tables=app(CompetitionTableManager::class);
        $tables->provision($competition);
        $projects=$tables->table($competition,'projects');
        $long=CompetitionCategory::create(['competition_id'=>$competition->id,'name'=>'Giáo dục/văn hóa: du lịch, tài chính và dịch vụ','sort_order'=>2]);
        $audience=$competition->audiences()->create(['name'=>'Khối THPT']);
        DB::table($projects)->insert(['code'=>'DA-00','title'=>'Dự án giáo dục','category_id'=>$long->id,'audience_id'=>$audience->id,'status'=>'submitted','created_at'=>now()->subDay(),'updated_at'=>now()]);
        $matching=DB::table($projects)->insertGetId(['code'=>'DA-01','title'=>'Dự án xuất hiện','category_id'=>$category->id,'status'=>'submitted','data'=>json_encode([
            'officer' => ['name' => 'Nguyễn Văn A'],
            'mentors' => [['name' => 'Nguyễn Minh An', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn']],
        ]),'created_at'=>now(),'updated_at'=>now()]);
        DB::table($projects)->insert(['code'=>'DA-02','title'=>'Dự án bị ẩn','category_id'=>$category->id,'status'=>'hidden','created_at'=>now(),'updated_at'=>now()]);
        $judge=DB::table($tables->table($competition,'judges'))->insertGetId(['name'=>'Giám khảo A','email'=>'judge@example.com','year'=>2027,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
        DB::table($tables->table($competition,'project_judge'))->insert(['project_id'=>$matching,'judge_id'=>$judge,'created_at'=>now(),'updated_at'=>now()]);

        $response=$this->actingAs($admin)->get(route('admin.competitions.projects.export',[$competition,'status'=>'submitted']));
        $response->assertOk()->assertHeader('content-type','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporary=tempnam(sys_get_temp_dir(),'project-export-');
        file_put_contents($temporary,$response->streamedContent());
        $book=IOFactory::load($temporary);
        $sheet=$book->getActiveSheet();
        $values=collect($sheet->toArray())->flatten()->implode('|');
        @unlink($temporary);

        $this->assertStringContainsString('Dự án xuất hiện',$values);
        $this->assertStringContainsString('Giám khảo A',$values);
        $this->assertSame('Người hướng dẫn 1', $sheet->getCell('R2')->getValue());
        $this->assertSame('Nguyễn Minh An', $sheet->getCell('R5')->getValue());
        $this->assertSame('Trường A', $sheet->getCell('S5')->getValue());
        $this->assertSame('Hướng dẫn chuyên môn', $sheet->getCell('T5')->getValue());
        $this->assertStringNotContainsString('Dự án bị ẩn',$values);
        $this->assertSame('thin',$sheet->getStyle('A4')->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame('808080',$sheet->getStyle('B4')->getBorders()->getRight()->getColor()->getRGB());
        $this->assertTrue($sheet->getShowGridlines());

        // Mỗi lĩnh vực / đối tượng có dự án là một tab, đánh số lại từ 1.
        $this->assertSame(['Danh sách dự án','LV1. Công nghệ','LV2. Giáo dục văn hóa du lịch,…','ĐT1. Khối THPT','ĐT2. (Chưa chọn)'],$book->getSheetNames());
        $technology=$book->getSheetByName('LV1. Công nghệ');
        $this->assertSame([1,'Dự án xuất hiện'],[$technology->getCell('A4')->getValue(),$technology->getCell('B4')->getValue()]);
        $this->assertSame('Nguyễn Minh An',$technology->getCell('R4')->getValue());
        $this->assertSame(4,$technology->getHighestDataRow());
        $this->assertSame('Dự án giáo dục',$book->getSheetByName('ĐT1. Khối THPT')->getCell('B4')->getValue());
    }
}
