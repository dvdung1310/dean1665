{{-- Kết quả xét 03 điều kiện đề xuất Talent Pool của một thành viên do BGK chung kết chấm --}}
<span class="talent-conditions">
    <span class="{{ $item->meets_score ? 'ok' : 'no' }}">{{ $item->meets_score ? '✓' : '✗' }} Từ 80% điểm</span>
    <span class="{{ $item->meets_votes ? 'ok' : 'no' }}">{{ $item->meets_votes ? '✓' : '✗' }} ≥ 2/3 đồng ý</span>
    @if($item->meets_score && $item->meets_votes)
        <span class="{{ $item->within_limit ? 'ok' : 'no' }}">{{ $item->within_limit ? '✓ Hạng '.$item->panel_rank.' trong BGK' : '✗ Ngoài 02 cá nhân/BGK (hạng '.$item->panel_rank.')' }}</span>
    @endif
    @if($item->eligible)<span class="final">Đủ điều kiện đề xuất</span>@endif
</span>
