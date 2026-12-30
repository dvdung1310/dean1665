<?php

return [
    /*
     * Phiếu chấm điểm dự án ở Vòng chung kết. Đang tạm ẩn: BGK chung kết chỉ chọn dự án vào Talent Pool
     * và chấm cá nhân từng thành viên. Đặt JUDGE_FINAL_PROJECT_SCORING=true để mở lại.
     */
    'final_project_scoring' => (bool) env('JUDGE_FINAL_PROJECT_SCORING', false),
];
