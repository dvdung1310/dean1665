<?php

namespace App\Services\Reports;

use App\Http\Controllers\JudgePortalController;
use App\Models\{Competition, CompetitionInstitution, CompetitionResult, JudgePanel, ProjectFlag, ProjectReview, TalentCandidate};
use App\Services\{CompetitionScores, CompetitionTableManager, JudgeConflicts, ProjectFlagScanner};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Nội dung các báo cáo 03–11. Mỗi phương thức trả về danh sách ReportTable để ghi ra Excel hoặc Word.
 * Bản công bố chỉ gồm mục đã phê duyệt và không bao giờ chứa điểm, thứ hạng hay thông tin riêng tư.
 */
class CompetitionReports
{
    private const INTERNAL = 'Tài liệu nội bộ, không công bố · ';

    public function __construct(private CompetitionScores $scores, private CompetitionTableManager $tables, private JudgeConflicts $conflicts) {}

    /** 03 – Phân công giám khảo của cả hai vòng, mỗi dòng một lượt giám khảo × dự án. */
    public function assignments(Competition $competition): array
    {
        $panels = $competition->judgePanels()->with('members')->get();
        $conflicts = $this->conflicts->forCompetition($competition);
        $flags = $this->flags($competition, 'judge_conflict');
        $rows = [];
        foreach (JudgePortalController::STAGES as $stage => $config) {
            $items = $this->scores->stage($competition, $stage)
                ->flatMap(fn ($project) => $project->judges->map(fn ($judge) => [$project, $judge, $this->panels($panels, $judge->id, $project)]))
                ->sortBy(fn ($item) => $this->sortKey($item[2], $item[1]->name, $item[0]->code), SORT_STRING);
            foreach ($items as [$project, $judge, $panel]) {
                $reasons = $conflicts[$project->id][$judge->id]['reasons'] ?? [];
                // Cờ Ban Tổ chức gắn tay áp dụng cho cả dự án; cờ tự động chỉ áp dụng cho giám khảo có dấu hiệu.
                $related = collect($flags[$project->id] ?? [])->filter(fn ($flag) => !$flag->auto || $reasons);
                $warnings = [...array_map(fn ($reason) => 'Nghi '.$reason, $reasons), ...$related->where('auto', false)->pluck('reason')];
                $rows[] = [count($rows) + 1, $config['round'], $panel, $judge->name, $judge->unit, $project->code, $project->title, $project->audience, $project->category,
                    $judge->state, implode("\n", $warnings), $this->resolution($related)];
            }
        }

        return [new ReportTable('Phân công', 'DANH SÁCH PHÂN CÔNG GIÁM KHẢO', [
            ['STT', 6, 'center'], ['Vòng thi', 16], ['Tiểu ban / Tổ', 22], ['Giám khảo', 24], ['Đơn vị công tác', 28], ['Mã dự án được giao', 20], ['Tên dự án', 34],
            ['Khối', 14], ['Lĩnh vực', 22], ['Tình trạng chấm', 20], ['Cảnh báo xung đột lợi ích', 34], ['Kết quả xử lý', 34],
        ], $rows, $this->stamp(count($rows).' lượt phân công'))];
    }

    /** 04 – Phiếu chấm, mỗi phiếu một trang/sheet. Phiếu chưa nộp để trống điểm để in và chấm tay. */
    public function scoreSheets(Competition $competition, string $stage, ?int $projectId = null, ?int $judgeId = null, ?int $audienceId = null): array
    {
        $round = $this->scores->round($competition, $stage);
        $roundName = JudgePortalController::STAGES[$stage]['round'];
        $panels = $competition->judgePanels()->with('members')->get();
        $projects = $this->scores->stage($competition, $stage)
            ->when($projectId, fn ($items) => $items->where('id', $projectId))
            ->when($audienceId, fn ($items) => $items->where('audience_id', $audienceId));
        $sheets = [];
        foreach ($projects as $project) {
            $criteria = $this->scores->criteria($round, $project->audience_id);
            $roots = collect($criteria)->where('depth', 0);
            $numbers = $roots->pluck('id')->flip();
            foreach ($project->judges->when($judgeId, fn ($items) => $items->where('id', $judgeId)) as $judge) {
                $rows = [];
                foreach ($criteria as $item) {
                    $rows[] = [$item['depth'] ? '' : $numbers[$item['id']] + 1, str_repeat('– ', $item['depth']).$item['name'],
                        (float) $item['max_score'], $this->scores->criterionScore($criteria, $item['id'], $judge->criteria_scores)];
                }
                $rows[] = ['', 'Tổng điểm', (float) $roots->sum('max_score'), $judge->total];
                $sheets[] = new ReportTable($project->code.' '.$judge->name, 'PHIẾU CHẤM '.mb_strtoupper($roundName), [
                    ['STT', 7, 'center'], ['Tiêu chí', 58], ['Điểm tối đa', 14, 'score'], ['Điểm chấm', 14, 'score'],
                ], $rows, '', [
                    'Vòng thi' => $roundName,
                    'Mã dự án' => $project->code,
                    'Tên dự án' => $project->title,
                    'Khối / lĩnh vực' => $project->audience.' / '.$project->category,
                    'Giám khảo' => $judge->name.($judge->unit ? ' – '.$judge->unit : ''),
                    'Tiểu ban / Tổ' => $this->panels($panels, $judge->id, $project) ?: '—',
                    'Trạng thái phiếu' => $judge->state,
                    'Ngày chấm' => $judge->submitted_at ? Carbon::parse($judge->submitted_at)->format('H:i d/m/Y') : '……/……/…………',
                ], ['Nhận xét' => $judge->comments ?: str_repeat('.', 180)], ['Tổ trưởng / Trưởng Tiểu ban', 'Giám khảo'], [count($rows) - 1], false);
            }
        }

        return $sheets;
    }

    /** 05 – Tổng hợp, đối soát; kèm một sheet điểm theo tiêu chí cho mỗi khối. */
    public function summary(Competition $competition, string $stage): array
    {
        $round = $this->scores->round($competition, $stage);
        $roundName = JudgePortalController::STAGES[$stage]['round'];
        $projects = $this->scores->ranked($competition, $this->scores->stage($competition, $stage));
        $flags = $this->flags($competition, 'score_gap');
        $limit = ProjectFlagScanner::SCORE_GAP;
        $judgeColumns = (int) $projects->max(fn ($project) => $project->judges->count());
        $columns = [['STT', 6, 'center'], ['Mã dự án', 20], ['Tên dự án', 34], ['Khối', 14], ['Lĩnh vực', 22], ['Đơn vị đăng ký dự thi', 28], ['Đơn vị cử dự án', 26]];
        for ($i = 1; $i <= $judgeColumns; $i++) array_push($columns, ['Giám khảo '.$i, 22], ['Điểm GK '.$i, 10, 'score']);
        array_push($columns, ['Điểm tổng hợp', 12, 'score'], ['Độ lệch', 10, 'score'], ['Cờ đối soát', 24], ['Kết quả xử lý', 34], ['Thứ hạng trong khối', 11, 'center'], ['Trạng thái khóa điểm', 26]);
        $rows = [];
        foreach ($projects as $project) {
            $row = [count($rows) + 1, $project->code, $project->title, $project->audience, $project->category, $project->institution, $project->sender];
            for ($i = 0; $i < $judgeColumns; $i++) {
                $judge = $project->judges->get($i);
                array_push($row, $judge ? $judge->name.($judge->total === null ? ' ('.mb_strtolower($judge->state).')' : '') : null, $judge?->total);
            }
            $flagged = $project->gap !== null && $project->gap >= $limit;
            // Cờ tự động chung cho cả hai vòng: chỉ nêu ở vòng đang có chênh lệch.
            $related = collect($flags[$project->id] ?? [])->filter(fn ($flag) => !$flag->auto || $flagged);
            $label = $flagged ? 'Cần đối soát (lệch từ '.$limit.' điểm)' : ($related->isNotEmpty() ? 'Ban Tổ chức gắn cờ' : '');
            array_push($row, $project->average, $project->gap, $label, $this->resolution($related), $this->rank($project), $project->lock);
            $rows[] = $row;
        }
        $tables = [new ReportTable('Tổng hợp', 'BẢNG TỔNG HỢP VÀ ĐỐI SOÁT ĐIỂM – '.mb_strtoupper($roundName), $columns, $rows,
            $this->stamp(count($rows).' dự án · Điểm tổng hợp = trung bình cộng các phiếu đã nộp · Thứ hạng tính trong từng khối'))];

        foreach ($projects->groupBy('audience_id') as $audienceId => $group) {
            $criteria = $this->scores->criteria($round, (int) $audienceId);
            if (!$criteria) continue;
            $detail = [];
            foreach ($group as $project) {
                foreach ($project->judges as $judge) {
                    $detail[] = [$project->code, $project->title, $judge->name, $judge->state,
                        ...array_map(fn ($item) => $this->scores->criterionScore($criteria, $item['id'], $judge->criteria_scores), $criteria), $judge->total];
                }
            }
            $tables[] = new ReportTable('Tiêu chí '.$group->first()->audience, 'ĐIỂM THEO TIÊU CHÍ – '.mb_strtoupper($group->first()->audience), [
                ['Mã dự án', 20], ['Tên dự án', 34], ['Giám khảo', 24], ['Tình trạng phiếu', 22],
                ...array_map(fn ($item) => [str_repeat('– ', $item['depth']).$item['name'].' (tối đa '.(float) $item['max_score'].')', 18, 'score'], $criteria), ['Tổng điểm', 11, 'score'],
            ], $detail, $roundName);
        }

        return $tables;
    }

    /** 06 – Xét chọn Chung kết: bản nội bộ đủ điểm, thứ hạng; bản công bố chỉ gồm dự án đã duyệt. */
    public function finalists(Competition $competition, bool $public): array
    {
        $results = $this->scores->results($competition);
        if ($public) {
            // Xếp theo tên, không theo điểm, để thứ tự không làm lộ thứ hạng.
            $approved = $this->scores->projects($competition)->filter(fn ($project) => $this->isFinalist($results, $project))
                ->sortBy(fn ($project) => $this->sortKey($project->audience, $project->title), SORT_STRING)->values();

            return [new ReportTable('Danh sách Chung kết', 'DANH SÁCH DỰ ÁN VÀO VÒNG CHUNG KẾT', [
                ['STT', 6, 'center'], ['Tên dự án', 50], ['Khối', 18], ['Lĩnh vực', 34], ['Đơn vị cử dự án', 40],
            ], $approved->map(fn ($project, $i) => [$i + 1, $project->title, $project->audience, $project->category, $project->sender])->all(), '', [], [], ['TM. BAN TỔ CHỨC'])];
        }
        $projects = $this->scores->ranked($competition, $this->scores->stage($competition, 'ban-ket'));
        $rows = $projects->map(function ($project, $i) use ($competition, $results) {
            $result = $results[$project->id] ?? null;

            return [$i + 1, $project->code, $project->title, $project->audience, $project->category, $project->institution, $project->sender, $project->average,
                $this->rank($project), $competition->finalSlots($project->audience_id), $result?->final_note, CompetitionResult::FINAL_STATUSES[$result?->final_status] ?? 'Chưa xét'];
        })->all();

        return [new ReportTable('Xét chọn Chung kết', 'DANH SÁCH XÉT CHỌN VÀO CHUNG KẾT (BẢN NỘI BỘ)', [
            ['STT', 6, 'center'], ['Mã dự án', 18], ['Tên dự án', 32], ['Khối', 13], ['Lĩnh vực', 20], ['Đơn vị đăng ký dự thi', 26], ['Đơn vị cử dự án', 24],
            ['Điểm tổng hợp', 11, 'score'], ['Thứ hạng trong khối', 11, 'center'], ['Số suất của khối', 10, 'center'], ['Lý do điều chỉnh', 32], ['Trạng thái duyệt', 20],
        ], $rows, self::INTERNAL.$this->stamp(count($rows).' dự án'))];
    }

    /** 07 – Xét giải (nội bộ) hoặc phụ lục khen thưởng (chỉ giải đã duyệt, không có điểm). */
    public function awards(Competition $competition, bool $public): array
    {
        $results = $this->scores->results($competition);
        $all = $this->scores->projects($competition);
        if ($public) {
            $levels = array_flip(array_keys(CompetitionResult::AWARDS));
            $projects = $all->filter(fn ($project) => $this->isAwarded($results, $project))
                ->sortBy(fn ($project) => $this->sortKey($project->audience, (string) $levels[$results[$project->id]->award_level], $project->title), SORT_STRING)->values();

            return [new ReportTable('Phụ lục khen thưởng', 'PHỤ LỤC DANH SÁCH DỰ ÁN ĐẠT GIẢI', [
                ['STT', 6, 'center'], ['Mã dự án', 18], ['Tên dự án', 36], ['Khối', 14], ['Lĩnh vực', 24], ['Đơn vị đăng ký dự thi', 28], ['Đơn vị cử dự án', 28], ['Loại giải', 16, 'center'], ['Hình thức khen thưởng', 28],
            ], $projects->map(fn ($project, $i) => [$i + 1, $project->code, $project->title, $project->audience, $project->category, $project->institution, $project->sender,
                $results[$project->id]->awardLabel(), $results[$project->id]->award_form])->all(), '(Kèm theo Quyết định số ………… ngày ……/……/…………)', [], [], ['NGƯỜI LẬP', 'TM. BAN TỔ CHỨC'])];
        }
        $projects = $this->scores->ranked($competition, $this->scores->awardCandidates($competition, $results));
        $rows = $projects->map(function ($project, $i) use ($results) {
            $result = $results[$project->id] ?? null;

            return [$i + 1, $project->code, $project->title, $project->audience, $project->category, $project->institution, $project->sender, $project->average,
                $this->rank($project), $result?->awardLabel(), $result?->award_form,
                $result?->award_level ? CompetitionResult::AWARD_STATUSES[$result->award_status] ?? 'Đề xuất' : 'Chưa xét'];
        })->all();

        return [new ReportTable('Xét giải', 'BẢNG XÉT GIẢI (BẢN NỘI BỘ)', [
            ['STT', 6, 'center'], ['Mã dự án', 18], ['Tên dự án', 32], ['Khối', 13], ['Lĩnh vực', 20], ['Đơn vị đăng ký dự thi', 26], ['Đơn vị cử dự án', 24],
            ['Điểm Chung kết', 11, 'score'], ['Thứ hạng trong khối', 11, 'center'], ['Loại giải', 16, 'center'], ['Hình thức khen thưởng', 24], ['Trạng thái phê duyệt', 16],
        ], $rows, self::INTERNAL.$this->stamp(count($rows).' dự án'))];
    }

    /** 08 – Danh sách Talent Pool. Bản công bố chỉ có cá nhân đã duyệt, không có điểm, phiếu bầu hay nhận xét. */
    public function talents(Competition $competition, bool $public): array
    {
        $criteria = $competition->talentCriteria();
        $items = $this->talentRows($competition)->when($public, fn ($rows) => $rows->filter(fn ($row) => $row[0]->status === 'approved'))->values();
        $common = fn ($candidate, $project, $i) => [$i + 1, $candidate->name, $candidate->school, $project->title, $project->audience, $project->category, $candidate->role];
        if ($public) {
            return [new ReportTable('Talent Pool', 'DANH SÁCH TALENT POOL', [
                ['STT', 6, 'center'], ['Họ và tên', 28], ['Cơ sở giáo dục', 34], ['Dự án', 38], ['Khối', 14], ['Lĩnh vực', 26], ['Vai trò', 20],
            ], $items->map(fn ($row, $i) => $common($row[0], $row[1], $i))->all(), '', [], [], ['TM. BAN TỔ CHỨC'])];
        }

        return [new ReportTable('Talent Pool', 'DANH SÁCH TALENT POOL (BẢN NỘI BỘ)', [
            ['STT', 6, 'center'], ['Họ và tên', 22], ['Cơ sở giáo dục', 24], ['Dự án', 28], ['Khối', 12], ['Lĩnh vực', 18], ['Vai trò', 14], ['Minh chứng', 30], ['Nội dung nổi trội được ghi nhận', 32],
            ...array_map(fn ($item) => [$item['name'].' (tối đa '.$item['max'].')', 12, 'score'], $criteria),
            ['Điểm cá nhân', 10, 'score'], ['Tỷ lệ biểu quyết', 11, 'percent'], ['Nhận xét', 30], ['Trạng thái đề xuất', 14],
        ], $items->map(fn ($row, $i) => [...$common($row[0], $row[1], $i), $row[0]->evidence, $row[0]->highlights, ...$this->talentScores($row[0], $criteria),
            $row[0]->total(count($criteria)), $row[0]->voteRate(), $row[0]->comments, TalentCandidate::STATUSES[$row[0]->status]])->all(),
            self::INTERNAL.$this->stamp($items->count().' cá nhân'))];
    }

    /** 08 – Phiếu cá nhân (nội bộ), mỗi người một trang/sheet. */
    public function talentForms(Competition $competition, ?int $candidateId = null): array
    {
        $criteria = $competition->talentCriteria();

        return $this->talentRows($competition)->when($candidateId, fn ($rows) => $rows->filter(fn ($row) => $row[0]->id === $candidateId))->map(function ($item) use ($criteria) {
            [$candidate, $project] = $item;
            $scores = $this->talentScores($candidate, $criteria);
            $rows = array_map(fn ($criterion, $i) => [$i + 1, $criterion['name'], $criterion['indicators'] ?: '—', $criterion['max'], $scores[$i]], $criteria, array_keys($criteria));
            $maxTotal = array_sum(array_column($criteria, 'max'));
            $total = $candidate->total(count($criteria));
            $rows[] = ['', 'Điểm cá nhân', '', $maxTotal, $total];
            $rate = $candidate->voteRate();

            return new ReportTable($candidate->name, 'PHIẾU CÁ NHÂN XÉT TALENT POOL (NỘI BỘ)', [['STT', 6, 'center'], ['Tiêu chí', 30], ['Biểu hiện cần xem xét', 48], ['Điểm tối đa', 12, 'score'], ['Điểm', 12, 'score']], $rows, '', [
                'Họ và tên' => $candidate->name, 'Cơ sở giáo dục' => (string) $candidate->school, 'Dự án' => $project->code.' – '.$project->title,
                'Khối / lĩnh vực' => $project->audience.' / '.$project->category, 'Vai trò' => (string) $candidate->role, 'Minh chứng' => $candidate->evidence ?: '—',
            ], [
                'Điểm cá nhân' => ($total === null ? '……' : number_format($total, 2, ',', '.')).'/'.number_format($maxTotal, 0, ',', '.').' điểm',
                'Nội dung nổi trội được ghi nhận' => $candidate->highlights ?: '……',
                'Tỷ lệ biểu quyết' => $rate === null ? '—' : number_format($rate * 100, 1, ',', '.').'% ('.(int) $candidate->votes_for.'/'.$candidate->votes_total.' phiếu)',
                'Nhận xét' => $candidate->comments ?: '—', 'Trạng thái đề xuất' => TalentCandidate::STATUSES[$candidate->status],
            ], ['Thư ký', 'Chủ tịch Hội đồng'], [count($rows) - 1], false);
        })->values()->all();
    }

    /** 09 – Người hướng dẫn: theo từng dự án và danh sách gộp theo người để in Giấy chứng nhận. */
    public function mentors(Competition $competition, string $scope, bool $withResult): array
    {
        $results = $this->scores->results($competition);
        $items = $this->scores->projects($competition)->filter(fn ($project) => match ($scope) {
            'chung-ket' => $this->isFinalist($results, $project),
            'dat-giai' => $this->isAwarded($results, $project),
            default => true,
        })->flatMap(fn ($project) => collect($project->data['mentors'] ?? [])->filter(fn ($mentor) => filled($mentor['name'] ?? null))
            ->map(fn ($mentor) => [trim($mentor['name']), trim((string) ($mentor['unit'] ?? '')), trim((string) ($mentor['role'] ?? '')), $project]))->values();
        $result = fn ($project) => $this->isAwarded($results, $project) ? $results[$project->id]->awardLabel() : '';
        $extra = $withResult ? [['Kết quả dự án', 18]] : [];
        $people = $items->groupBy(fn ($item) => mb_strtolower($item[0].'|'.$item[1]))->values();

        return [
            new ReportTable('Người hướng dẫn', 'DANH SÁCH NGƯỜI HƯỚNG DẪN', [
                ['STT', 6, 'center'], ['Họ và tên', 26], ['Đơn vị công tác', 30], ['Vai trò', 20], ['Mã dự án', 18], ['Tên dự án', 34], ['Khối', 13], ['Lĩnh vực', 22], ...$extra,
            ], $items->map(fn ($item, $i) => [$i + 1, $item[0], $item[1], $item[2], $item[3]->code, $item[3]->title, $item[3]->audience, $item[3]->category, ...($withResult ? [$result($item[3])] : [])])->all(),
                $this->stamp($people->count().' người hướng dẫn')),
            new ReportTable('In Giấy chứng nhận', 'DANH SÁCH PHỤC VỤ IN GIẤY CHỨNG NHẬN NGƯỜI HƯỚNG DẪN', [
                ['STT', 6, 'center'], ['Họ và tên', 30], ['Đơn vị công tác', 36], ['Dự án hướng dẫn', 60], ...$extra,
            ], $people->map(fn ($group, $i) => [$i + 1, $group[0][0], $group[0][1], $group->map(fn ($item) => $item[3]->title)->implode("\n"),
                ...($withResult ? [$group->map(fn ($item) => $result($item[3]))->filter()->implode("\n")] : [])])->all()),
        ];
    }

    /** 10 – Giải thưởng và kinh phí. Chỉ giải đã phê duyệt được cộng tiền; mỗi dự án một giải nên không chi trùng. */
    public function budget(Competition $competition): array
    {
        $projects = $this->scores->projects($competition);
        $levels = array_flip(array_keys(CompetitionResult::AWARDS));
        $awards = $this->scores->results($competition)->filter(fn ($result) => $result->award_level && $projects->has($result->project_id))
            ->sortBy(fn ($result) => ($result->award_status === 'approved' ? 0 : 1).$levels[$result->award_level].$projects[$result->project_id]->code)->values();
        $approved = $awards->where('award_status', 'approved');
        $sum = fn (Collection $items) => (int) $items->sum(fn ($result) => $result->amount($competition));
        // Chỉ tách nguồn khi mọi giải đã duyệt đều có nguồn được xác nhận.
        $sources = $approved->isNotEmpty() && $approved->every(fn ($result) => filled($result->award_source));
        $bySource = fn (Collection $items) => $sources ? [$sum($items->where('award_source', 'state')), $sum($items->where('award_source', 'sponsor'))] : [];

        $summary = [];
        foreach (CompetitionResult::AWARDS as $level => $label) {
            foreach ($approved->where('award_level', $level)->groupBy(fn ($result) => $result->amount($competition))->sortKeysDesc() as $amount => $group) {
                $summary[] = [$label, $group->count(), (int) $amount, $sum($group), ...$bySource($group)];
            }
        }
        $summary[] = ['Tổng cộng', $approved->count(), null, $sum($approved), ...$bySource($approved)];
        $rows = $awards->map(function ($result, $i) use ($projects, $competition, $sources) {
            $project = $projects[$result->project_id];
            $amount = $result->amount($competition);

            return [$i + 1, $project->code, $project->title, $project->institution, $project->sender, $project->audience, $project->category, $result->awardLabel(), $amount,
                $result->award_status === 'approved' ? $amount : null, ...($sources ? [CompetitionResult::SOURCES[$result->award_source] ?? ''] : []), CompetitionResult::AWARD_STATUSES[$result->award_status] ?? 'Đề xuất'];
        })->all();
        $rows[] = ['', '', 'Tổng cộng (đã phê duyệt)', '', '', '', '', $approved->count().' giải', null, $sum($approved), ...($sources ? [''] : []), ''];
        $pending = $awards->count() - $approved->count();
        $note = $this->stamp('Đơn vị tính: đồng').($pending ? ' · '.$pending.' giải đang đề xuất, chưa cộng tiền' : '')
            .($sources || $approved->isEmpty() ? '' : ' · Chưa tách nguồn kinh phí vì còn giải chưa xác nhận nguồn');

        return [
            new ReportTable('Tổng hợp kinh phí', 'BẢNG TỔNG HỢP GIẢI THƯỞNG, KINH PHÍ', [['Loại giải', 28], ['Số giải', 12, 'center'], ['Mức thưởng/giải', 20, 'money'], ['Thành tiền', 22, 'money'],
                ...($sources ? [['Nguồn NSNN', 22, 'money'], ['Nguồn tài trợ', 22, 'money']] : [])], $summary, $note, [], [], ['NGƯỜI LẬP', 'TM. BAN TỔ CHỨC'], [count($summary) - 1]),
            new ReportTable('Chi tiết', 'CHI TIẾT GIẢI THƯỞNG THEO DỰ ÁN', [
                ['STT', 6, 'center'], ['Mã dự án', 18], ['Dự án', 34], ['Đơn vị đăng ký dự thi', 28], ['Đơn vị cử dự án', 26], ['Khối', 13], ['Lĩnh vực', 22], ['Loại giải', 16, 'center'],
                ['Mức thưởng', 16, 'money'], ['Thành tiền được chi', 18, 'money'], ...($sources ? [['Nguồn', 12, 'center']] : []), ['Trạng thái', 14],
            ], $rows, $note, [], [], [], [count($rows) - 1]),
        ];
    }

    /** 11 – Thống kê. */
    public function statistics(Competition $competition): array
    {
        $submitted = DB::table($this->tables->table($competition, 'projects'))->whereIn('status', ['submitted', 'reviewed'])->get(['id', 'audience_id', 'category_id', 'submitted_by', 'data'])
            ->each(function ($project) {
                $project->audience_id = (int) $project->audience_id;
                $project->category_id = (int) $project->category_id;
            });
        $decisions = ProjectReview::where('competition_id', $competition->id)->whereIntegerInRaw('project_id', $submitted->pluck('id'))->whereNotNull('decision')->pluck('decision')->countBy();
        $units = $submitted->map(fn ($project) => mb_strtolower(trim((json_decode($project->data ?: '{}', true) ?: [])['institution']['name'] ?? '')) ?: 'account-'.$project->submitted_by)->unique()->count();
        $results = $this->scores->results($competition);
        $valid = $this->scores->projects($competition);
        $finalists = $valid->filter(fn ($project) => $this->isFinalist($results, $project));
        $awarded = $valid->filter(fn ($project) => $this->isAwarded($results, $project));
        $audiences = $competition->audiences()->get();
        $stamp = 'Số liệu tại thời điểm '.now()->format('H:i d/m/Y');

        $overview = [
            ['Số đơn vị đăng ký (có hồ sơ đã nộp)', $units], ['Số hồ sơ đã nộp', $submitted->count()], ['Hồ sơ Hợp lệ', $decisions['valid'] ?? 0],
            ['Hồ sơ Yêu cầu bổ sung', $decisions['supplement'] ?? 0], ['Hồ sơ Không hợp lệ', $decisions['invalid'] ?? 0],
            ['Hồ sơ chưa thẩm định', $submitted->count() - $decisions->sum()],
            ['Dự án đã duyệt vào Chung kết', $finalists->count()], ['Giải thưởng đã phê duyệt', $awarded->count()],
        ];
        $row = fn (string $label, Collection $projects) => [$label, ...$audiences->map(fn ($audience) => $projects->where('audience_id', $audience->id)->count()), $projects->count()];
        $categories = $competition->categories()->pluck('name', 'id');
        $structure = function (Collection $projects) use ($categories, $row) {
            $rows = $categories->map(fn ($name, $id) => $row($name, $projects->where('category_id', $id)))->values()->all();
            $other = $projects->whereNotIn('category_id', $categories->keys());

            return [...$rows, ...($other->isNotEmpty() ? [$row('Chưa phân loại', $other)] : []), $row('Tổng cộng', $projects)];
        };
        $columns = fn (string $label) => [[$label, 44], ...$audiences->map(fn ($audience) => [$audience->name, 16, 'center']), ['Tổng', 12, 'center']];
        $table = fn (string $name, string $title, string $label, array $rows) => new ReportTable($name, $title, $columns($label), $rows, $stamp, boldRows: [count($rows) - 1]);
        $awards = collect(CompetitionResult::AWARDS)->map(fn ($label, $level) => $row($label, $awarded->filter(fn ($project) => $results[$project->id]->award_level === $level)))->values()->all();

        $progress = collect(JudgePortalController::STAGES)->map(function ($config, $stage) use ($competition) {
            $projects = $this->scores->stage($competition, $stage);
            $judges = $projects->flatMap->judges;
            $locked = $judges->where('locked', true)->count();

            return [$config['round'], $projects->count(), $judges->count(), $locked, $judges->count() - $locked, $projects->where('locked', true)->count()];
        })->values()->all();

        return [
            new ReportTable('Tổng quan', 'BÁO CÁO THỐNG KÊ CUỘC THI', [['Chỉ tiêu', 60], ['Số lượng', 16, 'center']], $overview, $stamp, landscape: false),
            $table('Cơ cấu hồ sơ nộp', 'CƠ CẤU HỒ SƠ ĐÃ NỘP THEO KHỐI VÀ LĨNH VỰC', 'Lĩnh vực', $structure($submitted)),
            $table('Cơ cấu Chung kết', 'CƠ CẤU DỰ ÁN VÀO CHUNG KẾT THEO KHỐI VÀ LĨNH VỰC', 'Lĩnh vực', $structure($finalists)),
            new ReportTable('Tình trạng chấm', 'TÌNH TRẠNG CHẤM', [['Vòng thi', 26], ['Số dự án', 14, 'center'], ['Số phiếu được giao', 18, 'center'], ['Phiếu đã nộp · khóa', 18, 'center'],
                ['Phiếu chưa khóa', 16, 'center'], ['Dự án đã khóa đủ điểm', 20, 'center']], $progress, $stamp),
            $table('Kết quả giải', 'KẾT QUẢ GIẢI ĐÃ PHÊ DUYỆT', 'Loại giải', [...$awards, $row('Tổng cộng', $awarded)]),
        ];
    }

    /** 11 – Khung biên bản họp: điền sẵn số liệu, chừa chỗ ghi thành phần, ý kiến và kết luận. */
    public function minutes(Competition $competition): array
    {
        $short = str_repeat('.', 100);
        $long = str_repeat('.', 300);
        [$overview, , $structure, $progress, $awards] = $this->statistics($competition);

        return [
            new ReportTable('Biên bản họp', 'BIÊN BẢN HỌP', $overview->columns, $overview->rows, $overview->subtitle,
                ['Thời gian' => '…… giờ ……, ngày …… tháng …… năm ………', 'Địa điểm' => $short, 'Chủ trì' => $short, 'Thư ký' => $short, 'Thành phần tham dự' => $long, 'Nội dung họp' => $long],
                ['Ý kiến thảo luận' => $long, 'Kết luận' => $long], ['THƯ KÝ', 'CHỦ TRÌ'], [], false),
            $structure, $progress, $awards,
        ];
    }

    /** Khóa sắp xếp theo bảng chữ cái tiếng Việt, ưu tiên từ trái sang phải. */
    private function sortKey(string ...$parts): string
    {
        return implode(" ", array_map(fn ($part) => CompetitionInstitution::sortKey($part), $parts));
    }

    private function isFinalist(Collection $results, object $project): bool
    {
        return ($results->get($project->id)?->final_status) === 'approved';
    }

    private function isAwarded(Collection $results, object $project): bool
    {
        $result = $results->get($project->id);

        return $result?->award_level && $result->award_status === 'approved';
    }

    /** Thứ hạng là tạm tính khi dự án còn phiếu chưa nộp hoặc đang mở lại. */
    private function rank(object $project): int|string|null
    {
        return $project->rank === null || $project->locked ? $project->rank : $project->rank.' (tạm tính)';
    }

    /** Cờ còn hiệu lực theo dự án (bỏ cờ tự động đã hết dấu hiệu). */
    private function flags(Competition $competition, string $type): Collection
    {
        return ProjectFlag::with('resolver')->where('competition_id', $competition->id)->where('type', $type)
            ->where(fn ($query) => $query->where('auto', false)->orWhere('still_detected', true))->orderBy('id')->get()->groupBy('project_id');
    }

    private function resolution(Collection $flags): string
    {
        return $flags->map(fn ($flag) => $flag->statusLabel().(filled($flag->note) ? ': '.$flag->note : '')
            .($flag->resolved_at ? ' ('.collect([$flag->resolver?->name, $flag->resolved_at->format('d/m/Y')])->filter()->implode(', ').')' : ''))->implode("\n");
    }

    /** Các tổ của giám khảo phụ trách khối và lĩnh vực của dự án; không có tổ nào khớp thì nêu mọi tổ của giám khảo. */
    private function panels(Collection $panels, int $judgeId, object $project): string
    {
        $mine = $panels->filter(fn (JudgePanel $panel) => $panel->members->contains(fn ($member) => (int) $member->judge_id === $judgeId));
        $matching = $mine->filter(fn (JudgePanel $panel) => (!$panel->audienceIds() || in_array($project->audience_id, $panel->audienceIds(), true))
            && (!$panel->categoryIds() || in_array($project->category_id, $panel->categoryIds(), true)));

        return ($matching->isNotEmpty() ? $matching : $mine)->pluck('name')->implode(', ');
    }

    private function talentRows(Competition $competition): Collection
    {
        $projects = $this->scores->projects($competition);

        return TalentCandidate::where('competition_id', $competition->id)->orderBy('name')->get()
            ->filter(fn ($candidate) => $projects->has($candidate->project_id))->toBase()->map(fn ($candidate) => [$candidate, $projects[$candidate->project_id]])->values();
    }

    private function talentScores(TalentCandidate $candidate, array $criteria): array
    {
        return array_map(fn ($i) => filled($candidate->scores[$i] ?? null) ? (float) $candidate->scores[$i] : null, array_keys($criteria));
    }

    private function stamp(string $text): string
    {
        return $text.' · Xuất lúc '.now()->format('H:i d/m/Y');
    }
}
