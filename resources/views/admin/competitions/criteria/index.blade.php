@extends('layouts.admin')
@section('title','Tiêu chí đánh giá · '.$competition->name)
@section('content')
@php($canOpenConfiguration = auth()->user()->canOpenCompetitionSection($competition, 'configuration'))
<div class="criteria-page-head"><div><span>CHẤM ĐIỂM CUỘC THI</span><h1>Tiêu chí đánh giá</h1><p>{{ $competition->name }} · Thiết lập cây tiêu chí riêng cho từng vòng và nhóm đối tượng.</p></div>@if($canOpenConfiguration)<a href="{{ route('admin.competitions.show',$competition) }}"><i class="fa-solid fa-arrow-left"></i> Cấu hình cuộc thi</a>@endif</div>
@if($rounds->isEmpty() || $audiences->isEmpty())
<section class="criteria-empty"><i class="fa-solid fa-list-check"></i><h2>Chưa thể tạo tiêu chí</h2><p>Hãy tạo ít nhất một vòng thi và một nhóm đối tượng trong phần cấu hình cuộc thi.</p>@if($canOpenConfiguration)<a href="{{ route('admin.competitions.show',$competition) }}">Đi đến cấu hình cuộc thi</a>@endif</section>
@else
<form class="criteria-filter" method="get"><label>Vòng thi<select name="round_id">@foreach($rounds as $round)<option value="{{ $round->id }}" @selected($selectedRound?->id===$round->id)>{{ $round->name }}</option>@endforeach</select></label><label>Nhóm đối tượng<select name="audience_id">@foreach($audiences as $audience)<option value="{{ $audience->id }}" @selected($selectedAudience?->id===$audience->id)>{{ $audience->name }}</option>@endforeach</select></label><button><i class="fa-solid fa-filter"></i> Xem tiêu chí</button></form>
<div class="criteria-summary"><div><small>Nhóm tiêu chí</small><b>{{ $selectedRound?->name }} ({{ $selectedAudience?->name }})</b></div><div><small>Số tiêu chí</small><b>{{ count($criteria) }}</b></div><div><small>Tổng điểm cấp cao nhất</small><b>{{ number_format($rootTotal,2,',','.') }}</b></div></div>
<div class="criteria-layout"><section class="criteria-tree-panel"><header><div><h2>Cây tiêu chí</h2><p>Các tiêu chí con có thể tiếp tục phân cấp không giới hạn.</p></div></header>
@forelse($tree as $criterion) @include('admin.competitions.criteria.node',['criterion'=>$criterion,'depth'=>0]) @empty <div class="criteria-tree-empty"><i class="fa-solid fa-diagram-project"></i><p>Chưa có tiêu chí cho vòng và nhóm đối tượng này.</p></div> @endforelse
</section><aside class="criteria-create-card"><h2>Thêm tiêu chí</h2><p>Chọn tiêu chí cha để tạo cấp con; để trống nếu đây là tiêu chí cấp cao nhất.</p><form method="post" action="{{ route('admin.competitions.criteria.store',$competition) }}">@csrf<input type="hidden" name="round_id" value="{{ $selectedRound?->id }}"><input type="hidden" name="audience_id" value="{{ $selectedAudience?->id }}"><label>Tên tiêu chí *<input name="name" value="{{ old('name') }}" required maxlength="255" placeholder="Ví dụ: Tính sáng tạo"></label><label>Thuộc tiêu chí cha<select name="parent_id"><option value="">— Tiêu chí cấp cao nhất —</option>@foreach($parentOptions as $option)<option value="{{ $option['id'] }}" @selected(old('parent_id')===$option['id'])>{{ $option['label'] }}</option>@endforeach</select></label><div class="criteria-form-row"><label>Điểm tối đa *<input type="number" name="max_score" value="{{ old('max_score') }}" min="0" max="100000" step="0.01" required></label><label>Thứ tự<input type="number" name="sort_order" value="{{ old('sort_order',0) }}" min="0" max="10000"></label></div><label>Mô tả<textarea name="description" rows="4" maxlength="2000" placeholder="Hướng dẫn hoặc nội dung cần đánh giá">{{ old('description') }}</textarea></label><button type="submit"><i class="fa-solid fa-plus"></i> Thêm tiêu chí</button></form></aside></div>
@endif
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const form=document.querySelector('.criteria-create-card>form');if(!form)return;
 const rounds=@json($rounds->map(fn($item)=>['id'=>$item->id,'name'=>$item->name])->values());
 const audiences=@json($audiences->map(fn($item)=>['id'=>$item->id,'name'=>$item->name])->values());
 const selectedRound=@json($selectedRound?->id),selectedAudience=@json($selectedAudience?->id);
 const group=(legend,name,items,selected)=>{const fieldset=document.createElement('fieldset');fieldset.className='criteria-check-group';fieldset.innerHTML=`<legend>${legend} *</legend>`;items.forEach(item=>{const label=document.createElement('label'),input=document.createElement('input');input.type='checkbox';input.name=name;input.value=item.id;input.checked=String(item.id)===String(selected);const span=document.createElement('span');span.textContent=item.name;label.append(input,span);fieldset.append(label)});return fieldset};
 const choices=document.createElement('div');choices.className='criteria-multi-select';choices.append(group('Áp dụng cho vòng thi','round_ids[]',rounds,selectedRound),group('Áp dụng cho nhóm đối tượng','audience_ids[]',audiences,selectedAudience));form.prepend(choices);
 form.addEventListener('submit',event=>{if(!form.querySelector('[name="round_ids[]"]:checked')||!form.querySelector('[name="audience_ids[]"]:checked')){event.preventDefault();alert('Vui lòng chọn ít nhất một vòng thi và một nhóm đối tượng.')}});
});
</script>
@endsection
