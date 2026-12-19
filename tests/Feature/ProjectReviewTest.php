<?php

namespace Tests\Feature;

use App\Mail\ProjectReviewNotification;
use App\Models\{Competition, ProjectReview, User};
use App\Services\{CompetitionTableManager, ProjectReviews};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Mail, Storage};
use Tests\TestCase;

class ProjectReviewTest extends TestCase
{
    use RefreshDatabase;

    private Competition $competition;
    private CompetitionTableManager $tables;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->tables = app(CompetitionTableManager::class);
        $this->competition = Competition::create(['name' => 'Cuộc thi thẩm định', 'slug' => 'cuoc-thi-tham-dinh', 'submission_starts_at' => now()->subDays(10), 'submission_ends_at' => now()->subDay(), 'is_active' => true]);
        $this->tables->provision($this->competition);
        $pdo = DB::connection()->getPdo();
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
        }
    }

    private function project(int $submitterId, ?int $categoryId = null, string $code = 'DA-R1', string $status = 'reviewed'): int
    {
        return DB::table($this->tables->table($this->competition, 'projects'))->insertGetId([
            'code' => $code, 'title' => 'Dự án '.$code, 'status' => $status, 'submitted_by' => $submitterId, 'category_id' => $categoryId,
            'current_round_id' => DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id'),
            'submitted_at' => now()->subDays(2), 'data' => json_encode(['officer' => ['name' => 'Cán bộ A']]), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_review_decisions_notify_the_unit_and_control_editing_and_judging(): void
    {
        $officer = $this->actingAsOfficer();
        $id = $this->project($officer->id);
        $submitted = $this->project($officer->id, null, 'DA-NOP', 'submitted');
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin, 'web');
        // Chỉ dự án có trạng thái "Thẩm định" mới vào màn hình thẩm định.
        $this->get(route('admin.competitions.reviews.index', $this->competition))->assertOk()->assertSee('DA-R1')->assertSee('Chưa thẩm định')->assertDontSee('DA-NOP');
        $this->get(route('admin.competitions.reviews.show', [$this->competition, $submitted]))->assertNotFound();
        $this->put(route('admin.competitions.reviews.update', [$this->competition, $submitted]), ['decision' => 'valid'])->assertNotFound();
        $url = route('admin.competitions.reviews.update', [$this->competition, $id]);

        $this->put($url, ['decision' => 'supplement'])->assertSessionHasErrors(['reason', 'supplement_deadline']);
        $this->put($url, ['decision' => 'invalid'])->assertSessionHasErrors('reason');
        $deadline = now()->addDays(3)->format('Y-m-d\TH:i');
        $this->put($url, ['decision' => 'supplement', 'reason' => 'Thiếu công văn có dấu', 'supplement_deadline' => $deadline])->assertRedirect()->assertSessionHasNoErrors();
        Mail::assertSent(ProjectReviewNotification::class, fn ($mail) => $mail->hasTo($officer->email) && $mail->event->decision === 'supplement');
        $this->get(route('admin.competitions.reviews.show', [$this->competition, $id]))->assertOk()
            ->assertSee('Thiếu công văn có dấu')->assertSee('Đã gửi thông báo tới '.$officer->email);

        // Hết hạn nộp bài nhưng còn hạn bổ sung: đơn vị vẫn mở được trang sửa.
        $this->actingAs($officer, 'submitter');
        $this->get(route('portal.show', [$this->competition, $id]))->assertOk()->assertSee('Kết quả thẩm định: Yêu cầu bổ sung')->assertSee('Thiếu công văn có dấu')->assertSee('Bổ sung hồ sơ');
        $this->get(route('portal.edit', [$this->competition, $id]))->assertOk()->assertSee('Lưu &amp; gửi bổ sung', false)->assertDontSee('data-save-draft', false);
        app(ProjectReviews::class)->markSupplemented($this->competition, $id);
        $this->assertNotNull(ProjectReview::first()->supplemented_at);

        // Chưa Hợp lệ thì không được phân công chấm.
        $this->actingAs($admin, 'web');
        $judges = $this->tables->table($this->competition, 'judges');
        $judge = DB::table($judges)->insertGetId(['name' => 'GK', 'year' => 2027, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->post(route('admin.competitions.judges.bulk-assign', $this->competition), ['project_ids' => [$id], 'judge_ids' => [$judge]])->assertSessionHasErrors('project_ids');

        $this->assertSame('reviewed', DB::table($this->tables->table($this->competition, 'projects'))->where('id', $id)->value('status'));
        $this->put($url, ['decision' => 'invalid', 'reason' => 'Sai đối tượng dự thi'])->assertRedirect();
        $this->actingAs($officer, 'submitter');
        $this->get(route('portal.edit', [$this->competition, $id]))->assertRedirect(route('portal.show', [$this->competition, $id]));

        $this->actingAs($admin, 'web');
        $this->put($url, ['decision' => 'valid'])->assertRedirect();
        $this->assertSame('reviewed', DB::table($this->tables->table($this->competition, 'projects'))->where('id', $id)->value('status'));
        // Hợp lệ không gửi email: chỉ có 2 thư (bổ sung, không hợp lệ).
        Mail::assertSent(ProjectReviewNotification::class, 2);
        Mail::assertNotSent(ProjectReviewNotification::class, fn ($mail) => $mail->event->decision === 'valid');
        $this->post(route('admin.competitions.judges.bulk-assign', $this->competition), ['project_ids' => [$id], 'judge_ids' => [$judge]])->assertSessionHasNoErrors();
        $this->assertSame(['supplement', 'supplemented', 'invalid', 'valid'], ProjectReview::first()->events()->reorder('id')->get()->map(fn ($e) => $e->decision ?? $e->action)->all());
    }

    public function test_review_list_sorts_unscored_projects_as_zero(): void
    {
        $officer = $this->actingAsOfficer();
        $low = $this->project($officer->id, null, 'DA-THAP');
        $high = $this->project($officer->id, null, 'DA-CAO');
        $this->project($officer->id, null, 'DA-CHUACHAM');
        $judge = DB::table($this->tables->table($this->competition, 'judges'))->insertGetId(['name' => 'GK', 'year' => 2027]);
        $round = DB::table($this->tables->table($this->competition, 'rounds'))->where('name', 'Vòng bán kết')->value('id');
        DB::table($this->tables->table($this->competition, 'scores'))->insert([
            ['project_id' => $low, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => 40],
            ['project_id' => $high, 'judge_id' => $judge, 'round_id' => $round, 'total_score' => 90],
        ]);
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $list = fn (string $sort) => $this->get(route('admin.competitions.reviews.index', [$this->competition, 'sort' => $sort]))->assertOk();

        $list('score_asc')->assertSeeInOrder(['DA-CHUACHAM', '<b class="project-score">0</b>', 'DA-THAP', 'DA-CAO'], false);
        $list('score_desc')->assertSeeInOrder(['DA-CAO', 'DA-THAP', 'DA-CHUACHAM', '<b class="project-score">0</b>'], false);
    }

    public function test_category_change_keeps_original_and_reason_and_follows_notification_settings(): void
    {
        $officer = $this->actingAsOfficer();
        [$a, $b, $c] = collect(['Khoa học', 'Kỹ thuật', 'Xã hội'])->map(fn ($name) => $this->competition->categories()->create(['name' => $name]))->all();
        $id = $this->project($officer->id, $a->id);
        $this->competition->update(['review_settings' => ['notify' => ['valid' => true, 'supplement' => true, 'invalid' => true, 'category' => false], 'cc' => '']]);
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $url = route('admin.competitions.reviews.update', [$this->competition, $id]);

        $this->put($url, ['decision' => 'valid', 'category_id' => $b->id])->assertSessionHasErrors('category_reason');
        $this->assertSame($a->id, (int) DB::table($this->tables->table($this->competition, 'projects'))->where('id', $id)->value('category_id'));
        $this->put($url, ['decision' => 'valid', 'category_id' => $b->id, 'category_reason' => 'Nội dung thuộc kỹ thuật'])->assertSessionHasNoErrors();
        $this->put($url, ['decision' => 'valid', 'category_id' => $c->id, 'category_reason' => 'Chuyển tiếp'])->assertSessionHasNoErrors();

        $review = ProjectReview::first();
        $this->assertSame([$a->id, 'Khoa học'], [(int) $review->original_category_id, $review->original_category_name]);
        $this->assertSame($c->id, (int) DB::table($this->tables->table($this->competition, 'projects'))->where('id', $id)->value('category_id'));
        // Cấu hình cũ còn 'valid' => true vẫn không gửi email Hợp lệ; chuyển lĩnh vực đã tắt nên cũng không gửi.
        Mail::assertNothingSent();
        $this->get(route('admin.competitions.reviews.index', [$this->competition, 'decision' => 'moved']))->assertOk()->assertSee('Ban đầu: Khoa học');
        $this->get(route('admin.competitions.reviews.show', [$this->competition, $id]))->assertOk()->assertSee('Khoa học → Kỹ thuật')->assertSee('Nội dung thuộc kỹ thuật');

        $this->actingAs($officer, 'submitter');
        $this->get(route('portal.show', [$this->competition, $id]))->assertOk()->assertSee('lĩnh vực ban đầu: Khoa học', false);
    }

    public function test_competition_settings_store_review_notifications(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $this->get(route('admin.competitions.edit', $this->competition))->assertOk()->assertSee('Thông báo kết quả thẩm định cho đơn vị');
        $this->get(route('admin.competitions.edit', $this->competition))->assertDontSee('review_notify[valid]', false);
        $this->assertFalse($this->competition->reviewNotifies('valid'));
        $this->assertTrue($this->competition->reviewNotifies('supplement'));
        $this->competition->update(['review_settings' => ['notify' => ['supplement' => false], 'cc' => 'btc@example.com, sai-email']]);
        $this->assertFalse($this->competition->fresh()->reviewNotifies('supplement'));
        $this->assertSame(['btc@example.com'], $this->competition->fresh()->reviewCopyEmails());
    }

    public function test_admin_project_edit_requires_reason_to_move_category(): void
    {
        $officer = $this->actingAsOfficer();
        [$a, $b] = collect(['Khoa học', 'Kỹ thuật'])->map(fn ($name) => $this->competition->categories()->create(['name' => $name]))->all();
        $audience = $this->competition->audiences()->create(['name' => 'Sinh viên']);
        $id = $this->project($officer->id, $a->id, 'DA-R1', 'submitted');
        $round = DB::table($this->tables->table($this->competition, 'rounds'))->value('id');
        DB::table($this->tables->table($this->competition, 'projects'))->where('id', $id)->update(['audience_id' => $audience->id, 'current_round_id' => $round]);
        $this->actingAs(User::factory()->create(['is_admin' => true]), 'web');
        $fields = ['mentors' => [['name' => 'Nguyễn Minh An', 'unit' => 'Trường A', 'role' => 'Hướng dẫn chuyên môn']], 'title' => 'Dự án DA-R1', 'category_id' => $b->id, 'audience_id' => $audience->id, 'current_round_id' => $round, 'status' => 'submitted', 'leader_name' => 'Trưởng nhóm'];
        $update = route('admin.competitions.projects.update', [$this->competition, $id]);
        $this->put($update, $fields)->assertSessionHasErrors('category_reason');
        $this->put($update, $fields + ['category_reason' => 'Sai lĩnh vực'])->assertSessionHasNoErrors();
        $review = ProjectReview::first();
        $this->assertSame('Khoa học', $review->original_category_name);
        $this->assertSame('Sai lĩnh vực', $review->events()->value('reason'));
        Mail::assertSent(ProjectReviewNotification::class, fn ($mail) => $mail->event->action === 'category' && $mail->hasTo($officer->email));
    }
}
