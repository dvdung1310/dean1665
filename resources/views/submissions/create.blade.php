@extends('layouts.app')
@section('title','Nộp dự án - '.$competition->name)
@section('content')
<section class="submission-page"><div class="submission-container">
<header><span>NỘP BÀI DỰ THI</span><h1>{{ $competition->name }}</h1><p class="submission-deadline"><i class="fa-regular fa-clock"></i> Hạn nộp: {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p></header>
<div class="submission-stepper">
 <button type="button" class="active" data-step-tab="1"><b>1</b><span>Người đại diện</span></button>
 <button type="button" data-step-tab="2"><b>2</b><span>Đội thi &amp; dự án</span></button>
</div>
<form method="post" action="{{ route('submissions.store',$competition) }}" data-submission-form data-upload-url="{{ route('submissions.upload') }}">@csrf
@if($errors->any())<div class="submission-error">{{ $errors->first() }}</div>@endif

<div class="submission-step active" data-step="1">
 <fieldset><legend><b>01</b> Thông tin cán bộ nộp bài</legend><p class="step-help">Thông tin này được dùng để tạo tài khoản theo dõi dự án sau khi nộp.</p><div class="submission-grid">
  <label>Họ và tên *<input name="officer_name" value="{{ old('officer_name',$officerDefaults['name']??'') }}" required></label><label>Chức vụ *<input name="officer_position" value="{{ old('officer_position',$officerDefaults['position']??'') }}" required></label>
  <label>Đơn vị công tác *<input name="officer_unit" value="{{ old('officer_unit',$officerDefaults['unit']??'') }}" required></label><label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="officer_phone" value="{{ old('officer_phone',$officerDefaults['phone']??'') }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label>
  <label>Email liên hệ *<input type="email" name="officer_email" value="{{ old('officer_email',$officerDefaults['email']??'') }}" required></label>
 </div></fieldset><div class="step-actions right"><button type="button" data-next>Tiếp theo <i class="fa-solid fa-arrow-right"></i></button></div>
</div>

<div class="submission-step" data-step="2">
 <fieldset><legend><b>02</b> Thông tin đội thi</legend><h3>Trưởng nhóm dự thi</h3><div class="submission-grid">
  <label>Họ và tên *<input name="leader_name" value="{{ old('leader_name') }}" required></label><label>Trường học *<input name="leader_school" value="{{ old('leader_school') }}" required></label>
  <label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="leader_phone" value="{{ old('leader_phone') }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label><label>Email liên hệ *<input type="email" name="leader_email" value="{{ old('leader_email') }}" required></label><label>Lớp *<input name="leader_class" value="{{ old('leader_class') }}" required></label>
 </div><h3>Thành viên trong nhóm</h3><div class="submission-members" data-members></div><button class="add-member" type="button" data-add-member>+ Thêm thành viên</button><div class="chunk-upload" data-uploader data-kind="team_image" data-max-files="1" data-accept="image/*"><b>Hình ảnh đội thi *</b><div><input type="file" accept="image/*"><button type="button" data-upload-button>Tải lên</button></div><input type="hidden" name="team_image_token" required><div class="upload-queue" data-upload-queue></div></div></fieldset>
 <fieldset><legend><b>03</b> Thông tin dự án</legend><div class="submission-grid">
  <label class="wide">Tên dự án *<input name="project_title" value="{{ old('project_title') }}" required></label>
  <label>Lĩnh vực dự thi *<select name="category_id" required><option value="">Chọn lĩnh vực</option>@foreach($competition->categories as $item)<option value="{{ $item->id }}" @selected(old('category_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>
  <label>Đối tượng dự thi *<select name="audience_id" required><option value="">Chọn đối tượng</option>@foreach($competition->audiences as $item)<option value="{{ $item->id }}" @selected(old('audience_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>
  <div class="wide chunk-upload" data-uploader data-kind="project_image" data-max-files="10" data-accept="image/*"><b>Hình ảnh dự án</b><div><input type="file" accept="image/*" multiple><button type="button" data-upload-button>Tải lên</button></div><small>Chọn tối đa 10 ảnh.</small><div class="upload-queue" data-upload-queue></div><div data-upload-tokens></div></div>
  <label class="wide">Ý tưởng dự án *<textarea name="idea" rows="5" required>{{ old('idea') }}</textarea></label><label class="wide">Mô tả dự án *<textarea name="description" rows="8" required>{{ old('description') }}</textarea></label>
  <div class="wide chunk-upload" data-uploader data-kind="document" data-max-files="15"><b>File tài liệu</b><div><input type="file" multiple><button type="button" data-upload-button>Tải lên</button></div><small>Ảnh, tài liệu hoặc video; mỗi file tối đa 500MB.</small><div class="upload-queue" data-upload-queue></div><div data-upload-tokens></div></div>
 </div></fieldset><div class="submission-confirm"><p>Sau khi nộp, tài khoản được tạo với <b>email liên hệ</b> và mật khẩu ban đầu là <b>số điện thoại liên hệ</b>.</p><div class="step-actions"><button type="button" class="back" data-back><i class="fa-solid fa-arrow-left"></i> Quay lại</button><button type="submit" data-submit-project>Nộp bài</button></div></div>
</div>
</form></div></section>
<template id="member-template"><div class="member-row"><span class="member-index" data-member-index></span><input name="member_name[]" placeholder="Họ và tên"><input name="member_phone[]" placeholder="SĐT"><input type="email" name="member_email[]" placeholder="Email"><input name="member_class[]" placeholder="Năm thứ/Lớp"><button type="button" data-remove-member aria-label="Xóa thành viên">×</button></div></template>
<script>
(()=>{const form=document.querySelector('[data-submission-form]'),steps=[...document.querySelectorAll('[data-step]')],tabs=[...document.querySelectorAll('[data-step-tab]')];let current=1;
const field=n=>form.querySelector(`[name="${n}"]`),show=n=>{current=n;steps.forEach(s=>s.classList.toggle('active',+s.dataset.step===n));tabs.forEach(t=>{const x=+t.dataset.stepTab;t.classList.toggle('active',x===n);t.classList.toggle('done',x<n)});if(n===3)review();window.scrollTo({top:document.querySelector('.submission-stepper').offsetTop-20,behavior:'smooth'})};
const valid=()=>{for(const el of steps[current-1].querySelectorAll('input,select,textarea'))if(!el.checkValidity()){el.reportValidity();return false}return true};
const esc=v=>String(v||'—').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c])),text=n=>field(n)?.value||'—',selected=n=>field(n)?.selectedOptions[0]?.text||'—';
const review=()=>{const memberNames=[...form.querySelectorAll('[name="member_name[]"]')].map(i=>i.value).filter(Boolean),docs=[...document.querySelector('[data-documents]').files],images=[...document.querySelector('[data-project-images]').files],team=field('team_image')?.files[0];document.querySelector('[data-review]').innerHTML=`<article><b>Người đại diện</b><p>${esc(text('officer_name'))}</p><small>${esc(text('officer_position'))} · ${esc(text('officer_unit'))}<br>${esc(text('officer_email'))} · ${esc(text('officer_phone'))}</small></article><article><b>Trưởng nhóm & đội thi</b><p>${esc(text('leader_name'))}</p><small>${esc(text('leader_school'))} · Lớp ${esc(text('leader_class'))}<br>Thành viên khác: ${memberNames.length?memberNames.map(esc).join(', '):'Không có'}<br>Ảnh đội: ${esc(team?.name||'—')}</small></article><article><b>Dự án</b><p>${esc(text('project_title'))}</p><small>${esc(selected('category_id'))} · ${esc(selected('audience_id'))}</small></article><article class="review-wide"><b>Ý tưởng dự án</b><p>${esc(text('idea'))}</p></article><article class="review-wide"><b>Mô tả dự án</b><p>${esc(text('description'))}</p></article><article><b>Hình ảnh dự án</b><p>${images.length} ảnh</p><small>${images.length?images.map(f=>esc(f.name)).join('<br>'):'Không có'}</small></article><article><b>File tài liệu</b><p>${docs.length} file</p><small>${docs.length?docs.map(f=>esc(f.name)).join('<br>'):'Không có'}</small></article>`};
const members=document.querySelector('[data-members]'),reindex=()=>members.querySelectorAll('.member-row').forEach((row,i)=>row.querySelector('[data-member-index]').textContent=i+1),addMember=()=>{const fragment=document.getElementById('member-template').content.cloneNode(true);fragment.querySelector('[data-remove-member]').onclick=function(){this.closest('.member-row').remove();reindex()};members.append(fragment);reindex()};
document.querySelectorAll('[data-next]').forEach(b=>b.onclick=()=>valid()&&show(current+1));document.querySelectorAll('[data-back]').forEach(b=>b.onclick=()=>show(current-1));tabs.forEach(tab=>tab.onclick=()=>{const target=+tab.dataset.stepTab;if(target===1)return show(1);if(target===2){if(current===2)return;if(valid())show(2)}});document.querySelector('[data-add-member]').onclick=addMember;
})();
</script>
<script src="{{ asset('js/submission-upload.js') }}"></script>
@endsection
