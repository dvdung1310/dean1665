<?php

namespace App\Services\Reports;

use PhpOffice\PhpSpreadsheet\Cell\{Coordinate, DataType};
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\{Alignment, Border, Fill};
use PhpOffice\PhpSpreadsheet\Worksheet\{PageSetup, Worksheet};
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Ghi các ReportTable ra tệp Excel, mỗi bảng một sheet. */
class XlsxReport
{
    private const FORMATS = ['score' => '0.00', 'money' => '#,##0', 'percent' => '0.0%'];

    /** @param  ReportTable[]  $tables */
    public function save(array $tables, string $competition, string $path): void
    {
        $book = new Spreadsheet();
        $book->getProperties()->setTitle($tables[0]->title)->setSubject($competition)->setCreator('Ban Tổ chức');
        $book->removeSheetByIndex(0);
        $names = [];
        foreach ($tables as $table) {
            $sheet = new Worksheet($book, $this->sheetName($table->name, $names));
            $book->addSheet($sheet);
            $this->fill($sheet, $table, $competition);
        }
        $book->setActiveSheetIndex(0);
        (new Xlsx($book))->save($path);
        $book->disconnectWorksheets();
    }

    /** Tên sheet hợp lệ: tối đa 31 ký tự, không ký tự cấm, không trùng. */
    private function sheetName(string $name, array &$used): string
    {
        $base = trim(str_replace(['[', ']', '*', '/', '\\', '?', ':', "'"], ' ', $name)) ?: 'Sheet';
        for ($i = 1; ; $i++) {
            $suffix = $i > 1 ? ' ('.$i.')' : '';
            $candidate = mb_substr($base, 0, 31 - mb_strlen($suffix)).$suffix;
            if (!isset($used[mb_strtolower($candidate)])) break;
        }
        $used[mb_strtolower($candidate)] = true;

        return $candidate;
    }

    private function fill(Worksheet $sheet, ReportTable $table, string $competition): void
    {
        $last = Coordinate::stringFromColumnIndex(count($table->columns));
        $width = array_sum(array_column($table->columns, 1));
        $line = function (int $row, string $text) use ($sheet, $last) {
            $sheet->mergeCells("A{$row}:{$last}{$row}");
            $sheet->setCellValueExplicit("A{$row}", $text, DataType::TYPE_STRING);
        };
        $line(1, $table->title);
        $line(2, $competition);
        if ($table->subtitle !== '') $line(3, $table->subtitle);
        $sheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '0B3D91']]]);
        $sheet->getStyle('A2')->applyFromArray(['font' => ['bold' => true, 'size' => 12]]);
        $sheet->getStyle('A3')->applyFromArray(['font' => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475467']]]);
        $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(24);
        $this->height($sheet, 3, $table->subtitle, $width);

        $row = 4;
        foreach ($table->info as $label => $value) $this->paragraph($sheet, $line, $row++, $label.': '.$value, $width);

        $header = $row + 1;
        foreach ($table->columns as $index => $column) {
            $sheet->setCellValueExplicit([$index + 1, $header], $column[0], DataType::TYPE_STRING);
            $sheet->getColumnDimensionByColumn($index + 1)->setWidth($column[1]);
        }
        $sheet->getStyle("A{$header}:{$last}{$header}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0B3D91']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $headerLines = collect($table->columns)->max(fn ($column) => (int) ceil(mb_strlen($column[0]) / max(1, $column[1] * 0.85)));
        $sheet->getRowDimension($header)->setRowHeight(max(34, 16 * $headerLines));

        $first = $header + 1;
        $end = max($first, $header + count($table->rows));
        $sheet->getStyle("A{$header}:{$last}{$end}")->applyFromArray(['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '98A2B3']]]]);
        $sheet->getStyle("A{$first}:{$last}{$end}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
        foreach ($table->columns as $index => $column) {
            $type = $column[2] ?? 'text';
            if ($type === 'text') continue;
            $letter = Coordinate::stringFromColumnIndex($index + 1);
            $style = $sheet->getStyle("{$letter}{$first}:{$letter}{$end}");
            $style->getAlignment()->setHorizontal($type === 'money' ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_CENTER);
            if (isset(self::FORMATS[$type])) $style->getNumberFormat()->setFormatCode(self::FORMATS[$type]);
        }
        foreach ($table->rows as $index => $values) {
            foreach (array_values($values) as $col => $value) {
                $cell = [$col + 1, $first + $index];
                if (is_int($value) || is_float($value)) $sheet->setCellValue($cell, $value);
                elseif (filled($value)) $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING); // chặn chèn công thức
            }
            if (in_array($index, $table->boldRows, true)) $sheet->getStyle('A'.($first + $index).":{$last}".($first + $index))->getFont()->setBold(true);
        }

        $row = $end + 2;
        foreach ($table->notes as $label => $value) $this->paragraph($sheet, $line, $row++, $label.': '.$value, $width);
        if ($table->signatures) $this->signatures($sheet, $table->signatures, count($table->columns), $row + 1);

        // Phiếu in và bảng có dòng tổng không cần lọc; danh sách thì cố định tiêu đề và bật bộ lọc.
        if (!$table->info) {
            $sheet->freezePane('A'.$first);
            if (!$table->boldRows && $table->rows) $sheet->setAutoFilter("A{$header}:{$last}{$end}");
        }
        $sheet->getPageSetup()->setOrientation($table->landscape ? PageSetup::ORIENTATION_LANDSCAPE : PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd($header, $header);
        $sheet->getPageMargins()->setLeft(0.4)->setRight(0.4)->setTop(0.5)->setBottom(0.5);
        $sheet->getHeaderFooter()->setOddFooter('&RTrang &P/&N');
    }

    private function paragraph(Worksheet $sheet, \Closure $line, int $row, string $text, float $width): void
    {
        $line($row, $text);
        $sheet->getStyle("A{$row}")->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $this->height($sheet, $row, $text, $width);
    }

    /** Excel không tự giãn dòng cho ô gộp nên ước lượng chiều cao theo số ký tự. */
    private function height(Worksheet $sheet, int $row, string $text, float $width): void
    {
        $lines = collect(explode("\n", $text))->sum(fn ($part) => max(1, (int) ceil(mb_strlen($part) / max(1, $width))));
        $sheet->getRowDimension($row)->setRowHeight(min(400, 16 * $lines));
    }

    private function signatures(Worksheet $sheet, array $signatures, int $columns, int $row): void
    {
        $count = count($signatures);
        foreach ($signatures as $i => $signature) {
            $from = Coordinate::stringFromColumnIndex(intdiv($i * $columns, $count) + 1);
            $to = Coordinate::stringFromColumnIndex(intdiv(($i + 1) * $columns, $count));
            foreach ([[$row, $signature, ['bold' => true]], [$row + 1, '(Ký, ghi rõ họ tên)', ['italic' => true, 'size' => 10]]] as [$at, $text, $font]) {
                if ($from !== $to) $sheet->mergeCells("{$from}{$at}:{$to}{$at}");
                $sheet->setCellValueExplicit("{$from}{$at}", $text, DataType::TYPE_STRING);
                $sheet->getStyle("{$from}{$at}")->applyFromArray(['font' => $font, 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true]]);
            }
        }
        $sheet->getRowDimension($row + 2)->setRowHeight(70);
    }
}
