<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionCategory, ProjectReview, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class RegistrationReportTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;

    private CompetitionTableManager $tables;

    protected function setUp(): void
    {
        parent::setUp();
        $this->competition = Competition::create(['name' => 'SVS 2027', 'slug' => 'svs-2027', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
    }

    public function test_summary_and_internal_editions_of_registration_list(): void
    {
        $category = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Kỹ thuật', 'sort_order' => 1]);
        $audience = $this->competition->audiences()->create(['name' => 'THPT']);
        $projects = $this->tables->table($this->competition, 'projects');
        $id = DB::table($projects)->insertGetId([
            'code' => 'DA-01', 'title' => '=HYPERLINK("x")', 'category_id' => $category->id, 'audience_id' => $audience->id,
            'status' => 'reviewed', 'submitted_at' => '2027-03-02 08:15:00',
            'data' => json_encode([
                'institution' => ['id' => 1, 'name' => 'THPT Chu Văn An'], 'province' => ['id' => 2, 'name' => 'Sở GD&ĐT Hà Nội'],
                'officer' => ['name' => 'Cán bộ B', 'position' => 'Phó hiệu trưởng', 'unit' => 'THPT Chu Văn An', 'phone' => '0911', 'email' => 'canbo@example.com'],
                'leader' => ['name' => 'Trưởng nhóm A'],
                'mentors' => [['name' => 'Thầy C', 'unit' => 'THPT Chu Văn An', 'role' => 'Hướng dẫn chính']],
            ], JSON_UNESCAPED_UNICODE),
        ]);
        DB::table($projects)->insert(['code' => 'DA-02', 'title' => 'Hồ sơ nháp', 'status' => 'draft']);
        DB::table($this->tables->table($this->competition, 'members'))->insert([
            ['project_id' => $id, 'name' => 'Trưởng nhóm A', 'role' => 'leader', 'phone' => '0900', 'email' => 'leader@example.com', 'data' => json_encode(['birth_date' => '2009-05-01', 'class' => '11A1'])],
            ['project_id' => $id, 'name' => 'Thành viên D', 'role' => 'member', 'phone' => null, 'email' => null, 'data' => json_encode(['team_role' => 'Lập trình'])],
        ]);
        $review = ProjectReview::create(['competition_id' => $this->competition->id, 'project_id' => $id, 'decision' => 'valid']);
        $review->events()->create(['action' => 'supplemented']);

        // Người chỉ có quyền Quản lý dự án: xuất được bản tổng hợp, không thấy/không tải được bản nội bộ.
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::create(['name' => 'Dự án', 'slug' => 'du-an', 'permissions' => ['competition.'.$this->competition->id.'.projects']]));
        $this->actingAs($staff)->get(route('admin.competitions.projects.index', $this->competition))->assertOk()
            ->assertSee('01. Danh sách hồ sơ đăng ký/tiếp nhận')->assertDontSee('bản nội bộ');
        $this->get(route('admin.competitions.reports.registrations', [$this->competition, 'ban' => 'noi-bo']))->assertForbidden();

        $summary = $this->download(route('admin.competitions.reports.registrations', $this->competition));
        $sheet = $summary->getSheet(0);
        $this->assertSame('DANH SÁCH HỒ SƠ ĐĂNG KÝ/TIẾP NHẬN', $sheet->getCell('A1')->getValue());
        $this->assertSame('M', $sheet->getHighestDataColumn());
        $this->assertSame(7, $sheet->getHighestDataRow());
        $this->assertSame(['Mã hồ sơ', 'Tên dự án', 'Khối / đối tượng', 'Lĩnh vực', 'Đơn vị đăng ký dự thi', 'Đơn vị cử dự án', 'Trưởng nhóm', 'Số thành viên', 'Người hướng dẫn', 'Ngày/giờ nộp', 'Tình trạng hồ sơ', 'Phiên bản nộp'],
            $sheet->rangeToArray('B5:M5')[0]);
        // Hồ sơ nộp có thời gian xếp sau hồ sơ nháp (chưa nộp) theo thứ tự nộp.
        $row = $sheet->rangeToArray('B7:M7', null, false, false)[0];
        $this->assertSame(['DA-01', '=HYPERLINK("x")', 'THPT', 'Kỹ thuật', 'THPT Chu Văn An', 'Sở GD&ĐT Hà Nội', 'Trưởng nhóm A', 2, 'Thầy C (THPT Chu Văn An)'], array_slice($row, 0, 9));
        $this->assertSame('s', $sheet->getCell('C7')->getDataType());
        $this->assertSame('02/03/2027 08:15', $sheet->getCell('K7')->getFormattedValue());
        $this->assertSame(['Hợp lệ', 'Lần 2 (bổ sung lần 1)'], [$row[10], $row[11]]);
        $this->assertSame(['Nháp – chưa nộp', '—'], [$sheet->getCell('L6')->getValue(), $sheet->getCell('M6')->getValue()]);
        $this->assertStringNotContainsString('leader@example.com', $this->allText($summary));
        $this->assertSame('Thống kê', $summary->getSheet(1)->getTitle());
        $this->assertSame(['Danh sách hồ sơ', 'Thống kê', 'LV1. Kỹ thuật', 'LV2. (Chưa chọn)', 'ĐT1. THPT', 'ĐT2. (Chưa chọn)'], $summary->getSheetNames());
        $group = $summary->getSheetByName('LV1. Kỹ thuật');
        $this->assertSame([6, 1, 'DA-01'], [$group->getHighestDataRow(), $group->getCell('A6')->getValue(), $group->getCell('B6')->getValue()]);
        $this->assertStringContainsString('Lĩnh vực: Kỹ thuật', $group->getCell('A1')->getValue());
        $this->assertSame('DA-02', $summary->getSheetByName('ĐT2. (Chưa chọn)')->getCell('B6')->getValue());

        // Quản trị viên tải bản nội bộ có thông tin cá nhân.
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $internal = $this->download(route('admin.competitions.reports.registrations', [$this->competition, 'ban' => 'noi-bo', 'status' => 'reviewed']));
        $sheet = $internal->getSheet(0);
        $this->assertSame(6, $sheet->getHighestDataRow());
        $this->assertStringContainsString('BẢN NỘI BỘ', $sheet->getCell('A3')->getValue());
        $this->assertStringContainsString('Trạng thái: Thẩm định', $sheet->getCell('A3')->getValue());
        $this->assertSame(['01/05/2009', '0900', 'leader@example.com', '11A1'], $sheet->rangeToArray('N6:Q6')[0]);
        $this->assertStringContainsString('2. Thành viên D – — – — – Lập trình', $sheet->getCell('R6')->getValue());
        $this->assertSame('1. Thầy C – THPT Chu Văn An – Hướng dẫn chính', $sheet->getCell('S6')->getValue());
        $this->assertSame(['Cán bộ B', 'Phó hiệu trưởng, THPT Chu Văn An', '0911', 'canbo@example.com'], $sheet->rangeToArray('T6:W6')[0]);
    }

    public function test_filtered_export_uses_page_filters_order_and_visible_columns(): void
    {
        $category = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Kỹ thuật', 'sort_order' => 1]);
        $projects = $this->tables->table($this->competition, 'projects');
        $round = DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id');
        $officer = User::factory()->create();
        $add = fn (string $code, string $title, string $status = 'submitted') => DB::table($projects)->insertGetId([
            'code' => $code, 'title' => $title, 'category_id' => $category->id, 'status' => $status, 'submitted_by' => $officer->id,
            'current_round_id' => $round, 'submitted_at' => '2027-03-02 08:15:00',
            'data' => json_encode(['institution' => ['name' => 'THPT Chu Văn An'], 'province' => ['name' => 'Sở Hà Nội'], 'leader' => ['name' => 'Trưởng nhóm A'],
                'mentors' => [['name' => 'Thầy C'], ['name' => 'Cô D']], 'officer' => ['name' => 'Cán bộ B']]),
        ]);
        $low = $add('DA-01', '=1+1');
        $high = $add('DA-02', 'Điểm cao');
        $add('DA-03', 'Hồ sơ nháp', 'draft');
        $judge = DB::table($this->tables->table($this->competition, 'judges'))->insertGetId(['name' => 'Giám khảo A', 'year' => 2027]);
        foreach ([$low => 40, $high => 90.5] as $id => $score) {
            DB::table($this->tables->table($this->competition, 'scores'))->insert(['project_id' => $id, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => $score]);
        }
        $filters = ['competition' => $this->competition, 'status' => 'submitted', 'sort' => 'score_desc'];
        $url = fn (array $extra = []) => route('admin.competitions.projects.export-filtered', $filters + $extra);

        $user = User::factory()->create();
        $this->actingAs($user)->get($url())->assertForbidden();
        $user->roles()->attach(Role::create(['name' => 'Dự án', 'slug' => 'du-an', 'permissions' => ['competition.'.$this->competition->id.'.projects']]));
        $this->actingAs($user->fresh())->get(route('admin.competitions.projects.index', $filters))->assertOk()
            ->assertSee('Xuất theo bộ lọc')->assertSee($url())
            ->assertSee('<td data-col="leader">Trưởng nhóm A</td>', false)->assertSee('<td data-col="state">Đã nộp – chờ tiếp nhận</td>', false);

        // Cột theo thứ tự trên trang, Tiêu đề luôn có, khóa lạ bị bỏ qua.
        $book = $this->download($url(['cols' => 'score,submitted,mentors,leader,code,round,province,manager,action,secret']));
        $sheet = $book->getSheet(0);
        $this->assertSame(['STT', 'Mã hồ sơ', 'Tiêu đề', 'Tỉnh/Thành phố', 'Trưởng nhóm', 'Người hướng dẫn', 'Các vòng thi', 'TK quản lý', 'Thời gian nộp', 'Điểm'], $sheet->rangeToArray('A5:J5')[0]);
        $this->assertSame(['J', 7], [$sheet->getHighestDataColumn(), $sheet->getHighestDataRow()]);
        $this->assertSame([1, 'DA-02', 'Điểm cao', 'Sở Hà Nội', 'Trưởng nhóm A', "Thầy C\nCô D", 'Vòng bán kết', $officer->id."\nCán bộ B"], array_slice($sheet->rangeToArray('A6:J6', null, false, false)[0], 0, 8));
        $this->assertSame(['02/03/2027 08:15', '90.5'], [$sheet->getCell('I6')->getFormattedValue(), $sheet->getCell('J6')->getFormattedValue()]);
        $this->assertSame(['=1+1', 's'], [$sheet->getCell('C7')->getValue(), $sheet->getCell('C7')->getDataType()]);
        $this->assertStringContainsString('Trạng thái: Nộp chính thức', $sheet->getCell('A3')->getValue());
        $this->assertSame(['Theo bộ lọc', 'LV1. Kỹ thuật', 'ĐT1. (Chưa chọn)'], $book->getSheetNames());

        // Bỏ tích hết: chỉ còn Tiêu đề.
        $this->assertSame('B', $this->download($url(['cols' => 'title']))->getSheet(0)->getHighestDataColumn());
    }

    public function test_role_can_be_granted_internal_export_per_competition(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Nội bộ', 'slug' => 'noi-bo', 'permissions' => [
            'competition.'.$this->competition->id.'.projects', 'competition.'.$this->competition->id.'.export_personal',
        ]]));
        $this->actingAs($user)->get(route('admin.competitions.projects.index', $this->competition))->assertSee('bản nội bộ');
        $this->get(route('admin.competitions.reports.registrations', [$this->competition, 'ban' => 'noi-bo']))->assertOk()
            ->assertDownload();

        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.roles.create'))->assertOk()
            ->assertSee('Xuất Excel bản nội bộ (có thông tin cá nhân)');
    }

    private function download(string $url): Spreadsheet
    {
        $response = $this->get($url)->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'report-');
        file_put_contents($path, $response->streamedContent());
        try {
            return IOFactory::load($path);
        } finally {
            unlink($path);
        }
    }

    private function allText(Spreadsheet $book): string
    {
        return collect($book->getAllSheets())->map(fn ($s) => json_encode($s->toArray(null, false, false), JSON_UNESCAPED_UNICODE))->implode(' ');
    }
}
