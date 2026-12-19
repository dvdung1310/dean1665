<?php

namespace App\Services\Reports;

use PhpOffice\PhpWord\Element\{AbstractContainer, Section};
use PhpOffice\PhpWord\{IOFactory, PhpWord, Settings};
use PhpOffice\PhpWord\SimpleType\{Jc, JcTable};

/** Ghi các ReportTable ra tệp Word khổ A4, mỗi bảng bắt đầu ở một trang mới. */
class DocxReport
{
    private const MARGIN = 850; // twip ≈ 1,5 cm

    /** @param  ReportTable[]  $tables */
    public function save(array $tables, string $competition, string $path): void
    {
        $escaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            $word = new PhpWord();
            $word->getDocInfo()->setTitle($tables[0]->title)->setSubject($competition)->setCreator('Ban Tổ chức');
            $word->setDefaultFontName('Times New Roman');
            $word->setDefaultFontSize(12);
            foreach ($tables as $table) $this->section($word, $table, $competition);
            IOFactory::createWriter($word, 'Word2007')->save($path);
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
        }
    }

    private function section(PhpWord $word, ReportTable $table, string $competition): void
    {
        [$pageWidth, $pageHeight] = $table->landscape ? [16838, 11906] : [11906, 16838];
        $section = $word->addSection([
            'orientation' => $table->landscape ? 'landscape' : 'portrait', 'pageSizeW' => $pageWidth, 'pageSizeH' => $pageHeight,
            'marginLeft' => self::MARGIN, 'marginRight' => self::MARGIN, 'marginTop' => self::MARGIN, 'marginBottom' => self::MARGIN,
        ]);
        $section->addFooter()->addPreserveText('Trang {PAGE}/{NUMPAGES}', ['size' => 9], ['alignment' => Jc::END]);
        $center = ['alignment' => Jc::CENTER, 'spaceAfter' => 40];
        $section->addText(mb_strtoupper($competition), ['bold' => true, 'size' => 12], $center);
        $section->addText($table->title, ['bold' => true, 'size' => 15], $center);
        if ($table->subtitle !== '') $section->addText($table->subtitle, ['italic' => true, 'size' => 11], $center);
        $section->addTextBreak(1, ['size' => 6]);
        foreach ($table->info as $label => $value) $this->labelled($section, $label, $value);

        $width = $pageWidth - 2 * self::MARGIN;
        $total = array_sum(array_column($table->columns, 1));
        $widths = array_map(fn ($column) => (int) round($column[1] / $total * $width), $table->columns);
        $size = count($table->columns) > 8 ? 9 : 11;
        $cellText = fn (string $align) => ['alignment' => $align, 'spaceAfter' => 0];
        $grid = $section->addTable(['borderSize' => 4, 'borderColor' => '667085', 'cellMargin' => 70, 'width' => $width, 'unit' => 'dxa', 'layout' => 'fixed', 'alignment' => JcTable::CENTER]);
        $grid->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($table->columns as $index => $column) {
            $grid->addCell($widths[$index], ['bgColor' => 'D9E2F3', 'valign' => 'center'])->addText($column[0], ['bold' => true, 'size' => $size], $cellText(Jc::CENTER));
        }
        foreach ($table->rows as $index => $values) {
            $grid->addRow(null, ['cantSplit' => true]);
            foreach (array_values($values) as $col => $value) {
                $type = $table->columns[$col][2] ?? 'text';
                $align = ['text' => Jc::START, 'money' => Jc::END][$type] ?? Jc::CENTER;
                $this->lines($grid->addCell($widths[$col]), $this->format($value, $type), ['size' => $size, 'bold' => in_array($index, $table->boldRows, true)], $cellText($align));
            }
        }
        if (!$table->rows) {
            $grid->addRow();
            $grid->addCell($width, ['gridSpan' => count($table->columns)])->addText('Chưa có dữ liệu.', ['italic' => true, 'size' => $size], $cellText(Jc::CENTER));
        }

        $section->addTextBreak(1, ['size' => 6]);
        foreach ($table->notes as $label => $value) $this->labelled($section, $label, $value);
        if ($table->signatures) {
            $sign = $section->addTable(['width' => $width, 'unit' => 'dxa', 'layout' => 'fixed']);
            $sign->addRow(1800, ['cantSplit' => true]);
            // Một chữ ký thì đặt bên phải trang.
            $slots = count($table->signatures) === 1 ? [null, ...$table->signatures] : $table->signatures;
            foreach ($slots as $signature) {
                $cell = $sign->addCell(intdiv($width, count($slots)));
                $cell->addText((string) $signature, ['bold' => true], $center);
                if ($signature) $cell->addText('(Ký, ghi rõ họ tên)', ['italic' => true, 'size' => 10], $center);
            }
        }
    }

    private function labelled(Section $section, string $label, string $value): void
    {
        $run = $section->addTextRun(['spaceAfter' => 60]);
        $run->addText($label.': ', ['bold' => true]);
        $this->append($run, $value, []);
    }

    private function lines(AbstractContainer $cell, string $text, array $font, array $paragraph): void
    {
        $this->append($cell->addTextRun($paragraph), $text, $font);
    }

    private function append(AbstractContainer $run, string $text, array $font): void
    {
        foreach (explode("\n", $text) as $i => $line) {
            if ($i) $run->addTextBreak();
            $run->addText($line, $font);
        }
    }

    private function format(mixed $value, string $type): string
    {
        return match (true) {
            blank($value) => '',
            !is_int($value) && !is_float($value) => (string) $value,
            $type === 'score' => number_format($value, 2, ',', '.'),
            $type === 'money' => number_format($value, 0, ',', '.'),
            $type === 'percent' => number_format($value * 100, 1, ',', '.').'%',
            default => (string) $value,
        };
    }
}
