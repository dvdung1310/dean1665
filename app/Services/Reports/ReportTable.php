<?php

namespace App\Services\Reports;

/** Nội dung một bảng/phiếu của báo cáo, độc lập với định dạng xuất (Excel hoặc Word). */
class ReportTable
{
    /**
     * @param  array<int, array{0: string, 1: int|float, 2?: string}>  $columns  [nhãn, độ rộng, kiểu: text|center|score|money|percent]
     * @param  array<int, array>  $rows  giá trị theo thứ tự cột
     * @param  array<string, string>  $info  dòng thông tin "nhãn: giá trị" phía trên bảng
     * @param  array<string, string>  $notes  đoạn "nhãn: nội dung" phía dưới bảng
     * @param  string[]  $signatures  chức danh ký, từ trái sang phải
     * @param  int[]  $boldRows  chỉ số các dòng in đậm (tổng cộng)
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $columns,
        public array $rows,
        public string $subtitle = '',
        public array $info = [],
        public array $notes = [],
        public array $signatures = [],
        public array $boldRows = [],
        public bool $landscape = true,
    ) {}
}
