<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\JudgePortalController;
use App\Models\{Competition, User};
use App\Services\{CompetitionScores, ProjectFlagScanner};
use App\Services\Reports\{CompetitionReports, DocxReport, XlsxReport};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Trang "Báo cáo & xuất file" và tải các báo cáo 03–11. Báo cáo 01, 02 xuất ở màn hình Quản lý dự án và Thẩm định. */
class CompetitionReportController extends Controller
{
    /** Số phiếu tối đa trong một tệp để không quá tải máy chủ. */
    private const MAX_SHEETS = 300;

    private const RESULTS = ['competition.results', 'submissions.results.propose', 'submissions.results.approve'];
    private const TALENT = ['competition.talent', 'submissions.results.propose', 'submissions.results.approve'];
    private const SCORES = ['competition.scoring', 'submissions.scores.view'];

    /** mã => [số, tên, mô tả, định dạng, quyền (có một trong số này), có nội dung nội bộ] */
    private const REPORTS = [
        'phan-cong' => ['03', 'Danh sách phân công giám khảo', 'Cả hai vòng: tổ, giám khảo, dự án được giao, tình trạng chấm, cảnh báo xung đột lợi ích.', ['xlsx'], ['competition.reports', 'competition.judges', 'submissions.judges.assign'], false],
        'phieu-cham' => ['04', 'Phiếu chấm', 'Mỗi phiếu một trang, có chỗ ký. Phiếu chưa nộp để trống điểm để in và chấm tay.', ['docx', 'xlsx'], self::SCORES, true],
        'tong-hop-diem' => ['05', 'Bảng tổng hợp và đối soát điểm', 'Điểm từng giám khảo, điểm theo tiêu chí, độ lệch, kết quả xử lý, thứ hạng, khóa điểm.', ['xlsx'], self::SCORES, true],
        'xet-chon-chung-ket' => ['06', 'Danh sách xét chọn Chung kết – bản nội bộ', 'Có điểm, thứ hạng, số suất, lý do điều chỉnh, trạng thái duyệt.', ['xlsx', 'docx'], self::RESULTS, true],
        'cong-bo-chung-ket' => ['06', 'Danh sách vào Chung kết – bản công bố', 'Chỉ dự án đã duyệt; không có điểm, mã dự án hay thứ hạng.', ['xlsx', 'docx'], ['competition.reports', ...self::RESULTS], false],
        'xet-giai' => ['07', 'Bảng xét giải – bản nội bộ', 'Có điểm Chung kết, thứ hạng, loại giải, trạng thái phê duyệt.', ['xlsx', 'docx'], self::RESULTS, true],
        'phu-luc-khen-thuong' => ['07', 'Phụ lục khen thưởng – bản trình ký/công bố', 'Chỉ giải đã phê duyệt; không có điểm.', ['docx', 'xlsx'], ['competition.reports', ...self::RESULTS], false],
        'talent-pool' => ['08', 'Danh sách Talent Pool – bản nội bộ', 'Có minh chứng, điểm 05 tiêu chí, tỷ lệ biểu quyết, nhận xét.', ['xlsx', 'docx'], self::TALENT, true],
        'phieu-ca-nhan' => ['08', 'Phiếu cá nhân Talent Pool', 'Mỗi cá nhân một trang, có chỗ ký. Chỉ dùng nội bộ.', ['docx', 'xlsx'], self::TALENT, true],
        'cong-bo-talent-pool' => ['08', 'Danh sách Talent Pool – bản trình/công bố', 'Chỉ cá nhân đã phê duyệt; không có điểm, biểu quyết hay nhận xét.', ['docx', 'xlsx'], ['competition.reports', ...self::TALENT], false],
        'nguoi-huong-dan' => ['09', 'Danh sách người hướng dẫn', 'Theo từng dự án, kèm danh sách gộp theo người để in Giấy chứng nhận.', ['xlsx', 'docx'], ['competition.reports', 'competition.projects', 'submissions.projects.export'], false],
        'kinh-phi' => ['10', 'Bảng tổng hợp giải thưởng, kinh phí', 'Số giải, mức thưởng, thành tiền. Chỉ cộng giải đã phê duyệt.', ['xlsx'], self::RESULTS, true],
        'thong-ke' => ['11', 'Báo cáo thống kê', 'Số đơn vị, hồ sơ, cơ cấu khối và lĩnh vực, Chung kết, giải, tình trạng chấm.', ['xlsx', 'docx'], ['competition.reports', 'competition.statistics', 'submissions.projects.export'], false],
        'bien-ban-hop' => ['11', 'Khung biên bản họp', 'Điền sẵn số liệu, chừa chỗ ghi thành phần, ý kiến và kết luận.', ['docx'], ['competition.reports', ...self::RESULTS], false],
    ];

    public function index(Request $request, Competition $competition, CompetitionScores $scores)
    {
        $reports = array_filter(self::REPORTS, fn ($report) => self::allows($request->user(), $competition, $report[4]));
        $canScores = isset($reports['phieu-cham']);

        return view('admin.competitions.reports.index', [
            'competition' => $competition, 'reports' => $reports, 'stages' => JudgePortalController::STAGES,
            'audiences' => $competition->audiences()->pluck('name', 'id'),
            'judges' => $canScores ? $scores->judges($competition)->sortBy('name')->pluck('name', 'id') : collect(),
            'canResult' => self::allows($request->user(), $competition, self::RESULTS),
            'canRegistrations' => self::allows($request->user(), $competition, ['competition.projects', 'submissions.projects.export']),
            'canEligibility' => self::allows($request->user(), $competition, ['competition.reviews', 'submissions.projects.export']),
        ]);
    }

    public function download(Request $request, Competition $competition, string $report, CompetitionReports $reports, ProjectFlagScanner $scanner)
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        [$number, , , $formats, $permissions, $internal] = self::REPORTS[$report];
        abort_unless(self::allows($request->user(), $competition, $permissions), 403, 'Bạn chưa được phân quyền xuất báo cáo này.');
        $input = $request->validate([
            'dinh-dang' => ['nullable', Rule::in($formats)],
            'vong' => ['nullable', Rule::in(array_keys(JudgePortalController::STAGES))],
            'audience_id' => ['nullable', 'integer'],
            'judge_id' => ['nullable', 'integer'],
            'project_id' => ['nullable', 'integer'],
            'candidate_id' => ['nullable', 'integer'],
            'pham-vi' => ['nullable', Rule::in(['tat-ca', 'chung-ket', 'dat-giai'])],
            'ket-qua' => ['nullable', 'boolean'],
        ]);
        $format = $input['dinh-dang'] ?? $formats[0];
        $stage = $input['vong'] ?? 'ban-ket';
        $id = fn (string $key) => isset($input[$key]) ? (int) $input[$key] : null;
        // Cập nhật cờ xung đột lợi ích, lệch điểm trước khi in kết quả xử lý.
        if (in_array($report, ['phan-cong', 'tong-hop-diem'], true)) $scanner->sync($competition);

        $tables = match ($report) {
            'phan-cong' => $reports->assignments($competition),
            'phieu-cham' => $reports->scoreSheets($competition, $stage, $id('project_id'), $id('judge_id'), $id('audience_id')),
            'tong-hop-diem' => $reports->summary($competition, $stage),
            'xet-chon-chung-ket' => $reports->finalists($competition, false),
            'cong-bo-chung-ket' => $reports->finalists($competition, true),
            'xet-giai' => $reports->awards($competition, false),
            'phu-luc-khen-thuong' => $reports->awards($competition, true),
            'talent-pool' => $reports->talents($competition, false),
            'phieu-ca-nhan' => $reports->talentForms($competition, $id('candidate_id')),
            'cong-bo-talent-pool' => $reports->talents($competition, true),
            // Kết quả dự án chỉ in khi người xuất được xem kết quả xét giải.
            'nguoi-huong-dan' => $reports->mentors($competition, $input['pham-vi'] ?? 'tat-ca', $request->boolean('ket-qua') && self::allows($request->user(), $competition, self::RESULTS)),
            'kinh-phi' => $reports->budget($competition),
            'thong-ke' => $reports->statistics($competition),
            'bien-ban-hop' => $reports->minutes($competition),
        };
        $back = redirect()->route('admin.competitions.reports.index', $competition);
        if (!$tables) return $back->withErrors(['report' => 'Chưa có phiếu nào theo lựa chọn này.']);
        if (count($tables) > self::MAX_SHEETS) return $back->withErrors(['report' => 'Có '.count($tables).' phiếu, vượt '.self::MAX_SHEETS.' phiếu mỗi tệp. Hãy chọn thêm khối hoặc giám khảo để tách nhỏ.']);

        $path = tempnam(sys_get_temp_dir(), 'report-');
        ($format === 'docx' ? new DocxReport() : new XlsxReport())->save($tables, $competition->name, $path);
        $name = implode('-', array_filter([$number, $report, in_array($report, ['phieu-cham', 'tong-hop-diem'], true) ? $stage : null, $internal ? 'noi-bo' : null, $competition->slug, now()->format('Ymd-His')]));

        return response()->download($path, $name.'.'.$format, ['Content-Type' => $format === 'docx'
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    private static function allows(User $user, Competition $competition, array $permissions): bool
    {
        return collect($permissions)->contains(fn ($permission) => $user->hasCompetitionPermission($competition, $permission));
    }
}
