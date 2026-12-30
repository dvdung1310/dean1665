<?php

namespace App\Services\Reports;

use App\Models\{Competition, ProjectReview};
use App\Services\CompetitionTableManager;
use App\Support\{ProjectMembers, ProjectSheetGroups};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\{Coordinate, DataType};
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Fill};
use PhpOffice\PhpSpreadsheet\Worksheet\{PageSetup, Worksheet};

/**
 * Báo cáo 01 – Danh sách hồ sơ đăng ký/tiếp nhận.
 *
 * Bản tổng hợp chỉ có thông tin hồ sơ; bản nội bộ (được phân quyền) thêm thông tin cá nhân chi tiết
 * của trưởng nhóm, thành viên, người hướng dẫn và cán bộ nộp bài.
 */
class RegistrationReport
{
    public const TITLE = 'DANH SÁCH HỒ SƠ ĐĂNG KÝ/TIẾP NHẬN';

    private const HEADER_ROW = 5;

    private const BASE_COLUMNS = [
        ['STT', 6], ['Mã hồ sơ', 20], ['Tên dự án', 36], ['Khối / đối tượng', 16], ['Lĩnh vực', 20],
        ['Đơn vị đăng ký dự thi', 30], ['Đơn vị cử dự án', 30], ['Trưởng nhóm', 22], ['Số thành viên', 10],
        ['Người hướng dẫn', 30], ['Ngày/giờ nộp', 17], ['Tình trạng hồ sơ', 26], ['Phiên bản nộp', 18],
    ];

    private const PRIVATE_COLUMNS = [
        ['Trưởng nhóm – ngày sinh', 13], ['Trưởng nhóm – SĐT', 14], ['Trưởng nhóm – email', 26], ['Trưởng nhóm – trường/lớp', 26],
        ['Thành viên (họ tên – ngày sinh – trường/lớp – vai trò – SĐT – email)', 60],
        ['Người hướng dẫn (họ tên – đơn vị – vai trò)', 40],
        ['Cán bộ nộp bài – họ tên', 22], ['Cán bộ nộp bài – chức vụ, đơn vị', 28], ['Cán bộ nộp bài – SĐT', 14], ['Cán bộ nộp bài – email', 26],
    ];

    public function __construct(private CompetitionTableManager $tables) {}

    /** @param  Collection<int, object>  $projects  dòng bảng projects đã lọc (data là chuỗi JSON) */
    public function build(Competition $competition, Collection $projects, bool $internal, string $filterNote = ''): Spreadsheet
    {
        $rows = $this->rows($competition, $projects);
        $book = new Spreadsheet();
        $book->getProperties()->setTitle(self::TITLE)->setSubject($competition->name)->setCreator('Ban Tổ chức');
        $sheet = $book->getActiveSheet()->setTitle('Danh sách hồ sơ');
        $this->fillList($sheet, $competition, $rows, $internal, $filterNote);
        $this->fillSummary($book->createSheet()->setTitle('Thống kê'), $competition, $rows);
        foreach (ProjectSheetGroups::for($competition, $rows) as $group) {
            $groupRows = $group['projects']->map(fn ($item, $index) => ['no' => $index + 1] + $item);
            $this->fillList($book->createSheet()->setTitle($group['tab']), $competition, $groupRows, $internal, $filterNote, $group['label']);
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** Gom dữ liệu hiển thị cho từng hồ sơ; trang Quản lý dự án cũng dùng cho các cột bổ sung. */
    public function rows(Competition $competition, Collection $projects): Collection
    {
        $ids = $projects->pluck('id');
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        $members = DB::table($this->tables->table($competition, 'members'))->whereIn('project_id', $ids)->orderBy('id')->get()->groupBy('project_id');
        $reviews = ProjectReview::where('competition_id', $competition->id)->whereIn('project_id', $ids)
            ->withCount(['events as supplements' => fn ($q) => $q->where('action', 'supplemented')])->get()->keyBy('project_id');

        return $projects->values()->map(function ($project, $index) use ($categories, $audiences, $members, $reviews) {
            $data = is_array($project->data) ? $project->data : (json_decode($project->data ?: '{}', true) ?: []);
            $team = collect($members[$project->id] ?? [])->sortBy(fn ($m) => $m->role === 'leader' ? 0 : 1)->values();
            $leaderRow = $team->firstWhere('role', 'leader');
            $leaderData = $leaderRow ? (json_decode($leaderRow->data ?: '{}', true) ?: []) : [];
            $leader = ($data['leader'] ?? []) + ['name' => null];
            $mentors = collect($data['mentors'] ?? [])->filter(fn ($m) => filled($m['name'] ?? null))->values();
            $officer = $data['officer'] ?? [];
            $review = $reviews[$project->id] ?? null;
            $memberCount = $team->count() ?: (filled($leader['name']) ? 1 : 0);

            return [
                'no' => $index + 1,
                'id' => $project->id,
                'code' => $project->code,
                'title' => $project->title,
                'category_id' => $project->category_id,
                'audience_id' => $project->audience_id,
                'audience' => $audiences[$project->audience_id] ?? '',
                'category' => $categories[$project->category_id] ?? '',
                'institution' => $data['institution']['name'] ?? ($leader['school'] ?? ''),
                'sender' => ($data['province']['name'] ?? null) ?: ($officer['unit'] ?? ''),
                'leader' => $leaderRow->name ?? $leader['name'] ?? '',
                'members' => $memberCount,
                'mentors' => $mentors->map(fn ($m) => $m['name'].(filled($m['unit'] ?? null) ? ' ('.$m['unit'].')' : ''))->implode("\n"),
                'submitted_at' => $project->submitted_at ? Carbon::parse($project->submitted_at) : null,
                'state' => $this->state($project->status, $review),
                'version' => $this->version($project, $review),
                // Thông tin cá nhân – chỉ dùng cho bản nội bộ.
                'leader_birth' => ProjectMembers::date($leaderData['birth_date'] ?? $leader['birth_date'] ?? null),
                'leader_phone' => $leaderRow->phone ?? $leader['phone'] ?? '',
                'leader_email' => $leaderRow->email ?? $leader['email'] ?? '',
                'leader_study' => collect([$leaderData['class'] ?? $leader['class'] ?? null, $leaderData['school'] ?? $leader['school'] ?? null])->filter()->implode(', '),
                'member_lines' => $team->map(function ($m, $i) {
                    $d = json_decode($m->data ?: '{}', true) ?: [];
                    $role = $m->role === 'leader' ? 'Trưởng nhóm' : (($d['team_role'] ?? null) ?: 'Thành viên');
                    $study = collect([$d['class'] ?? null, $d['school'] ?? null])->filter()->implode(', ');

                    return ($i + 1).'. '.collect([$m->name, ProjectMembers::date($d['birth_date'] ?? null), $study ?: '—', $role, $m->phone ?: '—', $m->email ?: '—'])->implode(' – ');
                })->implode("\n"),
                'mentor_lines' => $mentors->map(fn ($m, $i) => ($i + 1).'. '.collect([$m['name'], ($m['unit'] ?? null) ?: '—', ($m['role'] ?? null) ?: '—'])->implode(' – '))->implode("\n"),
                'officer_name' => $officer['name'] ?? '',
                'officer_unit' => collect([$officer['position'] ?? null, $officer['unit'] ?? null])->filter()->implode(', '),
                'officer_phone' => $officer['phone'] ?? '',
                'officer_email' => $officer['email'] ?? '',
            ];
        });
    }

    /** Tình trạng hồ sơ theo quy trình: nháp → đã nộp → tiếp nhận/thẩm định → kết quả. */
    public static function state(string $status, ?ProjectReview $review): string
    {
        if ($status === 'draft') return 'Nháp – chưa nộp';
        if ($status === 'submitted') return 'Đã nộp – chờ tiếp nhận';

        return match ($review?->decision) {
            'valid' => 'Hợp lệ',
            'invalid' => 'Không hợp lệ',
            'supplement' => $review->supplemented_at
                ? 'Đã bổ sung – chờ thẩm định lại'
                : 'Yêu cầu bổ sung'.($review->supplement_deadline ? ' (hạn '.$review->supplement_deadline->format('d/m/Y H:i').')' : ''),
            default => 'Đã tiếp nhận – đang thẩm định',
        };
    }

    /** Phiên bản nộp: lần 1 là bản gốc, mỗi lần đơn vị bổ sung theo yêu cầu tăng thêm một phiên bản. */
    private function version(object $project, ?ProjectReview $review): string
    {
        if ($project->status === 'draft') return '—';
        $supplements = (int) ($review->supplements ?? 0);

        return $supplements ? 'Lần '.($supplements + 1).' (bổ sung lần '.$supplements.')' : 'Lần 1 (bản gốc)';
    }

    private function fillList(Worksheet $sheet, Competition $competition, Collection $rows, bool $internal, string $filterNote, string $groupLabel = ''): void
    {
        $columns = $internal ? [...self::BASE_COLUMNS, ...self::PRIVATE_COLUMNS] : self::BASE_COLUMNS;
        $last = Coordinate::stringFromColumnIndex(count($columns));
        $baseLast = Coordinate::stringFromColumnIndex(count(self::BASE_COLUMNS));

        $sheet->mergeCells("A1:{$last}1");
        $sheet->setCellValueExplicit('A1', self::TITLE.($groupLabel !== '' ? ' – '.$groupLabel : ''), DataType::TYPE_STRING);
        $sheet->mergeCells("A2:{$last}2");
        $sheet->setCellValueExplicit('A2', $competition->name, DataType::TYPE_STRING);
        $sheet->mergeCells("A3:{$last}3");
        $sheet->setCellValueExplicit('A3', collect([
            $internal ? 'BẢN NỘI BỘ – có thông tin cá nhân, chỉ dùng cho người được phân quyền, không chia sẻ ra ngoài.' : 'Bản tổng hợp – không chứa thông tin cá nhân chi tiết.',
            'Xuất lúc '.now()->format('H:i d/m/Y'),
            'Tổng số: '.$rows->count().' hồ sơ',
            $filterNote ? 'Bộ lọc: '.$filterNote : null,
        ])->filter()->implode('  ·  '), DataType::TYPE_STRING);

        foreach ($columns as $index => [$label, $width]) {
            $sheet->setCellValue([$index + 1, self::HEADER_ROW], $label);
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        $row = self::HEADER_ROW + 1;
        foreach ($rows as $item) {
            $values = [$item['no'], $item['code'], $item['title'], $item['audience'], $item['category'], $item['institution'], $item['sender'],
                $item['leader'], $item['members'], $item['mentors'], $item['submitted_at'], $item['state'], $item['version']];
            if ($internal) {
                $values = [...$values, $item['leader_birth'], $item['leader_phone'], $item['leader_email'], $item['leader_study'], $item['member_lines'],
                    $item['mentor_lines'], $item['officer_name'], $item['officer_unit'], $item['officer_phone'], $item['officer_email']];
            }
            foreach ($values as $col => $value) {
                $cell = [$col + 1, $row];
                if ($value instanceof Carbon) $sheet->setCellValue($cell, ExcelDate::PHPToExcel($value));
                elseif (is_int($value)) $sheet->setCellValue($cell, $value);
                else $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING); // chặn chèn công thức
            }
            $row++;
        }
        $lastRow = max(self::HEADER_ROW + 1, $row - 1);

        $sheet->getStyle("A1:{$last}1")->applyFromArray(['font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '0B3D91']]]);
        $sheet->getStyle("A2:{$last}2")->applyFromArray(['font' => ['bold' => true, 'size' => 12]]);
        $sheet->getStyle("A3:{$last}3")->applyFromArray(['font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => $internal ? 'B42318' : '475467'], 'bold' => $internal]]);
        $sheet->getStyle("A1:{$last}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $header = ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]];
        $sheet->getStyle("A5:{$baseLast}5")->applyFromArray($header);
        if ($internal) {
            $first = Coordinate::stringFromColumnIndex(count(self::BASE_COLUMNS) + 1);
            $sheet->getStyle("{$first}5:{$last}5")->applyFromArray(array_replace_recursive($header, ['fill' => ['startColor' => ['rgb' => 'B42318']]]));
        }
        $sheet->getStyle("A5:{$last}{$lastRow}")->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '98A2B3']]]]);
        $sheet->getStyle("A6:{$last}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        foreach (['A', 'I'] as $center) $sheet->getStyle("{$center}6:{$center}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("K6:K{$lastRow}")->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(34);
        $sheet->freezePane('D6');
        $sheet->setAutoFilter("A5:{$last}{$lastRow}");

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(self::HEADER_ROW, self::HEADER_ROW);
        $sheet->getPageMargins()->setLeft(0.3)->setRight(0.3)->setTop(0.5)->setBottom(0.5);
        $sheet->getHeaderFooter()->setOddFooter('&L'.($internal ? 'BẢN NỘI BỘ – KHÔNG CHIA SẺ' : 'Bản tổng hợp').'&RTrang &P/&N');
    }

    /** Sheet thống kê nhanh: theo tình trạng, lĩnh vực và khối. */
    private function fillSummary(Worksheet $sheet, Competition $competition, Collection $rows): void
    {
        $sheet->setCellValueExplicit('A1', 'THỐNG KÊ HỒ SƠ – '.$competition->name, DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0B3D91');
        $sheet->getColumnDimension('A')->setWidth(42);
        $sheet->getColumnDimension('B')->setWidth(12);
        $row = 3;
        foreach (['Tình trạng hồ sơ' => 'state', 'Lĩnh vực' => 'category', 'Khối / đối tượng' => 'audience'] as $label => $key) {
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("B{$row}", 'Số hồ sơ');
            $sheet->getStyle("A{$row}:B{$row}")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']]]);
            $start = $row;
            $groups = $rows->groupBy(fn ($item) => $key === 'state' ? preg_replace('/ \(hạn .*\)$/u', '', $item[$key]) : ($item[$key] ?: '(Chưa chọn)'));
            foreach ($groups->map->count()->sortDesc() as $name => $count) {
                $row++;
                $sheet->setCellValueExplicit("A{$row}", (string) $name, DataType::TYPE_STRING);
                $sheet->setCellValue("B{$row}", $count);
            }
            $row++;
            $sheet->setCellValue("A{$row}", 'Tổng cộng');
            $sheet->setCellValue("B{$row}", $rows->count());
            $sheet->getStyle("A{$row}:B{$row}")->getFont()->setBold(true);
            $sheet->getStyle("A{$start}:B{$row}")->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '98A2B3']]]]);
            $row += 2;
        }
    }
}
