{{-- Tab của trang Talent Pool --}}
<nav class="rs-tabs" aria-label="Nội dung Talent Pool">
    <a href="{{ route('admin.competitions.talent.index', $competition) }}" @class(['active' => $tab !== \App\Http\Controllers\Admin\TalentPoolController::MEMBER_SCORES])><i class="fa-solid fa-user-check"></i> Danh sách đề xuất</a>
    <a href="{{ route('admin.competitions.talent.index', [$competition, 'muc' => \App\Http\Controllers\Admin\TalentPoolController::MEMBER_SCORES]) }}" @class(['active' => $tab === \App\Http\Controllers\Admin\TalentPoolController::MEMBER_SCORES])><i class="fa-solid fa-table-list"></i> Điểm thành viên Chung kết</a>
</nav>
