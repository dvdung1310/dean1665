<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionCategory, ProjectReview, Role, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class EligibilityReportTest extends TestCase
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

    public function test_exports_review_results_for_the_current_filter(): void
    {
        $category = CompetitionCategory::create(['competition_id' => $this->competition->id, 'name' => 'Kỹ thuật', 'sort_order' => 1]);
        $audience = $this->competition->audiences()->create(['name' => 'THPT']);
        $reviewer = User::factory()->create(['name' => 'Cán bộ thẩm định']);
        $project = fn (string $code, string $day, array $extra = []) => DB::table($this->tables->table($this->competition, 'projects'))->insertGetId($extra + [
            'code' => $code, 'title' => 'Dự án '.$code, 'status' => 'reviewed', 'submitted_at' => "2027-03-{$day} 08:00:00",
            'category_id' => $category->id, 'audience_id' => $audience->id,
            'data' => json_encode(['institution' => ['id' => 1, 'name' => 'THPT Chu Văn An'], 'province' => ['id' => 2, 'name' => 'Sở GD&ĐT Hà Nội'], 'team_image' => 'a.jpg']),
        ]);
        $supplement = $project('DA-01', '01', ['title' => '=1+1']);
        $valid = $project('DA-02', '02');
        $invalid = $project('DA-03', '03');
        $moved = $project('DA-04', '04');
        $project('DA-NOP', '05', ['status' => 'submitted']);
        foreach (['Công văn đăng ký dự thi - cv.pdf', 'Thuyết minh - tm.pdf', 'Video thuyết minh - v.mp4'] as $name) {
            DB::table($this->tables->table($this->competition, 'documents'))->insert(['project_id' => $valid, 'name' => $name, 'path' => 'x']);
        }
        $review = fn (int $id, array $data) => ProjectReview::create($data + ['competition_id' => $this->competition->id, 'project_id' => $id, 'reviewed_by' => $reviewer->id, 'reviewed_at' => '2027-03-10 09:30:00']);
        $review($supplement, ['decision' => 'supplement', 'reason' => 'Thiếu công văn', 'supplement_deadline' => '2027-03-15 17:00:00', 'supplemented_at' => '2027-03-12 10:00:00']);
        $review($valid, ['decision' => 'valid']);
        $review($invalid, ['decision' => 'invalid', 'reason' => 'Sai đối tượng']);
        // Chỉ chuyển lĩnh vực, chưa có kết quả thẩm định.
        ProjectReview::create(['competition_id' => $this->competition->id, 'project_id' => $moved, 'original_category_id' => 0]);

        $staff = User::factory()->create();
        $staff->roles()->attach(Role::create(['name' => 'Thẩm định', 'slug' => 'tham-dinh', 'permissions' => ['competition.'.$this->competition->id.'.reviews']]));
        $this->actingAs($staff)->get(route('admin.competitions.reviews.index', [$this->competition, 'decision' => 'valid']))->assertOk()
            ->assertSee('Xuất bảng thẩm định')->assertSee('tham-dinh-hop-le?decision=valid', false);

        $sheet = $this->download();
        $this->assertSame('BẢNG THẨM ĐỊNH TÍNH HỢP LỆ', $sheet->getCell('A1')->getValue());
        $this->assertStringContainsString('Tổng số: 4 hồ sơ  ·  Hợp lệ: 1  ·  Yêu cầu bổ sung: 1  ·  Không hợp lệ: 1  ·  Chưa thẩm định: 1', $sheet->getCell('A3')->getValue());
        $this->assertSame(['STT', 'Mã hồ sơ', 'Dự án', 'Đơn vị đăng ký dự thi', 'Đơn vị cử dự án', 'Khối / đối tượng', 'Lĩnh vực', 'Tệp bắt buộc', 'Trạng thái', 'Lý do', 'Hạn bổ sung', 'Người thẩm định', 'Ngày, giờ xử lý'], $sheet->rangeToArray('A5:M5')[0]);
        $this->assertSame(9, $sheet->getHighestDataRow());
        $this->assertSame(['1', 'DA-01', '=1+1', 'THPT Chu Văn An', 'Sở GD&ĐT Hà Nội', 'THPT', 'Kỹ thuật',
            "✗ Công văn cử dự thi (thiếu)\n✗ Thuyết minh (thiếu)\n✗ Video thuyết minh (thiếu)\n✓ Ảnh đội thi", 'Yêu cầu bổ sung',
            "Thiếu công văn\n[Đơn vị đã bổ sung lúc 10:00 12/03/2027 – chờ thẩm định lại]", '15/03/2027 17:00', 'Cán bộ thẩm định', '10/03/2027 09:30'],
            array_map('strval', $sheet->rangeToArray('A6:M6')[0]));
        $this->assertSame('s', $sheet->getCell('C6')->getDataType());
        $this->assertSame(["✓ Công văn cử dự thi\n✓ Thuyết minh\n✓ Video thuyết minh\n✓ Ảnh đội thi", 'Hợp lệ', null, null], $sheet->rangeToArray('H7:K7')[0]);
        $this->assertSame(['Không hợp lệ', 'Sai đối tượng'], $sheet->rangeToArray('I8:J8')[0]);
        $this->assertSame(['Chưa thẩm định', null, null, null, null], $sheet->rangeToArray('I9:M9')[0]);

        $filtered = $this->download(['decision' => 'invalid', 'category_id' => $category->id]);
        $this->assertSame(6, $filtered->getHighestDataRow());
        $this->assertSame('DA-03', $filtered->getCell('B6')->getValue());
        $this->assertStringContainsString('Bộ lọc: Lĩnh vực: Kỹ thuật; Kết quả: Không hợp lệ', $filtered->getCell('A3')->getValue());
        $this->assertNull($this->download(['q' => 'không có'])->getCell('B6')->getValue());
    }

    public function test_export_requires_review_permission_of_the_competition(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => 'Chấm', 'slug' => 'cham', 'permissions' => ['competition.'.$this->competition->id.'.scoring']]));
        $this->actingAs($user)->get(route('admin.competitions.reports.eligibility', $this->competition))->assertForbidden();
    }

    private function download(array $filters = []): Worksheet
    {
        $response = $this->get(route('admin.competitions.reports.eligibility', [$this->competition->id, ...$filters]))->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'report-');
        file_put_contents($path, $response->streamedContent());
        try {
            return IOFactory::load($path)->getSheet(0);
        } finally {
            unlink($path);
        }
    }
}
