@extends('layouts.admin')
@section('title','Chi tiết chấm điểm · '.$item->id)
@section('content')
@php
    $canEditScore = auth()->user()->hasCompetitionPermission($competition, 'submissions.scores.edit');
@endphp
<a class="scoring-back" href="{{ route('admin.competitions.scoring.index',$competition) }}"><i class="fa-solid fa-arrow-left"></i> Danh sách chấm điểm</a>
<div class="scoring-detail-head"><div><span>DỰ ÁN #{{ $item->id }} · VÒNG BÁN KẾT</span><h1>{{ $item->title }}</h1><p>{{ $category?->name??'—' }} · {{ $audience?->name??'—' }}</p></div><b>{{ $judges->count() }} giám khảo</b></div>
@php
    $round = $rounds->first();
    $parentIds = collect($round?->criteria ?? [])->pluck('parent_id')->filter()->unique();
@endphp
@forelse($judges as $judge)
@php
    $score = $round ? ($scores[$judge->id][$round->id] ?? null) : null;
@endphp
<section class="judge-score-detail admin-score-editor"><header><div><span>{{ Str::upper(Str::substr($judge->name,0,1)) }}</span><div><h2>{{ $judge->name }}</h2><p>{{ $judge->email }}</p></div></div><div><em>{{ $score?'Đã chấm':'Chưa chấm' }}</em><strong>{{ $score?number_format((float)$score->total_score,2,',','.'):'—' }} điểm</strong></div></header>
@if($round)@if($canEditScore)<form method="post" action="{{ route('admin.competitions.scoring.update-score',[$competition,$item->id,$judge->id]) }}">@csrf @method('put')@else<div>@endif<div class="admin-score-form-head"><h3>Điểm Vòng bán kết</h3>@if($canEditScore)<span>Chỉnh sửa điểm của {{ $judge->name }}</span>@endif</div><div class="admin-score-criteria">@forelse($round->criteria as $criterion)<div class="admin-score-criterion {{ $parentIds->contains($criterion['id'])?'parent':'' }}"><span><b>{{ $criterion['name'] }}</b><small>Tối đa {{ number_format((float)$criterion['max_score'],2,',','.') }} điểm</small></span>@if($parentIds->contains($criterion['id']))<em>Tự động cộng từ tiêu chí con</em>@else
@php
    $maxScore = (float) $criterion['max_score'];
    $selectedScore = old('criteria_scores.'.$criterion['id'], $score?->criteria_scores[$criterion['id']] ?? '');
    $options = [];
    for ($points = 0; $points <= $maxScore; $points += 0.5) {
        $options[] = (float) $points;
    }
    $options[] = $maxScore;
    if (is_numeric($selectedScore) && $selectedScore >= 0 && $selectedScore <= $maxScore) {
        $options[] = (float) $selectedScore;
    }
    $options = array_unique($options);
    sort($options, SORT_NUMERIC);
@endphp
<span class="admin-score-picker">
@if($canEditScore)
    <button type="button" data-score-step="-1" aria-label="Giảm điểm: {{ $criterion['name'] }}">−</button>
@endif
<select name="criteria_scores[{{ $criterion['id'] }}]" aria-label="Điểm: {{ $criterion['name'] }}" @disabled(!$canEditScore) required>
    <option value="">Chọn điểm</option>
    @foreach($options as $points)
        <option value="{{ $points }}" @selected(is_numeric($selectedScore) && (float) $selectedScore === $points)>{{ rtrim(rtrim(number_format($points, 2, ',', ''), '0'), ',') }}</option>
    @endforeach
</select>
@if($canEditScore)
    <button type="button" data-score-step="1" aria-label="Tăng điểm: {{ $criterion['name'] }}">+</button>
@endif
</span>
@endif</div>@empty<p>Chưa có tiêu chí Vòng bán kết cho nhóm đối tượng này.</p>@endforelse</div><label class="admin-score-comment">Nhận xét<textarea name="comments" rows="3" @readonly(!$canEditScore)>{{ old('comments',$score?->comments) }}</textarea></label><div class="admin-score-actions"><span>Tổng điểm: <b data-admin-score-total>{{ number_format((float)($score?->total_score??0),2,',','.') }}</b></span>@if($canEditScore)<button type="submit" @disabled(empty($round->criteria))><i class="fa-regular fa-floppy-disk"></i> Lưu điểm</button>@endif</div>@if($canEditScore)</form>@else</div>@endif @else<div class="criteria-score-list"><p>Không tìm thấy cấu hình Vòng bán kết.</p></div>@endif</section>
@empty<section class="scoring-empty-card"><i class="fa-solid fa-user-check"></i><b>Dự án chưa được phân công giám khảo</b></section>@endforelse
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.admin-score-editor form').forEach(form => {
        const fields = [...form.querySelectorAll('.admin-score-criteria select')];
        const total = form.querySelector('[data-admin-score-total]');
        const updateTotal = () => {
            const sum = fields.reduce((sum, field) => sum + Number(field.value), 0);
            total.textContent = sum.toLocaleString('vi-VN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        };
        fields.forEach(field => field.addEventListener('change', updateTotal));
        form.querySelectorAll('[data-score-step]').forEach(button => {
            button.addEventListener('click', () => {
                const field = button.closest('.admin-score-picker').querySelector('select');
                const direction = Number(button.dataset.scoreStep);
                field.selectedIndex = Math.max(1, Math.min(field.options.length - 1, field.selectedIndex + direction));
                updateTotal();
            });
        });
        updateTotal();
    });
});
</script>
@endsection
