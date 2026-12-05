@extends('layouts.admin')
@section('title','Phân công chấm thi')
@section('content')
<section class="judge-account-picker">
 <div><h2>Thêm cán bộ vào cuộc thi</h2><p>Cuộc thi hiện có <b>{{ $judges->count() }}</b> cán bộ. Còn <b>{{ $accounts->count() }}</b> tài khoản cán bộ chưa được thêm.</p></div>
 @if($accounts->isNotEmpty())
 <form method="post" action="{{ route('admin.competitions.judges.store',$competition) }}">@csrf
  <select name="user_id" required><option value="">— Chọn tài khoản cán bộ —</option>@foreach($accounts as $account)<option value="{{ $account->id }}">{{ $account->name }} · {{ $account->email }}</option>@endforeach</select>
  <button type="submit"><i class="fa-solid fa-user-plus"></i> Thêm vào cuộc thi</button>
 </form>
 @else
 <span class="judge-account-complete"><i class="fa-solid fa-circle-check"></i> Tất cả tài khoản cán bộ đã có trong cuộc thi</span>
 @endif
</section>
<form class="bulk-assignment" method="post" action="{{ route('admin.competitions.judges.bulk-assign',$competition) }}" data-bulk-assignment>@csrf
 <div class="bulk-assignment-bar"><div><b>Phân công đã chọn</b><span><strong data-selected-projects>0</strong> dự án <i></i> <strong data-selected-judges>0</strong> cán bộ</span></div><button type="submit" disabled data-bulk-submit><i class="fa-solid fa-user-check"></i> Phân công</button></div>
 <div class="judge-assignment-layout">
  <section class="assignment-project-panel"><header><div><h2>Danh sách dự án</h2><span>Đã chọn <b data-project-count>0</b> dự án · Trạng thái <strong>Hiển thị</strong></span></div><label class="assignment-select-all"><input type="checkbox" data-select-all-projects> Chọn tất cả đang hiển thị</label></header>
   <div class="project-assignment-filters"><label class="assignment-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" placeholder="Tìm mã hoặc tên dự án..." data-project-search></label><select data-project-round><option value="">Tất cả vòng</option>@foreach($eligibleRounds as $round)<option value="{{ $round->id }}">{{ $round->name }}</option>@endforeach</select><select data-project-category><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select><select data-project-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
   <div class="assignment-project-list" data-project-list>@forelse($projects as $project)<label data-project-row data-search="{{ Str::lower($project->code.' '.$project->title) }}" data-rounds=",{{ implode(',',$projectRoundIds[$project->id]??[]) }}," data-category="{{ $project->category_id }}" data-audience="{{ $project->audience_id }}"><input type="checkbox" name="project_ids[]" value="{{ $project->id }}" data-project-checkbox><span><b>{{ $project->title }}</b><small>{{ $project->code }} · {{ $categories[$project->category_id]??'Chưa có lĩnh vực' }} · {{ $audiences[$project->audience_id]??'Chưa có đối tượng' }}</small></span><mark>{{ $eligibleRounds->firstWhere('id',$project->current_round_id)?->name }}</mark><em>{{ (int)($projectAssignmentCounts[$project->id]??0) }} cán bộ</em></label>@empty<div class="assignment-list-empty">Chưa có dự án nào được vào Vòng bán kết để phân công.</div>@endforelse</div>
  </section>
  <aside class="assignment-judge-panel"><header><div><h2>Cán bộ chấm thi</h2><span>Đã chọn <b data-judge-count>0</b> cán bộ</span></div><label class="assignment-select-all"><input type="checkbox" data-select-all-judges> Chọn tất cả đang hiển thị</label></header>
   <label class="assignment-search judge-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" placeholder="Tìm tên cán bộ..." data-judge-search></label>
   <div class="assignment-judge-list" data-judge-list>@forelse($judges as $judge)<label data-judge-row data-search="{{ Str::lower($judge->name.' '.$judge->email) }}"><input type="checkbox" name="judge_ids[]" value="{{ $judge->id }}" data-judge-checkbox><span class="judge-avatar">{{ Str::upper(Str::substr($judge->name,0,1)) }}</span><span><b>{{ $judge->name }}</b><small>{{ $judge->email }}</small><em>{{ count($assignments[$judge->id]??[]) }} dự án đang chấm</em></span><button type="submit" form="remove-judge-{{ $judge->id }}" title="Gỡ khỏi cuộc thi"><i class="fa-regular fa-trash-can"></i></button></label>@empty<div class="assignment-list-empty">Chưa có cán bộ chấm thi.</div>@endforelse</div>
  </aside>
 </div>
</form>
@foreach($judges as $judge)<form id="remove-judge-{{ $judge->id }}" method="post" action="{{ route('admin.competitions.judges.destroy',[$competition,$judge->id]) }}" onsubmit="return confirm('Gỡ cán bộ này khỏi cuộc thi?')">@csrf @method('delete')</form>@endforeach
<script>
(()=>{const form=document.querySelector('[data-bulk-assignment]');if(!form)return;const projectChecks=[...form.querySelectorAll('[data-project-checkbox]')],judgeChecks=[...form.querySelectorAll('[data-judge-checkbox]')],projectRows=[...form.querySelectorAll('[data-project-row]')],judgeRows=[...form.querySelectorAll('[data-judge-row]')],submit=form.querySelector('[data-bulk-submit]');
 const norm=value=>String(value||'').toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g,'');
 const update=()=>{const projects=projectChecks.filter(item=>item.checked).length,judges=judgeChecks.filter(item=>item.checked).length;form.querySelector('[data-project-count]').textContent=projects;form.querySelector('[data-selected-projects]').textContent=projects;form.querySelector('[data-judge-count]').textContent=judges;form.querySelector('[data-selected-judges]').textContent=judges;submit.disabled=projects===0||judges===0};
 const filterProjects=()=>{const search=norm(form.querySelector('[data-project-search]').value),round=form.querySelector('[data-project-round]').value,category=form.querySelector('[data-project-category]').value,audience=form.querySelector('[data-project-audience]').value;projectRows.forEach(row=>row.hidden=!(norm(row.dataset.search).includes(search)&&(!round||row.dataset.rounds.includes(`,${round},`))&&(!category||row.dataset.category===category)&&(!audience||row.dataset.audience===audience)))};
 const filterJudges=()=>{const search=norm(form.querySelector('[data-judge-search]').value);judgeRows.forEach(row=>row.hidden=!norm(row.dataset.search).includes(search))};
 projectChecks.concat(judgeChecks).forEach(input=>input.addEventListener('change',update));form.querySelector('[data-project-search]').addEventListener('input',filterProjects);form.querySelector('[data-project-round]').addEventListener('change',filterProjects);form.querySelector('[data-project-category]').addEventListener('change',filterProjects);form.querySelector('[data-project-audience]').addEventListener('change',filterProjects);form.querySelector('[data-judge-search]').addEventListener('input',filterJudges);
 const selectVisible=(rows,selector,checked)=>{rows.filter(row=>!row.hidden).forEach(row=>row.querySelector(selector).checked=checked);update()};form.querySelector('[data-select-all-projects]').addEventListener('change',event=>selectVisible(projectRows,'[data-project-checkbox]',event.target.checked));form.querySelector('[data-select-all-judges]').addEventListener('change',event=>selectVisible(judgeRows,'[data-judge-checkbox]',event.target.checked));update();
})();
</script>
@endsection
