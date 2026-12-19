<?php

namespace App\Services\Reports;

use App\Models\{Competition, ProjectReview};
use App\Services\CompetitionTableManager;
use App\Support\SubmissionFiles;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\{Coordinate, DataType};
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Fill};
use PhpOffice\PhpSpreadsheet\Worksheet\{PageSetup, Worksheet};

/** Báo cáo 02 – Bảng thẩm định tính hợp lệ của các hồ sơ ở trạng thái "Thẩm định". */
class EligibilityReport
{
    public const TITLE = 'BẢNG THẨM ĐỊNH TÍNH HỢP LỆ';

    public const PENDING = 'Chưa thẩm định';

    /** Các tệp hệ thống bắt buộc khi nộp chính thức; ảnh đội thi lưu trong data của dự án. */
    public const REQUIRED_FILES = [
        'registration_letter' => 'Công văn cử dự thi',
        'explanation' => 'Thuyết minh',
        'video' => 'Video thuyết minh',
        'team_image' => 'Ảnh đội thi',
    ];

    private const HEADER_ROW = 5;

    private const COLUMNS = [
        ['STT', 6], ['Mã hồ sơ', 20], ['Dự án', 36], ['Đơn vị đăng ký dự thi', 28], ['Đơn vị cử dự án', 26],
        ['Khối / đối tượng', 15], ['Lĩnh vực', 20], ['Tệp bắt buộc', 28], ['Trạng thái', 17], ['Lý do', 44],
        ['Hạn bổ sung', 17], ['Người thẩm định', 22], ['Ngày, giờ xử lý', 17],
    ];

    private const STATE_COLORS = [
        'Hợp lệ' => ['D1FADF', '027A48'],
        'Yêu cầu bổ sung' => ['FEF0C7', 'B54708'],
        'Không hợp lệ' => ['FEE4E2', 'B42318'],
    ];

    public function __construct(private CompetitionTableManager $tables) {}

    /** @param  Collection<int, object>  $projects  dòng bảng projects đã lọc (data là chuỗi JSON) */
    public function build(Competition $competition, Collection $projects, string $filterNote = ''): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getProperties()->setTitle(self::TITLE)->setSubject($competition->name)->setCreator('Ban Tổ chức');
        $this->fill($book->getActiveSheet()->setTitle('Thẩm định hợp lệ'), $competition, $this->rows($competition, $projects), $filterNote);

        return $book;
    }

    private function rows(Competition $competition, Collection $projects): Collection
    {
        $ids = $projects->pluck('id');
        $categories = $competition->categories()->pluck('name', 'id');
        $audiences = $competition->audiences()->pluck('name', 'id');
        $documents = DB::table($this->tables->table($competition, 'documents'))->whereIntegerInRaw('project_id', $ids)->get()->groupBy('project_id');
        $reviews = ProjectReview::with('reviewer')->where('competition_id', $competition->id)->whereIntegerInRaw('project_id', $ids)->get()->keyBy('project_id');

        return $projects->values()->map(function ($project) use ($categories, $audiences, $documents, $reviews) {
            $data = json_decode($project->data ?: '{}', true) ?: [];
            $review = $reviews[$project->id] ?? null;
            $decided = filled($review?->decision); // bản ghi có thể chỉ lưu việc chuyển lĩnh vực
            $present = collect($documents[$project->id] ?? [])->map(fn ($document) => SubmissionFiles::type($document))->all();
            if (filled($data['team_image'] ?? null)) $present[] = 'team_image';

            return [
                'code' => $project->code,
                'title' => $project->title,
                'institution' => $data['institution']['name'] ?? ($data['leader']['school'] ?? ''),
                'sender' => ($data['province']['name'] ?? null) ?: ($data['officer']['unit'] ?? ''),
                'audience' => $audiences[$project->audience_id] ?? '',
                'category' => $categories[$project->category_id] ?? '',
                'files' => collect(self::REQUIRED_FILES)->map(fn ($label, $type) => in_array($type, $present, true) ? '✓ '.$label : '✗ '.$label.' (thiếu)')->implode("\n"),
                'complete' => !array_diff(array_keys(self::REQUIRED_FILES), $present),
                'state' => $decided ? $review->decisionLabel() : self::PENDING,
                'reason' => $decided ? $this->reason($review) : '',
                'deadline' => $decided ? $review->supplement_deadline : null,
                'reviewer' => $decided ? ($review->reviewer?->name ?? '') : '',
                'reviewed_at' => $decided ? $review->reviewed_at : null,
            ];
        });
    }

    /** Lý do kèm ghi chú nếu đơn vị đã bổ sung sau lần yêu cầu gần nhất và đang chờ thẩm định lại. */
    private function reason(ProjectReview $review): string
    {
        $waiting = $review->decision === 'supplement' && $review->supplemented_at
            && (!$review->reviewed_at || $review->supplemented_at->gte($review->reviewed_at));

        return collect([
            $review->reason,
            $waiting ? '[Đơn vị đã bổ sung lúc '.$review->supplemented_at->format('H:i d/m/Y').' – chờ thẩm định lại]' : null,
        ])->filter()->implode("\n");
    }

    private function fill(Worksheet $sheet, Competition $competition, Collection $rows, string $filterNote): void
    {
        $last = Coordinate::stringFromColumnIndex(count(self::COLUMNS));
        $counts = $rows->countBy('state');

        $info = [
            1 => self::TITLE,
            2 => $competition->name,
            3 => collect([
                'Xuất lúc '.now()->format('H:i d/m/Y'),
                'Tổng số: '.$rows->count().' hồ sơ',
                ...collect([...array_values(ProjectReview::DECISIONS), self::PENDING])->map(fn ($state) => $state.': '.($counts[$state] ?? 0)),
                $filterNote ? 'Bộ lọc: '.$filterNote : null,
            ])->filter()->implode('  ·  '),
        ];
        foreach ($info as $line => $text) {
            $sheet->mergeCells("A{$line}:{$last}{$line}");
            $sheet->setCellValueExplicit("A{$line}", $text, DataType::TYPE_STRING);
        }
        foreach (self::COLUMNS as $index => [$label, $width]) {
            $sheet->setCellValue([$index + 1, self::HEADER_ROW], $label);
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($width);
        }

        $first = self::HEADER_ROW + 1;
        $lastRow = max($first, self::HEADER_ROW + $rows->count());
        $sheet->getStyle("A1:{$last}1")->applyFromArray(['font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '0B3D91']]]);
        $sheet->getStyle("A2:{$last}2")->applyFromArray(['font' => ['bold' => true, 'size' => 12]]);
        $sheet->getStyle("A3:{$last}3")->applyFromArray(['font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475467']]]);
        $sheet->getStyle("A1:{$last}3")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A'.self::HEADER_ROW.":{$last}".self::HEADER_ROW)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A'.self::HEADER_ROW.":{$last}{$lastRow}")->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '98A2B3']]]]);
        $sheet->getStyle("A{$first}:{$last}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        foreach (['A', 'I', 'K', 'M'] as $center) $sheet->getStyle("{$center}{$first}:{$center}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (['K', 'M'] as $date) $sheet->getStyle("{$date}{$first}:{$date}{$lastRow}")->getNumberFormat()->setFormatCode('dd/mm/yyyy hh:mm');

        foreach ($rows as $index => $item) {
            $row = $first + $index;
            $values = [$index + 1, $item['code'], $item['title'], $item['institution'], $item['sender'], $item['audience'], $item['category'],
                $item['files'], $item['state'], $item['reason'], $item['deadline'], $item['reviewer'], $item['reviewed_at']];
            foreach ($values as $col => $value) {
                $cell = [$col + 1, $row];
                if ($value instanceof Carbon) $sheet->setCellValue($cell, ExcelDate::PHPToExcel($value));
                elseif (is_int($value)) $sheet->setCellValue($cell, $value);
                elseif (filled($value)) $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING); // chặn chèn công thức
            }
            if (!$item['complete']) $sheet->getStyle("H{$row}")->getFont()->getColor()->setRGB('B42318');
            if ($colors = self::STATE_COLORS[$item['state']] ?? null) {
                $sheet->getStyle("I{$row}")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => $colors[1]]], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $colors[0]]]]);
            }
        }

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(self::HEADER_ROW)->setRowHeight(34);
        $sheet->freezePane('D'.$first);
        $sheet->setAutoFilter('A'.self::HEADER_ROW.":{$last}{$lastRow}");
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(self::HEADER_ROW, self::HEADER_ROW);
        $sheet->getPageMargins()->setLeft(0.3)->setRight(0.3)->setTop(0.5)->setBottom(0.5);
        $sheet->getHeaderFooter()->setOddFooter('&LBảng thẩm định tính hợp lệ&RTrang &P/&N');
    }
}
