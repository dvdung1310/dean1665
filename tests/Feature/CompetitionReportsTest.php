<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionCategory, CompetitionResult, ProjectFlag, Role, ScoreSheet, TalentCandidate, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class CompetitionReportsTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;
    private int $audience;
    private array $projects;
    private array $judges;

    protected function setUp(): void
    {
        parent::setUp();
        $this->competition = Competition::create(['name' => 'SVS 2027', 'slug' => 'svs-2027', 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        // MySQL tự commit khi tạo bảng: mở lại transaction để rollback trong controller hoạt động như thật.
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
        $category = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Kỹ thuật', 'sort_order' => 1]);
        $this->audience = $this->competition->audiences()->create(['name' => 'Khối THPT'])->id;

        $criteria = [
            ['id' => 'a', 'name' => 'Tính mới', 'max_score' => 60, 'parent_id' => null, 'sort_order' => 0, 'audience_id' => $this->audience],
            ['id' => 'b', 'name' => 'Khả thi', 'max_score' => 40, 'parent_id' => null, 'sort_order' => 1, 'audience_id' => $this->audience],
            ['id' => 'b1', 'name' => 'Kế hoạch', 'max_score' => 40, 'parent_id' => 'b', 'sort_order' => 0, 'audience_id' => $this->audience],
        ];
        DB::table($this->table('rounds'))->whereIn('name', ['Vòng bán kết', 'Vòng chung kết'])->update(['criteria' => json_encode($criteria)]);
        foreach (['Dự án Ánh Sáng', 'Dự án Bình Minh', '=1+1'] as $i => $title) {
            $this->projects[] = DB::table($this->table('projects'))->insertGetId([
                'code' => 'DA-0'.($i + 1), 'title' => $title, 'status' => 'reviewed', 'submitted_at' => now(), 'audience_id' => $this->audience, 'category_id' => $category->id,
                'current_round_id' => $this->round('Vòng bán kết'),
                'data' => json_encode(['institution' => ['id' => 1, 'name' => 'THPT Chu Văn An'], 'province' => ['id' => 2, 'name' => 'Sở GD&ĐT Hà Nội'],
                    'mentors' => [['name' => 'Cô Hoa', 'unit' => 'THPT Chu Văn An', 'role' => 'Hướng dẫn chính']]], JSON_UNESCAPED_UNICODE),
            ]);
        }
        $this->markProjectsValid($this->competition, ...$this->projects);
        foreach ([['Giám khảo An', 'THPT Chu Văn An'], ['Giám khảo Bảo', 'Đại học X']] as [$name, $unit]) {
            $user = User::factory()->create(['name' => $name, 'is_judge' => true, 'work_unit' => $unit]);
            $this->judges[] = DB::table($this->table('judges'))->insertGetId(['user_id' => $user->id, 'name' => $name, 'year' => 2027, 'is_active' => true]);
        }
        $panel = $this->competition->judgePanels()->create(['name' => 'Tổ 1', 'audience_ids' => [$this->audience], 'category_ids' => []]);
        $panel->members()->createMany([['judge_id' => $this->judges[0], 'role' => 'leader'], ['judge_id' => $this->judges[1], 'role' => 'member']]);
        // Dự án 1: 90 và 60 (TB 75, lệch 30); dự án 2: 85 và 85; dự án 3: được giao nhưng chưa chấm.
        $this->score($this->projects[0], $this->judges[0], 55, 35);
        $this->score($this->projects[0], $this->judges[1], 40, 20);
        $this->score($this->projects[1], $this->judges[0], 50, 35);
        $this->score($this->projects[1], $this->judges[1], 50, 35);
        DB::table($this->table('project_judge'))->insert(['project_id' => $this->projects[2], 'judge_id' => $this->judges[1]]);
        $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Quản trị']));
    }

    public function test_assignment_report_lists_conflicts_and_their_resolution(): void
    {
        $this->get(route('admin.competitions.flags.index', $this->competition))->assertOk()->assertSee('cùng đơn vị THPT Chu Văn An');
        $flag = ProjectFlag::where('type', 'judge_conflict')->where('project_id', $this->projects[0])->firstOrFail();
        $this->patch(route('admin.competitions.flags.update', [$this->competition, $flag]), ['status' => 'cleared', 'note' => 'Không liên quan'])->assertSessionHasNoErrors();

        $rows = $this->rows($this->excel('phan-cong'));
        $this->assertCount(5, $rows);
        $this->assertSame(['Vòng bán kết', 'Tổ 1', 'Giám khảo An', 'THPT Chu Văn An', 'DA-01', 'Dự án Ánh Sáng', 'Khối THPT', 'Kỹ thuật', 'Đã nộp · khóa'], array_slice($rows[0], 1, 9));
        $this->assertStringContainsString('Nghi cùng đơn vị THPT Chu Văn An', $rows[0][10]);
        $this->assertStringContainsString('Đã xác minh – hợp lệ: Không liên quan (Quản trị', $rows[0][11]);
        $bao = collect($rows)->first(fn ($row) => $row[3] === 'Giám khảo Bảo' && $row[5] === 'DA-03');
        $this->assertSame(['=1+1', 'Chưa chấm', null, null], [$bao[6], $bao[9], $bao[10], $bao[11]]);
    }

    public function test_score_summary_ranks_flags_gaps_and_shows_lock_state(): void
    {
        ScoreSheet::create(['competition_id' => $this->competition->id, 'project_id' => $this->projects[1], 'round_id' => $this->round('Vòng bán kết'), 'judge_id' => $this->judges[0], 'status' => 'draft']);
        $book = $this->excel('tong-hop-diem');
        $header = $book->getSheet(0)->rangeToArray('A5:Q5')[0];
        $rows = array_map(fn ($row) => array_combine($header, $row), $this->rows($book));
        $this->assertSame(['DA-02', 'DA-01', 'DA-03'], array_column($rows, 'Mã dự án'));
        $this->assertSame(['1 (tạm tính)', '2', null], array_map(fn ($value) => $value === null ? null : (string) $value, array_column($rows, 'Thứ hạng trong khối')));
        $this->assertEquals([75.0, 30.0], [$rows[1]['Điểm tổng hợp'], $rows[1]['Độ lệch']]);
        $this->assertSame('Cần đối soát (lệch từ 20 điểm)', $rows[1]['Cờ đối soát']);
        $this->assertSame('Chờ xác minh', $rows[1]['Kết quả xử lý']);
        $this->assertNull($rows[0]['Cờ đối soát']);
        $this->assertSame('Chưa khóa – đã nộp 1/2 phiếu', $rows[0]['Trạng thái khóa điểm']);
        $this->assertSame('Đã khóa 2/2 phiếu', $rows[1]['Trạng thái khóa điểm']);
        $detail = $book->getSheetByName('Tiêu chí Khối THPT');
        $this->assertSame(['Tính mới (tối đa 60)', 'Khả thi (tối đa 40)', '– Kế hoạch (tối đa 40)', 'Tổng điểm'], $detail->rangeToArray('E5:H5')[0]);
        // Tiêu chí cha lấy tổng tiêu chí con.
        $this->assertEquals([50, 35, 35, 85], $detail->rangeToArray('E6:H6', null, false, false)[0]);
    }

    public function test_score_sheets_in_word_and_excel(): void
    {
        $params = ['vong' => 'ban-ket', 'judge_id' => $this->judges[1]];
        $book = $this->excel('phieu-cham', $params);
        $this->assertSame(3, $book->getSheetCount());
        $text = $this->text($book);
        foreach (['PHIẾU CHẤM VÒNG BÁN KẾT', 'Mã dự án: DA-01', 'Giám khảo: Giám khảo Bảo – Đại học X', 'Tiểu ban / Tổ: Tổ 1', 'Trạng thái phiếu: Chưa chấm', 'Tổng điểm', '(Ký, ghi rõ họ tên)'] as $expected) {
            $this->assertStringContainsString($expected, $text);
        }
        $word = $this->word('phieu-cham', $params);
        $this->assertStringContainsString('60,00', $word);
        $this->assertStringContainsString('SVS 2027', $word);
        $this->from(route('admin.competitions.reports.index', $this->competition))
            ->get($this->url('phieu-cham', ['vong' => 'chung-ket']))->assertSessionHasErrors('report');
    }

    public function test_final_selection_requires_reason_and_public_list_hides_scores(): void
    {
        $this->put(route('admin.competitions.results.settings', $this->competition), ['final_slots' => [$this->audience => 1], 'award_amounts' => ['first' => 15000000]])->assertSessionHasNoErrors();
        $this->get(route('admin.competitions.results.index', $this->competition))->assertOk()->assertSee('đã duyệt 0/1 suất')->assertSee('85,00');
        $save = fn (array $results) => $this->put(route('admin.competitions.results.update', $this->competition), ['muc' => 'chung-ket', 'results' => $results]);
        $save([$this->projects[0] => ['final_status' => 'approved']])->assertSessionHasErrors('results');
        $save([$this->projects[0] => ['final_status' => 'approved', 'final_note' => 'Bổ sung suất vùng khó khăn'], $this->projects[1] => ['final_status' => 'approved'], $this->projects[2] => ['final_status' => 'proposed', 'final_note' => 'Xem xét']])->assertSessionHasNoErrors();

        // Duyệt vào Chung kết → vòng thi hiện tại chuyển sang Vòng chung kết; dự án chỉ đề xuất vẫn ở Vòng bán kết.
        $roundOf = fn (int $i) => (int) DB::table($this->table('projects'))->where('id', $this->projects[$i])->value('current_round_id');
        $this->assertSame([$this->round('Vòng chung kết'), $this->round('Vòng chung kết'), $this->round('Vòng bán kết')], [$roundOf(0), $roundOf(1), $roundOf(2)]);
        // Bộ lọc kết quả xét, tìm kiếm và sắp xếp theo điểm như trang tổng hợp điểm.
        $index = fn (array $query) => $this->get(route('admin.competitions.results.index', [$this->competition, 'muc' => 'chung-ket'] + $query))->assertOk();
        $index(['status' => 'proposed'])->assertSee('=1+1')->assertDontSee('Dự án Bình Minh');
        $index(['q' => 'Bình Minh'])->assertSee('Dự án Bình Minh')->assertDontSee('Dự án Ánh Sáng');
        $index(['sort' => 'score_asc'])->assertSeeInOrder(['75,00', '85,00']);
        $index([])->assertSee('Giám khảo và điểm chấm');

        $internal = $this->rows($this->excel('xet-chon-chung-ket'));
        $this->assertSame(['DA-02', 1, 1, null, 'Đã duyệt vào Chung kết'], [$internal[0][1], $internal[0][8], $internal[0][9], $internal[0][10], $internal[0][11]]);
        $this->assertSame('Bổ sung suất vùng khó khăn', $internal[1][10]);

        $public = $this->excel('cong-bo-chung-ket');
        $this->assertSame(['STT', 'Tên dự án', 'Khối', 'Lĩnh vực', 'Đơn vị cử dự án'], $public->getSheet(0)->rangeToArray('A5:E5')[0]);
        $this->assertSame([[1, 'Dự án Ánh Sáng', 'Khối THPT', 'Kỹ thuật', 'Sở GD&ĐT Hà Nội'], [2, 'Dự án Bình Minh', 'Khối THPT', 'Kỹ thuật', 'Sở GD&ĐT Hà Nội']], array_slice($this->rows($public), 0, 2));
        foreach ([$this->text($public), $this->word('cong-bo-chung-ket')] as $text) {
            $this->assertStringContainsString('Dự án Ánh Sáng', $text);
            foreach (['DA-01', '75', 'hạng', 'vùng khó khăn', '=1+1'] as $secret) $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_awards_budget_and_mentors(): void
    {
        foreach ([0, 1] as $i) CompetitionResult::create(['competition_id' => $this->competition->id, 'project_id' => $this->projects[$i], 'final_status' => 'approved']);
        $save = fn (array $results) => $this->put(route('admin.competitions.results.update', $this->competition), ['muc' => 'giai-thuong', 'results' => $results])->assertSessionHasNoErrors();
        $save([
            $this->projects[0] => ['award_level' => 'first', 'award_form' => 'Bằng khen', 'award_status' => 'approved', 'award_source' => 'state'],
            $this->projects[1] => ['award_level' => 'second', 'award_status' => 'proposed'],
        ]);
        // Đổi cấu hình sau khi duyệt không làm đổi mức của giải đã duyệt.
        $this->put(route('admin.competitions.results.settings', $this->competition), ['award_amounts' => ['first' => 99, 'second' => 12000000]])->assertSessionHasNoErrors();

        $budget = $this->excel('kinh-phi');
        $this->assertSame([['Giải Nhất', 1, 15000000, 15000000, 15000000, 0], ['Tổng cộng', 1, null, 15000000, 15000000, 0]], array_slice($this->rows($budget), 0, 2));
        $detail = $this->rows($budget, 1);
        $this->assertSame([12000000, null, null, 'Đề xuất'], array_slice($detail[1], 8, 4));

        $save([$this->projects[1] => ['award_level' => 'second', 'award_status' => 'approved']]);
        // Còn giải chưa xác nhận nguồn thì không tách NSNN/tài trợ.
        $budget = $this->excel('kinh-phi');
        $this->assertSame('D', $budget->getSheet(0)->getHighestDataColumn(5));
        $this->assertSame(['Tổng cộng', 2, null, 27000000], $this->rows($budget)[2]);

        $appendix = $this->word('phu-luc-khen-thuong');
        $this->assertStringContainsString('Giải Nhất', $appendix);
        foreach (['Điểm', 'Thứ hạng', '15.000.000'] as $secret) $this->assertStringNotContainsString($secret, $appendix);
        $this->assertSame('Đã phê duyệt', $this->rows($this->excel('xet-giai'))[0][11]);

        $mentors = $this->excel('nguoi-huong-dan', ['pham-vi' => 'dat-giai', 'ket-qua' => 1]);
        $this->assertSame(['Cô Hoa', 'THPT Chu Văn An', 'Hướng dẫn chính', 'DA-01', 'Dự án Ánh Sáng', 'Khối THPT', 'Kỹ thuật', 'Giải Nhất'], array_slice($this->rows($mentors)[0], 1));
        $this->assertSame([1, 'Cô Hoa', 'THPT Chu Văn An', "Dự án Ánh Sáng\nDự án Bình Minh", "Giải Nhất\nGiải Nhì"], $this->rows($mentors, 1)[0]);
        $this->assertStringNotContainsString('Giải Nhất', $this->text($this->excel('nguoi-huong-dan')));

        $statistics = $this->excel('thong-ke');
        $overview = array_column($this->rows($statistics), 1, 0);
        $this->assertSame([1, 3, 3, 2, 2], [$overview['Số đơn vị đăng ký (có hồ sơ đã nộp)'], $overview['Số hồ sơ đã nộp'], $overview['Hồ sơ Hợp lệ'], $overview['Dự án đã duyệt vào Chung kết'], $overview['Giải thưởng đã phê duyệt']]);
        $this->assertSame(['Vòng bán kết', 3, 5, 4, 1, 2], $this->rows($statistics, 3)[0]);
        $this->assertStringContainsString('BIÊN BẢN HỌP', $this->word('bien-ban-hop'));
    }

    public function test_talent_pool_scoring_and_public_list(): void
    {
        $member = DB::table($this->table('members'))->insertGetId(['project_id' => $this->projects[0], 'name' => 'Nguyễn Văn Tài', 'role' => 'leader', 'data' => json_encode(['school' => 'THPT Chu Văn An'])]);
        $outsider = DB::table($this->table('members'))->insertGetId(['project_id' => $this->projects[1], 'name' => 'Trần Ngoài Chung Kết', 'role' => 'member']);
        // Chỉ thí sinh của dự án vào Chung kết mới được tìm và đề xuất.
        $this->get(route('admin.competitions.talent.index', [$this->competition, 'q' => 'ánh sáng']))->assertOk()->assertDontSee('Nguyễn Văn Tài');
        CompetitionResult::create(['competition_id' => $this->competition->id, 'project_id' => $this->projects[0], 'final_status' => 'approved']);
        $this->get(route('admin.competitions.talent.index', [$this->competition, 'q' => 'ánh sáng']))->assertOk()->assertDontSee('Nguyễn Văn Tài');
        $judge = DB::table($this->table('judges'))->value('id');
        DB::table($this->table('final_judge'))->insert(['project_id' => $this->projects[0], 'judge_id' => $judge]);
        \App\Models\TalentProjectPick::create(['competition_id' => $this->competition->id, 'project_id' => $this->projects[0], 'judge_id' => $judge]);
        $this->get(route('admin.competitions.talent.index', [$this->competition, 'q' => 'ánh sáng']))->assertOk()->assertSee('Nguyễn Văn Tài');
        $this->post(route('admin.competitions.talent.store', $this->competition), ['member_id' => $outsider])->assertStatus(422);
        $criteria = collect(range(1, 5))->map(fn ($i) => ['name' => 'Tiêu chí '.$i, 'max' => 20, 'indicators' => $i === 1 ? 'Chủ động đề xuất giải pháp mới' : ''])->all();
        $this->put(route('admin.competitions.talent.criteria', $this->competition), ['criteria' => $criteria])->assertSessionHasNoErrors();
        $this->post(route('admin.competitions.talent.store', $this->competition), ['member_id' => $member])->assertSessionHasNoErrors();
        $candidate = TalentCandidate::firstOrFail();
        $url = route('admin.competitions.talent.update', [$this->competition, $candidate]);
        $data = ['school' => 'THPT Chu Văn An', 'role' => 'Trưởng nhóm', 'evidence' => 'Bằng sáng chế', 'highlights' => 'Thuyết trình thuyết phục', 'comments' => 'Nhận xét riêng', 'votes_for' => 7, 'votes_total' => 9, 'scores' => [18, 17, 16, 15, 14], 'status' => 'approved'];
        $this->put($url, ['votes_for' => 10] + $data)->assertSessionHasErrors('votes_for');
        $this->put($url, ['scores' => [21]] + $data)->assertSessionHasErrors('scores.0');
        $this->put($url, $data)->assertSessionHasNoErrors();

        $row = $this->rows($this->excel('talent-pool'))[0];
        $this->assertSame('Nguyễn Văn Tài', $row[1]);
        $this->assertSame('Thuyết trình thuyết phục', $row[8]);
        $this->assertEquals(80, $row[14]);
        $this->assertEqualsWithDelta(7 / 9, $row[15], 0.0001);
        $form = $this->word('phieu-ca-nhan', ['candidate_id' => $candidate->id]);
        foreach (['77,8% (7/9 phiếu)', '80,00/100 điểm', 'Thuyết trình thuyết phục', 'Chủ động đề xuất giải pháp mới'] as $text) $this->assertStringContainsString($text, $form);
        $this->get(route('admin.competitions.talent.index', $this->competition))->assertSee('Chủ động đề xuất giải pháp mới')->assertSee('80,00/100 điểm');
        foreach ([$this->text($this->excel('cong-bo-talent-pool')), $this->word('cong-bo-talent-pool')] as $text) {
            $this->assertStringContainsString('Nguyễn Văn Tài', $text);
            foreach (['Điểm', 'Nhận xét riêng', 'Bằng sáng chế', 'Thuyết trình thuyết phục', 'biểu quyết', 'học bổng'] as $secret) $this->assertStringNotContainsString($secret, $text);
        }
    }

    public function test_each_report_checks_its_own_permission(): void
    {
        $prefix = 'competition.'.$this->competition->id.'.';
        $this->actingAs($this->staff([$prefix.'reports']));
        $this->get(route('admin.competitions.reports.index', $this->competition))->assertOk()->assertSee('Danh sách phân công giám khảo')->assertDontSee('Bảng tổng hợp và đối soát điểm');
        $this->get($this->url('cong-bo-chung-ket'))->assertOk()->assertDownload();
        foreach (['phieu-cham', 'tong-hop-diem', 'xet-chon-chung-ket', 'xet-giai', 'talent-pool', 'phieu-ca-nhan', 'kinh-phi'] as $report) $this->get($this->url($report))->assertForbidden();
        $this->get($this->url('khong-co'))->assertNotFound();
        $this->get(route('admin.competitions.results.index', $this->competition))->assertForbidden();

        // Người đề xuất không tự phê duyệt, không sửa được mục đã duyệt hay cấu hình.
        $this->actingAs($this->staff([$prefix.'submissions.results.propose']));
        $save = fn (string $status) => $this->put(route('admin.competitions.results.update', $this->competition), ['muc' => 'chung-ket', 'results' => [$this->projects[0] => ['final_status' => $status]]]);
        $save('approved')->assertSessionHasErrors('results');
        $save('proposed')->assertSessionHasNoErrors();
        $this->put(route('admin.competitions.results.settings', $this->competition), ['award_amounts' => ['first' => 1]])->assertForbidden();
        CompetitionResult::query()->update(['final_status' => 'approved']);
        $save('rejected')->assertSessionHasErrors('results');
    }

    private function staff(array $permissions): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Vai trò '.uniqid(), 'slug' => uniqid(), 'permissions' => $permissions]));

        return $user;
    }

    private function score(int $project, int $judge, float $a, float $b1): void
    {
        DB::table($this->table('project_judge'))->insert(['project_id' => $project, 'judge_id' => $judge]);
        DB::table($this->table('scores'))->insert(['project_id' => $project, 'round_id' => $this->round('Vòng bán kết'), 'judge_id' => $judge, 'criteria_scores' => json_encode(['a' => $a, 'b1' => $b1]), 'total_score' => $a + $b1, 'submitted_at' => now()]);
    }

    private function table(string $name): string { return $this->tables->table($this->competition, $name); }

    private function round(string $name): int { return (int) DB::table($this->table('rounds'))->where('name', $name)->value('id'); }

    private function url(string $report, array $params = []): string { return route('admin.competitions.reports.download', [$this->competition, $report] + $params); }

    private function excel(string $report, array $params = []): Spreadsheet
    {
        return IOFactory::load($this->get($this->url($report, $params + ['dinh-dang' => 'xlsx']))->assertOk()->baseResponse->getFile()->getPathname(), 0, ['Xlsx']);
    }

    /** Nội dung chữ của tệp Word; đồng thời kiểm tra XML hợp lệ. */
    private function word(string $report, array $params = []): string
    {
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($this->get($this->url($report, $params + ['dinh-dang' => 'docx']))->assertOk()->baseResponse->getFile()->getPathname()) === true);
        $document = new \DOMDocument();
        $this->assertTrue($document->loadXML($zip->getFromName('word/document.xml')));

        return $document->textContent;
    }

    /** Các dòng dữ liệu của bảng không có phần thông tin (tiêu đề ở dòng 5). */
    private function rows(Spreadsheet $book, int $sheet = 0): array
    {
        $sheet = $book->getSheet($sheet);

        return array_values(array_filter($sheet->rangeToArray('A6:'.$sheet->getHighestDataColumn(5).$sheet->getHighestDataRow(), null, false, false), fn ($row) => array_filter($row, fn ($value) => $value !== null)));
    }

    private function text(Spreadsheet $book): string
    {
        return collect($book->getAllSheets())->map(fn ($sheet) => json_encode($sheet->toArray(null, false, false), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->implode(' ');
    }
}
