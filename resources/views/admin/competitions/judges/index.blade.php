@extends('layouts.admin')
@section('title','Phân công chấm thi')
@section('content')
@php $judgeById = $judges->keyBy('id'); @endphp
<section @class(['judge-account-picker', 'has-list' => $accounts->isNotEmpty()])>
 <div><h2>Thêm cán bộ vào cuộc thi</h2><p>Cuộc thi hiện có <b>{{ $judges->count() }}</b> cán bộ. Còn <b>{{ $accounts->count() }}</b> tài khoản cán bộ chưa được thêm.</p></div>
 @if($accounts->isNotEmpty())
 <form class="judge-add" method="post" action="{{ route('admin.competitions.judges.store',$competition) }}" data-judge-add>@csrf
  <div class="judge-add__bar">
   <label class="assignment-search"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input type="search" placeholder="Tìm tên hoặc email cán bộ..." data-add-search></label>
   <label class="assignment-select-all"><input type="checkbox" data-add-all> Chọn tất cả đang hiển thị</label>
   <button type="submit" data-add-submit disabled><i class="fa-solid fa-user-plus" aria-hidden="true"></i> <span data-add-label>Thêm vào cuộc thi</span></button>
  </div>
  <div class="judge-add__list">
   @foreach($accounts as $account)<label data-add-row data-search="{{ $account->name.' '.$account->email }}"><input type="checkbox" name="user_ids[]" value="{{ $account->id }}" @checked(in_array((string)$account->id, array_map('strval', (array) old('user_ids', [])), true))><span class="judge-avatar">{{ Str::upper(Str::substr($account->name,0,1)) }}</span><span class="judge-add__who"><b>{{ $account->name }}</b><small>{{ $account->email }}</small></span></label>@endforeach
   <p class="judge-add__empty" data-add-empty hidden>Không tìm thấy cán bộ phù hợp.</p>
  </div>
 </form>
 @else
 <span class="judge-account-complete"><i class="fa-solid fa-circle-check"></i> Tất cả tài khoản cán bộ đã có trong cuộc thi</span>
 @endif
</section>
<nav class="judge-stage-tabs" aria-label="Loại phân công">
 @foreach($stages as $key => $config)
  <a href="{{ route('admin.competitions.judges.index', [$competition, 'vong' => $key]) }}" @class(['active' => $stage === $key])><i class="fa-solid {{ $key === 'chung-ket' ? 'fa-trophy' : 'fa-clipboard-check' }}"></i><span><b>{{ $config['label'] }}</b><small>{{ $stageCounts[$key] }} dự án Hợp lệ ở {{ $key === 'chung-ket' ? 'Vòng chung kết' : 'Vòng bán kết' }}</small></span></a>
 @endforeach
</nav>
<style>
.judge-account-picker.has-list{display:block}
.judge-account-picker .judge-add{display:block;margin-top:14px}
.judge-add__bar{display:flex;flex-wrap:wrap;align-items:center;gap:10px 14px}
.judge-add__bar .assignment-search{flex:1 1 260px;box-sizing:border-box}
.judge-add__bar button:disabled{opacity:.5;cursor:not-allowed}
.judge-add__list{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px;max-height:290px;margin-top:12px;overflow:auto}
.judge-add__list label{display:flex;align-items:center;gap:10px;min-width:0;padding:9px 12px;border:1px solid #d8e1ec!important;border-radius:8px!important;background:#fff;cursor:pointer}
.judge-add__list label[hidden]{display:none}
.judge-add__list label:hover{border-color:#9fb3d1!important}
.judge-add__list label:has(input:checked){border-color:#0b3d91!important;background:#f4f7fc}
.judge-add__list input{flex:none;width:16px;height:16px;accent-color:#0b3d91}
.judge-add__list .judge-avatar{width:34px;height:34px;font-size:13px}
.judge-add__who{display:grid;min-width:0}
.judge-add__who b{color:#101828;font-size:13px;overflow-wrap:anywhere}
.judge-add__who small{overflow:hidden;color:#667085;font-size:12px;text-overflow:ellipsis;white-space:nowrap}
.judge-add__empty{grid-column:1/-1;padding:14px;text-align:center}
.bulk-assignment-buttons{display:flex;gap:8px}
.bulk-assignment-bar>.bulk-assignment-buttons>button{display:inline-flex;align-items:center;gap:6px;height:39px;padding:0 17px;border:0;border-radius:6px;background:#0b3d91;color:#fff;font-weight:900;cursor:pointer}
.assignment-project-list>label{flex-wrap:wrap}
.bulk-assignment-buttons .bulk-unassign{background:#fff!important;color:#b42318!important;border:1px solid #fecdca!important}
.bulk-assignment-buttons .bulk-unassign:not(:disabled):hover{background:#fef3f2!important}
.bulk-assignment-buttons button:disabled{opacity:.5;cursor:not-allowed}
.assignment-project-list>label>span.assigned-judges{display:flex;flex:0 0 100%;flex-direction:row;flex-wrap:wrap;gap:6px;margin:2px 0 0 26px;padding-top:8px;border-top:1px dashed #e4e7ec}
.assigned-judge{display:inline-flex;align-items:center;gap:4px;padding:2px 4px 2px 10px;border:1px solid #c9d6ea!important;border-radius:999px!important;background:#f4f7fc;color:#0b3d91;font-size:12px;font-weight:700}
.assigned-judge.scored{padding-right:9px;border-color:#abefc6!important;background:#ecfdf3;color:#027a48}
.assigned-judge.scored i{font-size:10px}
.admin-body .assigned-judge button{display:grid!important;place-items:center;width:20px!important;height:20px!important;min-height:20px!important;padding:0!important;border:0!important;border-radius:50%!important;background:transparent!important;color:#667085!important;font-size:11px!important;cursor:pointer}
.admin-body .assigned-judge button:hover{background:#fee4e2!important;color:#b42318!important}
.judge-stage-tabs{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 14px}
.judge-stage-tabs a{display:flex;align-items:center;gap:12px;min-width:300px;padding:12px 16px;border:1px solid #d0d9e6;border-radius:9px;background:#fff;color:#344054}
.judge-stage-tabs a i{display:grid;place-items:center;width:36px;height:36px;border-radius:8px;background:#f2f4f7;color:#475467;font-size:15px}
.judge-stage-tabs a b{display:block;font-size:14px;color:#101828}
.judge-stage-tabs a small{display:block;margin-top:2px;color:#667085;font-size:12px}
.judge-stage-tabs a.active{border-color:#0b3d91;background:#f4f7fc;box-shadow:inset 0 -3px 0 #0b3d91}
.judge-stage-tabs a.active i{background:#0b3d91;color:#fff}
</style>
<form class="bulk-assignment" method="post" action="{{ route('admin.competitions.judges.bulk-assign',$competition) }}" data-bulk-assignment>@csrf<input type="hidden" name="vong" value="{{ $stage }}">
 <div class="bulk-assignment-bar"><div><b>{{ $stages[$stage]['label'] }}</b><span><strong data-selected-projects>0</strong> dự án <i></i> <strong data-selected-judges>0</strong> cán bộ</span></div><div class="bulk-assignment-buttons"><button type="submit" class="bulk-unassign" disabled data-bulk-unassign formaction="{{ route('admin.competitions.judges.unassign',$competition) }}" name="_method" value="delete" title="Gỡ các cán bộ đã chọn khỏi các dự án đã chọn"><i class="fa-solid fa-user-minus"></i> Gỡ phân công</button><button type="submit" disabled data-bulk-submit><i class="fa-solid fa-user-check"></i> Phân công</button></div></div>
 <div class="judge-assignment-layout">
  <section class="assignment-project-panel"><header><div><h2>Danh sách dự án</h2><span>Đã chọn <b data-project-count>0</b> dự án · Chỉ dự án <strong>Hợp lệ</strong> ở {{ $round->name ?? "vòng này" }}</span></div><label class="assignment-select-all"><input type="checkbox" data-select-all-projects> Chọn tất cả đang hiển thị</label></header>
   <div class="project-assignment-filters"><label class="assignment-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" placeholder="Tìm mã hoặc tên dự án..." data-project-search></label><select data-project-round hidden><option value="">Tất cả vòng</option>@foreach($eligibleRounds as $round)<option value="{{ $round->id }}">{{ $round->name }}</option>@endforeach</select><select data-project-category><option value="">Tất cả lĩnh vực</option>@foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select><select data-project-audience><option value="">Tất cả đối tượng</option>@foreach($audiences as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
   <div class="assignment-project-list" data-project-list>@forelse($projects as $project)<label data-project-row data-search="{{ Str::lower($project->code.' '.$project->title) }}" data-rounds=",{{ implode(',',$projectRoundIds[$project->id]??[]) }}," data-category="{{ $project->category_id }}" data-audience="{{ $project->audience_id }}"><input type="checkbox" name="project_ids[]" value="{{ $project->id }}" data-project-checkbox><span><b>{{ $project->title }}</b><small>{{ $project->code }} · {{ $categories[$project->category_id]??'Chưa có lĩnh vực' }} · {{ $audiences[$project->audience_id]??'Chưa có đối tượng' }}</small></span><mark>{{ $eligibleRounds->firstWhere('id',$project->current_round_id)?->name }}</mark><em>{{ (int)($projectAssignmentCounts[$project->id]??0) }} cán bộ</em>@if(!empty($projectJudges[$project->id]))<span class="assigned-judges">@foreach($projectJudges[$project->id] as $judgeId)@php $assignedJudge = $judgeById[$judgeId] ?? null; $isScored = isset($scoredPairs[$project->id.'-'.$judgeId]); @endphp @if($assignedJudge)<span @class(['assigned-judge', 'scored' => $isScored])>{{ $assignedJudge->name }}@if($isScored)<i class="fa-solid fa-lock" title="Đã nộp điểm, không gỡ được"></i>@else<button type="button" data-unassign data-project="{{ $project->id }}" data-judge="{{ $judgeId }}" data-label="{{ $assignedJudge->name }} khỏi dự án {{ $project->code }}" title="Gỡ {{ $assignedJudge->name }}" aria-label="Gỡ {{ $assignedJudge->name }} khỏi {{ $project->title }}"><i class="fa-solid fa-xmark"></i></button>@endif</span>@endif @endforeach</span>@endif</label>@empty<div class="assignment-list-empty">Chưa có dự án Hợp lệ nào ở {{ $round->name ?? ($stage === 'chung-ket' ? 'Vòng chung kết' : 'Vòng bán kết') }} để phân công.</div>@endforelse</div>
  </section>
  <aside class="assignment-judge-panel"><header><div><h2>Cán bộ chấm thi</h2><span>Đã chọn <b data-judge-count>0</b> cán bộ</span></div><label class="assignment-select-all"><input type="checkbox" data-select-all-judges> Chọn tất cả đang hiển thị</label></header>
   <label class="assignment-search judge-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" placeholder="Tìm tên cán bộ..." data-judge-search></label>
   <div class="assignment-judge-list" data-judge-list>@forelse($judges as $judge)<label data-judge-row data-search="{{ Str::lower($judge->name.' '.$judge->email) }}"><input type="checkbox" name="judge_ids[]" value="{{ $judge->id }}" data-judge-checkbox><span class="judge-avatar">{{ Str::upper(Str::substr($judge->name,0,1)) }}</span><span><b>{{ $judge->name }}</b><small>{{ $judge->email }}</small><em>{{ count($assignments[$judge->id]??[]) }} dự án {{ $stage === 'chung-ket' ? 'chung kết' : 'bán kết' }}</em></span><button type="submit" form="remove-judge-{{ $judge->id }}" title="Gỡ khỏi cuộc thi"><i class="fa-regular fa-trash-can"></i></button></label>@empty<div class="assignment-list-empty">Chưa có cán bộ chấm thi.</div>@endforelse</div>
  </aside>
 </div>
</form>
<form id="unassign-one" method="post" action="{{ route('admin.competitions.judges.unassign',$competition) }}" hidden>@csrf @method('delete')<input type="hidden" name="vong" value="{{ $stage }}"><input type="hidden" name="project_ids[]" data-unassign-project><input type="hidden" name="judge_ids[]" data-unassign-judge></form>
@foreach($judges as $judge)<form id="remove-judge-{{ $judge->id }}" method="post" action="{{ route('admin.competitions.judges.destroy',[$competition,$judge->id]) }}" onsubmit="return confirm('Gỡ cán bộ này khỏi cuộc thi?')">@csrf @method('delete')</form>@endforeach
<script>
(()=>{
 const form=document.querySelector('[data-judge-add]');if(!form)return;
 const rows=[...form.querySelectorAll('[data-add-row]')],all=form.querySelector('[data-add-all]'),search=form.querySelector('[data-add-search]'),submit=form.querySelector('[data-add-submit]'),label=form.querySelector('[data-add-label]'),empty=form.querySelector('[data-add-empty]');
 const box=row=>row.querySelector('input'),norm=value=>String(value||'').toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/g,'d').trim();
 const update=()=>{
  const visible=rows.filter(row=>!row.hidden),checked=rows.filter(row=>box(row).checked).length,shown=visible.filter(row=>box(row).checked).length;
  submit.disabled=checked===0;label.textContent=checked?`Thêm ${checked} cán bộ vào cuộc thi`:'Thêm vào cuộc thi';
  all.checked=visible.length>0&&shown===visible.length;all.indeterminate=shown>0&&shown<visible.length;all.disabled=visible.length===0;empty.hidden=visible.length>0;
 };
 all.addEventListener('change',()=>{rows.filter(row=>!row.hidden).forEach(row=>box(row).checked=all.checked);update()});
 rows.forEach(row=>box(row).addEventListener('change',update));
 search.addEventListener('input',()=>{const text=norm(search.value);rows.forEach(row=>row.hidden=!norm(row.dataset.search).includes(text));update()});
 search.addEventListener('keydown',event=>{if(event.key==='Enter')event.preventDefault()});
 update();
})();
(()=>{const form=document.querySelector('[data-bulk-assignment]');if(!form)return;const projectChecks=[...form.querySelectorAll('[data-project-checkbox]')],judgeChecks=[...form.querySelectorAll('[data-judge-checkbox]')],projectRows=[...form.querySelectorAll('[data-project-row]')],judgeRows=[...form.querySelectorAll('[data-judge-row]')],submit=form.querySelector('[data-bulk-submit]'),unassign=form.querySelector('[data-bulk-unassign]');
 unassign.addEventListener('click',event=>{const projects=projectChecks.filter(item=>item.checked).length,judges=judgeChecks.filter(item=>item.checked).length;if(!confirm(`Gỡ ${judges} cán bộ khỏi ${projects} dự án đã chọn?
Lượt đã nộp điểm sẽ được giữ lại.`))event.preventDefault()});
 const one=document.querySelector('#unassign-one');
 form.querySelectorAll('[data-unassign]').forEach(button=>button.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();if(!confirm('Gỡ '+button.dataset.label+'?'))return;one.querySelector('[data-unassign-project]').value=button.dataset.project;one.querySelector('[data-unassign-judge]').value=button.dataset.judge;one.submit()}));
 const norm=value=>String(value||'').toLocaleLowerCase('vi').normalize('NFD').replace(/[\u0300-\u036f]/g,'');
 const update=()=>{const projects=projectChecks.filter(item=>item.checked).length,judges=judgeChecks.filter(item=>item.checked).length;form.querySelector('[data-project-count]').textContent=projects;form.querySelector('[data-selected-projects]').textContent=projects;form.querySelector('[data-judge-count]').textContent=judges;form.querySelector('[data-selected-judges]').textContent=judges;submit.disabled=projects===0||judges===0;unassign.disabled=submit.disabled};
 const filterProjects=()=>{const search=norm(form.querySelector('[data-project-search]').value),round=form.querySelector('[data-project-round]').value,category=form.querySelector('[data-project-category]').value,audience=form.querySelector('[data-project-audience]').value;projectRows.forEach(row=>row.hidden=!(norm(row.dataset.search).includes(search)&&(!round||row.dataset.rounds.includes(`,${round},`))&&(!category||row.dataset.category===category)&&(!audience||row.dataset.audience===audience)))};
 const filterJudges=()=>{const search=norm(form.querySelector('[data-judge-search]').value);judgeRows.forEach(row=>row.hidden=!norm(row.dataset.search).includes(search))};
 projectChecks.concat(judgeChecks).forEach(input=>input.addEventListener('change',update));form.querySelector('[data-project-search]').addEventListener('input',filterProjects);form.querySelector('[data-project-round]').addEventListener('change',filterProjects);form.querySelector('[data-project-category]').addEventListener('change',filterProjects);form.querySelector('[data-project-audience]').addEventListener('change',filterProjects);form.querySelector('[data-judge-search]').addEventListener('input',filterJudges);
 const selectVisible=(rows,selector,checked)=>{rows.filter(row=>!row.hidden).forEach(row=>row.querySelector(selector).checked=checked);update()};form.querySelector('[data-select-all-projects]').addEventListener('change',event=>selectVisible(projectRows,'[data-project-checkbox]',event.target.checked));form.querySelector('[data-select-all-judges]').addEventListener('change',event=>selectVisible(judgeRows,'[data-judge-checkbox]',event.target.checked));update();
})();
</script>
@endsection
