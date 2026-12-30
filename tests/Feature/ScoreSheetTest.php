<?php

namespace Tests\Feature;

use App\Models\{Competition, CompetitionAudience, ScoreSheet, User};
use App\Services\CompetitionTableManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

/** Màn hình chấm: xem PDF/video trực tiếp, phiếu lưu nháp → nộp (khóa) → mở lại có lý do và nhật ký. */
class ScoreSheetTest extends TestCase
{
    use RefreshDatabase;

    private const C1 = '11111111-1111-4111-8111-111111111111';
    private const C2 = '22222222-2222-4222-8222-222222222222';

    private Competition $competition;
    private CompetitionTableManager $tables;
    private User $admin;
    private User $judge;
    private int $judgeId;
    private int $project;
    private int $round;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create(['is_admin' => true]);
        $this->judge = User::factory()->create(['name' => 'Giám khảo phiếu', 'is_judge' => true]);
        $this->competition = Competition::create(['name' => 'Cuộc thi phiếu chấm', 'slug' => 'phieu-cham', 'is_active' => true, 'submission_starts_at' => now()->subDay(), 'submission_ends_at' => now()->addMonth()]);
        $audience = CompetitionAudience::create(['competition_id' => $this->competition->id, 'name' => 'THPT']);
        $this->tables = app(CompetitionTableManager::class);
        $this->tables->provision($this->competition);
        $rounds = $this->tables->table($this->competition, 'rounds');
        $this->round = (int) DB::table($rounds)->where('name', 'Vòng bán kết')->value('id');
        DB::table($rounds)->where('id', $this->round)->update(['criteria' => json_encode([
            ['id' => self::C1, 'audience_id' => $audience->id, 'parent_id' => null, 'name' => 'Sáng tạo', 'max_score' => 10, 'sort_order' => 1],
            ['id' => self::C2, 'audience_id' => $audience->id, 'parent_id' => null, 'name' => 'Khả thi', 'max_score' => 10, 'sort_order' => 2],
        ])]);
        $this->project = DB::table($this->tables->table($this->competition, 'projects'))->insertGetId(['code' => 'DA-PC', 'title' => 'Dự án phiếu', 'status' => 'reviewed', 'audience_id' => $audience->id, 'current_round_id' => $this->round, 'created_at' => now(), 'updated_at' => now()]);
        $this->markProjectsValid($this->competition, $this->project);
        $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $this->judge->id]);
        $this->judgeId = (int) DB::table($this->tables->table($this->competition, 'judges'))->value('id');
        DB::table($this->tables->table($this->competition, 'project_judge'))->insert(['project_id' => $this->project, 'judge_id' => $this->judgeId, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function document(string $name, string $mime, string $content, string $disk = 'public'): int
    {
        $path = "competitions/{$this->competition->id}/projects/{$this->project}/".md5($name).'.'.pathinfo($name, PATHINFO_EXTENSION);
        if ($disk !== 'external') Storage::disk($disk)->put($path, $content);
        return DB::table($this->tables->table($this->competition, 'documents'))->insertGetId(['project_id' => $this->project, 'name' => $name, 'path' => $disk === 'external' ? 'https://example.com/'.$name : $path, 'disk' => $disk, 'mime_type' => $mime, 'size' => strlen($content), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_scoring_screen_streams_pdf_and_video_inline_without_download_links(): void
    {
        $pdf = $this->document('Thuyết minh - ho-so.pdf', 'application/pdf', '%PDF-1.4 test');
        $video = $this->document('Video thuyết minh - clip.mp4', 'video/mp4', str_repeat('v', 2048));
        $link = $this->document('Video ngoài', 'video/mp4', '', 'external');
        $this->document(\App\Http\Controllers\RegistrationLetterController::NAME_PREFIX.'cong-van.pdf', 'application/pdf', '%PDF-1.4');
        $videoPath = DB::table($this->tables->table($this->competition, 'documents'))->where('id', $video)->value('path');
        $media = fn ($id) => route('judge.media', [$this->competition, 'du-an-phieu-da-pc', $id]);

        $this->actingAs($this->judge)->get(route('judge.show', [$this->competition, $this->project]))->assertOk()
            ->assertSeeInOrder(['Cán bộ nộp bài', 'Thông tin đội thi', 'Thông tin người hướng dẫn', 'Thông tin dự án', 'Tài liệu dự thi', 'Thuyết minh', 'ho-so.pdf', 'Video thuyết minh', 'clip.mp4', 'Minh chứng bổ sung', 'Thông tin bổ sung'])->assertDontSee('cong-van.pdf')->assertSee($media($pdf), false)->assertSee($media($video), false)
            ->assertSee('Phát video')->assertSee('data-media-zoom', false)->assertSee('js/media-zoom.js', false)->assertDontSee('/storage/'.$videoPath, false)->assertSee('Lưu nháp')->assertSee('Nộp phiếu');

        $this->get($media($pdf))->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename="Thuyet%20minh%20-%20ho-so.pdf"');
        $response = $this->get($media($video));
        $response->assertOk();
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        // Hỗ trợ tua video (HTTP Range).
        $this->withHeader('Range', 'bytes=0-99')->get($media($video))->assertStatus(206);
        $this->get($media($link))->assertNotFound();

        $other = User::factory()->create(['is_judge' => true]);
        $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $other->id]);
        $this->actingAs($other)->get($media($video))->assertForbidden();
    }

    public function test_sheet_saves_draft_submits_locks_and_reopen_requires_reason_with_log(): void
    {
        $score = route('judge.score', [$this->competition, $this->project]);
        $scores = $this->tables->table($this->competition, 'scores');

        // Lưu nháp: cho phép chưa đủ tiêu chí, chưa tính vào điểm chính thức.
        $this->actingAs($this->judge)->post($score, ['round_id' => $this->round, 'action' => 'draft', 'criteria_scores' => [self::C1 => 7], 'comments' => 'Đang xem'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Đã lưu nháp phiếu chấm.');
        $sheet = ScoreSheet::sole();
        $this->assertSame('draft', $sheet->status);
        $this->assertSame([self::C1 => 7], $sheet->criteria_scores);
        $this->assertSame(0, DB::table($scores)->count());
        $this->get(route('judge.show', [$this->competition, $this->project]))->assertSee('Bản nháp')->assertSee('Đang xem');

        // Nộp: bắt buộc đủ tiêu chí.
        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7]])->assertSessionHasErrors();
        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7, self::C2 => 8], 'comments' => 'Tốt'])
            ->assertSessionHasNoErrors();
        $this->assertSame('submitted', $sheet->fresh()->status);
        $this->assertSame(15.0, (float) DB::table($scores)->value('total_score'));

        // Đã khóa: không sửa được, kể cả lưu nháp.
        $this->post($score, ['round_id' => $this->round, 'action' => 'draft', 'criteria_scores' => [self::C1 => 1]])->assertSessionHasErrors('criteria_scores');
        $this->get(route('judge.show', [$this->competition, $this->project]))->assertSee('phiếu đã khóa')->assertDontSee('name="action" value="submit"', false);

        // Ban Tổ chức mở lại: bắt buộc lý do.
        $reopen = route('admin.competitions.scoring.reopen', [$this->competition, $this->project, $this->judgeId]);
        $this->actingAs($this->admin)->get(route('admin.competitions.scoring.show', [$this->competition, $this->project]))->assertOk()->assertSee('Đã nộp · khóa')->assertSee('Mở lại phiếu chấm');
        $this->post($reopen, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post($reopen, ['reason' => 'Nhập nhầm điểm khả thi'])->assertSessionHasNoErrors();
        $this->assertSame('draft', $sheet->fresh()->status);
        $this->assertSame(15.0, (float) DB::table($scores)->value('total_score')); // điểm cũ giữ tới khi nộp lại

        $this->actingAs($this->judge)->get(route('judge.show', [$this->competition, $this->project]))
            ->assertSee('Ban Tổ chức đã mở lại phiếu')->assertSee('Nhập nhầm điểm khả thi');
        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7, self::C2 => 6]])->assertSessionHasNoErrors();
        $this->assertSame(13.0, (float) DB::table($scores)->value('total_score'));

        $this->assertSame(['draft_saved', 'submitted', 'reopened', 'submitted'], $sheet->events()->reorder('id')->pluck('action')->all());
        $this->assertSame($this->admin->id, $sheet->events()->where('action', 'reopened')->value('user_id'));
        $this->actingAs($this->admin)->get(route('admin.competitions.scoring.show', [$this->competition, $this->project]))
            ->assertSee('Nhật ký phiếu (4)')->assertSee('Lý do: Nhập nhầm điểm khả thi');
    }

    public function test_judge_can_reopen_own_submitted_sheet_with_reason_and_log(): void
    {
        $score = route('judge.score', [$this->competition, $this->project]);
        $reopen = route('judge.reopen', [$this->competition, $this->project]);
        $scores = $this->tables->table($this->competition, 'scores');
        $this->actingAs($this->judge)->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7, self::C2 => 8]])->assertSessionHasNoErrors();
        $this->get(route('judge.show', [$this->competition, $this->project]))->assertSee('phiếu đã khóa')->assertSee('data-reopen-sheet', false)->assertSee('/mo-lai-phieu', false);

        // Bắt buộc lý do (tối thiểu 5 ký tự).
        $this->post($reopen, ['round_id' => $this->round, 'reason' => ''])->assertSessionHasErrors('reason');
        $this->post($reopen, ['round_id' => $this->round, 'reason' => 'abc'])->assertSessionHasErrors('reason');
        $this->assertSame('submitted', ScoreSheet::sole()->status);

        $this->post($reopen, ['round_id' => $this->round, 'reason' => 'Chấm nhầm tiêu chí 2'])->assertSessionHasNoErrors();
        $sheet = ScoreSheet::sole();
        $this->assertSame('draft', $sheet->status);
        $this->assertSame(15.0, (float) DB::table($scores)->value('total_score'));
        $this->assertSame($this->judge->id, $sheet->events()->where('action', 'reopened')->value('user_id'));
        $this->get(route('judge.show', [$this->competition, $this->project]))->assertSee('Bạn đã mở lại phiếu')->assertSee('Chấm nhầm tiêu chí 2')->assertSee('name="action" value="submit"', false);
        // Phiếu đang mở thì không mở lại nữa.
        $this->post($reopen, ['round_id' => $this->round, 'reason' => 'Mở lại lần nữa'])->assertSessionHasErrors('reason');

        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7, self::C2 => 6]])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $sheet->fresh()->status);
        $this->assertSame(13.0, (float) DB::table($scores)->value('total_score'));
    }

    public function test_final_round_judge_scores_with_final_criteria_separately_from_semifinal(): void
    {
        config(['judging.final_project_scoring' => true]); // phiếu dự án Vòng chung kết mặc định đang tạm ẩn
        $rounds = $this->tables->table($this->competition, 'rounds');
        $scores = $this->tables->table($this->competition, 'scores');
        $final = (int) DB::table($rounds)->where('name', 'Vòng chung kết')->value('id');
        $audienceId = (int) DB::table($this->tables->table($this->competition, 'projects'))->value('audience_id');
        $f1 = '33333333-3333-4333-8333-333333333333';
        DB::table($rounds)->where('id', $final)->update(['criteria' => json_encode([
            ['id' => $f1, 'audience_id' => $audienceId, 'parent_id' => null, 'name' => 'Thuyết trình chung kết', 'max_score' => 50, 'sort_order' => 1],
        ])]);

        // Giám khảo chỉ chấm chung kết: không có phân công bán kết.
        $finalUser = User::factory()->create(['name' => 'BGK chung kết', 'is_judge' => true]);
        $this->actingAs($this->admin)->post(route('admin.competitions.judges.store', $this->competition), ['user_id' => $finalUser->id]);
        $finalJudge = (int) DB::table($this->tables->table($this->competition, 'judges'))->where('user_id', $finalUser->id)->value('id');
        DB::table($this->tables->table($this->competition, 'project_judge'))->where('judge_id', $finalJudge)->delete();
        DB::table($this->tables->table($this->competition, 'final_judge'))->insert(['project_id' => $this->project, 'judge_id' => $finalJudge, 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($finalUser)->get(route('judge.projects', ['vong' => 'chung-ket']))->assertOk()->assertSee('Dự án phiếu')->assertSee('vong=chung-ket', false);
        $this->get(route('judge.projects'))->assertOk()->assertSee('Dự án phiếu')->assertDontSee('<nav class="judge-stage-tabs"', false); // chỉ chấm chung kết: không hiện tab
        $this->get(route('judge.projects', ['vong' => 'ban-ket']))->assertOk()->assertSee('Dự án phiếu')->assertSee('Vòng chung kết');
        $show = route('judge.show', [$this->competition, $this->project, 'vong' => 'chung-ket']);
        $this->get($show)->assertOk()->assertSee('Vòng chung kết')->assertSee('Thuyết trình chung kết')->assertDontSee('Sáng tạo')
            ->assertSee('Điểm trung bình Vòng bán kết')->assertSee('Dự án chưa có phiếu bán kết đã nộp');
        $this->get(route('judge.show', [$this->competition, $this->project, 'vong' => 'ban-ket']))->assertForbidden();

        $score = route('judge.score', [$this->competition, $this->project]);
        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 5, self::C2 => 5]])->assertSessionHasErrors('round_id');
        $this->from($show)->post($score, ['round_id' => $final, 'action' => 'submit', 'criteria_scores' => [$f1 => 42.5]])->assertRedirect($show)->assertSessionHasNoErrors();
        $this->assertSame(42.5, (float) DB::table($scores)->where(['round_id' => $final, 'judge_id' => $finalJudge])->value('total_score'));
        $this->assertSame('submitted', ScoreSheet::where('round_id', $final)->value('status'));

        // Giám khảo chấm cả hai vòng: hai phiếu riêng biệt.
        DB::table($this->tables->table($this->competition, 'final_judge'))->insert(['project_id' => $this->project, 'judge_id' => $this->judgeId, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->judge)->get(route('judge.projects'))->assertSee('<nav class="judge-stage-tabs"', false)->assertSee('Chấm chung kết');
        $this->actingAs($this->judge)->get(route('judge.show', [$this->competition, $this->project]))->assertOk()->assertSee('Phiếu chung kết')->assertSee('Sáng tạo');
        $this->post($score, ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 7, self::C2 => 8]])->assertSessionHasNoErrors();
        $this->post($score, ['round_id' => $final, 'action' => 'draft', 'criteria_scores' => [$f1 => 30]])->assertSessionHasNoErrors();
        // Trên phiếu chung kết có điểm trung bình bán kết (15 và 12 → 13,5), không lẫn điểm chung kết.
        DB::table($scores)->insert(['project_id' => $this->project, 'judge_id' => $finalJudge, 'round_id' => $this->round, 'total_score' => 12, 'created_at' => now(), 'updated_at' => now()]);
        $this->get($show)->assertOk()->assertSeeInOrder(['Điểm trung bình Vòng bán kết', 'Trung bình 2 phiếu', '13,50', 'Thuyết trình chung kết']);
        $this->get(route('judge.show', [$this->competition, $this->project, 'vong' => 'ban-ket']))->assertOk()->assertDontSee('Điểm trung bình Vòng bán kết');
        $this->assertSame(['submitted', 'draft'], ScoreSheet::where('judge_id', $this->judgeId)->orderBy('round_id')->pluck('status')->all());

        // Ban Tổ chức xem điểm chung kết riêng và mở lại phiếu chung kết.
        $this->actingAs($this->admin)->get(route('admin.competitions.scoring.index', [$this->competition, 'vong' => 'chung-ket']))->assertOk()->assertSee('BGK chung kết')->assertSee('42,50');
        $this->get(route('admin.competitions.scoring.show', [$this->competition, $this->project, 'vong' => 'chung-ket']))->assertOk()->assertSee('VÒNG CHUNG KẾT')->assertSee('Thuyết trình chung kết');
        $this->post(route('admin.competitions.scoring.reopen', [$this->competition, $this->project, $finalJudge, 'vong' => 'chung-ket']), ['reason' => 'Chấm lại phần thuyết trình'])->assertSessionHasNoErrors();
        $this->assertSame('draft', ScoreSheet::where(['round_id' => $final, 'judge_id' => $finalJudge])->value('status'));
    }

    public function test_judge_cannot_reopen_sheet_of_unassigned_project(): void
    {
        $other = User::factory()->create(['is_judge' => true]);
        $this->actingAs($other)->post(route('judge.reopen', [$this->competition, $this->project]), ['round_id' => $this->round, 'reason' => 'Thử mở lại'])->assertForbidden();
    }

    public function test_scores_submitted_before_sheets_existed_are_treated_as_locked(): void
    {
        DB::table($this->tables->table($this->competition, 'scores'))->insert(['project_id' => $this->project, 'round_id' => $this->round, 'judge_id' => $this->judgeId, 'criteria_scores' => json_encode([self::C1 => 5, self::C2 => 5]), 'total_score' => 10, 'submitted_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->judge)->get(route('judge.show', [$this->competition, $this->project]))->assertOk()->assertSee('phiếu đã khóa');
        $this->post(route('judge.score', [$this->competition, $this->project]), ['round_id' => $this->round, 'action' => 'submit', 'criteria_scores' => [self::C1 => 9, self::C2 => 9]])->assertSessionHasErrors('criteria_scores');
    }
}
