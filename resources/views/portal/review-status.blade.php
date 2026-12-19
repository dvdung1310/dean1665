{{-- Kết quả thẩm định gửi cho đơn vị. Biến: $competition, $p, $review (App\Models\ProjectReview|null), $canEdit --}}
@if($review && ($review->decision || $review->categoryChanged()))
@php($tone = ['valid' => ['#ecfdf3', '#abefc6', '#027a48'], 'supplement' => ['#fffaeb', '#fedf89', '#b54708'], 'invalid' => ['#fef3f2', '#fecdca', '#b42318']][$review->decision] ?? ['#f2f6fc', '#c7d7fe', '#3538cd'])
<div class="portal-review" role="status" style="margin:0 0 16px;padding:14px 16px;border:1px solid {{ $tone[1] }};border-left:4px solid {{ $tone[2] }};border-radius:8px;background:{{ $tone[0] }};color:#344054;font-size:13px;line-height:1.6">
    @if($review->decision)
        <b style="color:{{ $tone[2] }};font-size:14px"><i class="fa-solid fa-clipboard-check"></i> Kết quả thẩm định: {{ $review->decisionLabel() }}</b>
        @if($review->reason)<p style="margin:6px 0 0;white-space:pre-line"><b>{{ $review->decision === 'supplement' ? 'Nội dung cần bổ sung' : 'Lý do' }}:</b> {{ $review->reason }}</p>@endif
        @if($review->decision === 'supplement')
            <p style="margin:6px 0 0">Hạn bổ sung: <b>{{ $review->supplement_deadline?->format('H:i d/m/Y') ?? '—' }}</b>
                @if($review->supplementOpen())
                    @if($review->supplemented_at) · Đã bổ sung lúc {{ $review->supplemented_at->format('H:i d/m/Y') }}, chờ Ban Tổ chức thẩm định lại.@endif
                    @if($canEdit ?? false) · <a href="{{ route('portal.edit', [$competition, $p->id]) }}" style="color:#0b3d91;font-weight:700">Bổ sung hồ sơ</a>@endif
                @else · Đã hết hạn bổ sung.@endif
            </p>
        @endif
    @endif
    @if($review->categoryChanged())
        <p style="margin:6px 0 0"><i class="fa-solid fa-right-left"></i> Dự án đã được Ban Tổ chức chuyển lĩnh vực (lĩnh vực ban đầu: {{ $review->original_category_name ?: 'chưa chọn' }}).@php($move = $review->events->firstWhere('action', 'category'))@if($move?->reason) Lý do: {{ $move->reason }}@endif</p>
    @endif
</div>
@endif
