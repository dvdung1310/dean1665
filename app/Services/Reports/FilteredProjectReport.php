<?php

namespace App\Services\Reports;

use App\Models\Competition;
use App\Support\ProjectSheetGroups;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\{Coordinate, DataType};
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Fill};
use PhpOffice\PhpSpreadsheet\Worksheet\{PageSetup, Worksheet};

/** "Xuất theo bộ lọc": đúng các dự án đang lọc và đúng các cột đang bật ở trang Quản lý dự án. */
class FilteredProjectReport
{
    /** Cột của bảng Quản lý dự án: khóa => [tên, độ rộng tương đối trên trang, độ rộng trong Excel]. */
    public const COLUMNS = [
        'id' => ['ID', 5, 8], 'code' => ['Mã hồ sơ', 10, 20], 'title' => ['Tiêu đề', 18, 36],
        'category' => ['Lĩnh vực', 9, 20], 'audience' => ['Đối tượng', 9, 16], 'province' => ['Tỉnh/Thành phố', 9, 22],
        'institution' => ['Đơn vị đăng ký dự thi', 12, 30], 'sender' => ['Đơn vị cử dự án', 12, 30],
        'leader' => ['Trưởng nhóm', 10, 22], 'members' => ['Số thành viên', 6, 10], 'mentors' => ['Người hướng dẫn', 13, 30],
        'round' => ['Các vòng thi', 11, 18], 'status' => ['Trạng thái', 9, 16], 'state' => ['Tình trạng hồ sơ', 11, 26], 'version' => ['Phiên bản nộp', 9, 18],
        'manager' => ['TK quản lý', 8, 28], 'submitted' => ['Thời gian nộp', 9, 17], 'score' => ['Điểm', 5, 9], 'action' => ['Action', 8, 0],
    ];

    /** Cột bổ sung theo mẫu "Danh sách hồ sơ đăng ký/tiếp nhận": mặc định tắt để bảng không quá rộng. */
    public const OPTIONAL = ['code', 'institution', 'sender', 'leader', 'members', 'mentors', 'state', 'version'];

    /** Các cột sẽ xuất, theo thứ tự trên trang; Tiêu đề luôn có. Không truyền thì lấy các cột mặc định. */
    public static function columns(?string $picked): array
    {
        $keys = array_diff(array_keys(self::COLUMNS), ['action']);
        $wanted = $picked === null ? array_diff($keys, self::OPTIONAL) : ['title', ...explode(',', $picked)];

        return array_values(array_intersect($keys, $wanted));
    }

    /**
     * @param  Collection<int, array>  $rows  mỗi dòng có đủ khóa của COLUMNS cùng category_id, audience_id
     * @param  list<string>  $columns
     */
    public function build(Competition $competition, Collection $rows, array $columns, string $filterNote): Spreadsheet
    {
        $book = new Spreadsheet();
        $book->getProperties()->setTitle('Danh sách dự án')->setSubject($competition->name)->setCreator('Ban Tổ chức');
        $this->fill($book->getActiveSheet()->setTitle('Theo bộ lọc'), $competition, $rows, $columns, $filterNote);
        foreach (ProjectSheetGroups::for($competition, $rows) as $group) {
            $this->fill($book->createSheet()->setTitle($group['tab']), $competition, $group['projects'], $columns, $filterNote, $group['label']);
        }
        $book->setActiveSheetIndex(0);

        return $book;
    }

    private function fill(Worksheet $sheet, Competition $competition, Collection $rows, array $columns, string $filterNote, string $groupLabel = ''): void
    {
        $last = Coordinate::stringFromColumnIndex(count($columns) + 1);
        $lines = [
            'DANH SÁCH DỰ ÁN'.($groupLabel !== '' ? ' – '.$groupLabel : ''),
            $competition->name,
            'Xuất lúc '.now()->format('H:i d/m/Y').'  ·  Tổng số: '.$rows->count().' dự án  ·  Bộ lọc: '.($filterNote ?: 'Tất cả dự án'),
        ];
        // Không gộp ô: khi chỉ chọn vài cột, dòng tiêu đề vẫn tràn sang phải và đọc được đầy đủ.
        foreach ($lines as $index => $line) $sheet->setCellValueExplicit('A'.($index + 1), $line, DataType::TYPE_STRING);
        $sheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '0B3D91']]]);
        $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true, 'size' => 12]]);
        $sheet->getStyle('A3')->applyFromArray(['font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475467']]]);

        $sheet->setCellValue('A5', 'STT');
        $sheet->getColumnDimension('A')->setWidth(6);
        foreach ($columns as $index => $key) {
            $sheet->setCellValue([$index + 2, 5], self::COLUMNS[$key][0]);
            $sheet->getColumnDimensionByColumn($index + 2)->setWidth(self::COLUMNS[$key][2]);
        }
        $lastRow = 5 + max(1, $rows->count());
        foreach ($rows->values() as $index => $item) {
            $sheet->setCellValue([1, $index + 6], $index + 1);
            foreach ($columns as $col => $key) {
                $cell = [$col + 2, $index + 6];
                $value = $item[$key] ?? null;
                if ($value === null || $value === '') continue;
                if ($value instanceof Carbon) $sheet->setCellValue($cell, ExcelDate::PHPToExcel($value));
                elseif (is_int($value) || is_float($value)) $sheet->setCellValue($cell, $value);
                else $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING); // chặn chèn công thức
            }
        }

        $sheet->getStyle("A5:{$last}5")->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true]]);
        $sheet->getStyle("A5:{$last}{$lastRow}")->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '98A2B3']]]]);
        $sheet->getStyle("A6:{$last}{$lastRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        foreach (['submitted' => 'dd/mm/yyyy hh:mm', 'score' => '0.0'] as $key => $format) {
            $position = array_search($key, $columns, true);
            if ($position === false) continue;
            $letter = Coordinate::stringFromColumnIndex($position + 2);
            $sheet->getStyle("{$letter}6:{$letter}{$lastRow}")->getNumberFormat()->setFormatCode($format);
        }
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(5)->setRowHeight(34);
        $sheet->freezePane('A6');
        $sheet->setAutoFilter("A5:{$last}{$lastRow}");
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(5, 5);
    }
}
