@extends('layouts.app')
@section('title','Nộp dự án - '.$competition->name)
@section('content')
<link rel="stylesheet" href="{{ asset('css/submission-progress.css') }}?v=2">
<dialog class="submission-progress" data-submission-progress aria-labelledby="submission-progress-title">
    <span class="submission-progress__spinner" aria-hidden="true"></span>
    <p id="submission-progress-title" role="status">Đang lưu hồ sơ, vui lòng chờ…</p>
</dialog>
<section class="submission-page"><div class="submission-container">
<header><span>NỘP BÀI DỰ THI</span><h1>{{ $competition->name }}</h1><p class="submission-deadline"><i class="fa-regular fa-clock"></i> Hạn nộp: {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p></header>
<div class="submission-stepper">
 <button type="button" class="active" data-step-tab="1"><b>1</b><span>Người đại diện</span></button>
 <button type="button" data-step-tab="2"><b>2</b><span>Đội thi &amp; dự án</span></button>
</div>
<form method="post" action="{{ route('submissions.store',$competition) }}" data-submission-form data-upload-url="{{ route('submissions.upload') }}" data-officer-check-url="{{ route('submissions.check-officer') }}" novalidate>@csrf<input type="hidden" name="status" value="submitted">
@if($errors->any())<div class="submission-error">{{ $errors->first() }}</div>@endif

<div class="submission-step active" data-step="1">
 <fieldset><legend><b>01</b> Thông tin cán bộ nộp bài</legend><p class="step-help">Thông tin này được dùng để tạo tài khoản theo dõi dự án sau khi nộp.</p><div class="submission-grid">
  <label>Họ và tên *<input name="officer_name" value="{{ old('officer_name',$officerDefaults['name']??'') }}" required></label><label>Chức vụ *<input name="officer_position" value="{{ old('officer_position',$officerDefaults['position']??'') }}" required></label>
  <label>Đơn vị công tác *<input name="officer_unit" value="{{ old('officer_unit',$officerDefaults['unit']??'') }}" required></label><label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="officer_phone" value="{{ old('officer_phone',$officerDefaults['phone']??'') }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label>
  <label>Email liên hệ *<input type="email" name="officer_email" value="{{ old('officer_email',$officerDefaults['email']??'') }}" required></label>
 </div><div class="submission-error" data-officer-error hidden></div></fieldset><div class="step-actions right"><button type="button" data-next>Tiếp theo <i class="fa-solid fa-arrow-right"></i></button></div>
</div>

<div class="submission-step" data-step="2">
 <fieldset><legend><b>02</b> Thông tin đội thi</legend><h3>Trưởng nhóm dự thi</h3><div class="submission-grid">
  <label>Họ và tên *<input name="leader_name" value="{{ old('leader_name') }}" required></label><label>Trường học *<input name="leader_school" value="{{ old('leader_school') }}" required></label>
  <label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="leader_phone" value="{{ old('leader_phone') }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label><label>Email liên hệ *<input type="email" name="leader_email" value="{{ old('leader_email') }}" required></label><label>Lớp *<input name="leader_class" value="{{ old('leader_class') }}" required></label>
 </div><h3>Thành viên trong nhóm</h3><div class="submission-members" data-members></div><button class="add-member" type="button" data-add-member>+ Thêm thành viên</button><div class="chunk-upload" data-uploader data-kind="team_image" data-max-files="1" data-accept=".jpg,.jpeg,.png,.webp,.gif"><b>Hình ảnh đội thi *</b><div><input type="file" accept=".jpg,.jpeg,.png,.webp,.gif"></div><div class="project-image-previews edit-project-gallery"><figure data-team-image-preview hidden><img alt="Xem trước hình ảnh đội thi"><figcaption></figcaption></figure></div><input type="hidden" name="team_image_token" required><div class="upload-queue" data-upload-queue></div></div></fieldset>
 <fieldset>
     <legend>Thông tin người hướng dẫn</legend>
     @include('competitions.mentor-fields')
 </fieldset>
 <fieldset><legend><b>03</b> Thông tin dự án</legend><div class="submission-grid">
  <label class="wide">Tên dự án *<input name="project_title" value="{{ old('project_title') }}" required></label>
  <label>Lĩnh vực dự thi *<select name="category_id" required><option value="">Chọn lĩnh vực</option>@foreach($competition->categories as $item)<option value="{{ $item->id }}" @selected(old('category_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>
  <label>Đối tượng dự thi *<select name="audience_id" required><option value="">Chọn đối tượng</option>@foreach($competition->audiences as $item)<option value="{{ $item->id }}" data-institution-group="{{ $item->institutionGroup() }}" @selected(old('audience_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>
  <label class="wide" data-province-field hidden>Tỉnh thành *
   <select name="province_id" disabled><option value="">Chọn tỉnh thành</option>@foreach($competition->provinces as $province)<option value="{{ $province->id }}" @selected(old('province_id')==$province->id)>{{ $province->name }}</option>@endforeach</select>
  </label>
  <div class="wide" style="grid-column:1/-1;position:relative" data-institution-field hidden>
   <label for="institution-search"><span data-institution-label>Đơn vị dự thi *</span>
    <span style="position:relative;display:block">
     <input id="institution-search" type="text" autocomplete="off" placeholder="Tìm và chọn cơ sở GD &amp; ĐT" aria-controls="institution-options" aria-expanded="false" style="box-sizing:border-box;width:100%;padding-inline-end:36px;border:1px solid #8297b1!important;border-radius:6px!important;background:#fff" disabled>
     <i class="fa-solid fa-chevron-down" aria-hidden="true" style="position:absolute;inset-inline-end:13px;top:50%;transform:translateY(-50%);pointer-events:none;color:#344054"></i>
    </span>
   </label>
   <input type="hidden" name="institution_id" value="{{ old('institution_id') }}" disabled>
   <div id="institution-options" aria-label="Danh sách cơ sở GD &amp; ĐT" style="position:absolute;inset-inline:0;z-index:10;max-height:14rem;overflow:auto;background:#fff;border:1px solid #cfd9e6;border-radius:6px" hidden>
    @foreach($competition->institutionsByName() as $institution)
     @if($institution->isProvince() || $institution->parent_id)<button type="button" data-institution-id="{{ $institution->id }}" data-institution-group="{{ $institution->institutionGroup() }}" data-institution-parent="{{ $institution->parent_id }}" style="width:100%;padding:8px 10px;text-align:left">{{ $institution->name }}</button>@endif
    @endforeach
    <p data-institution-empty role="status" style="padding:8px 10px" hidden></p>
   </div>
  </div>
  <label class="wide">Ý tưởng dự án *<textarea name="idea" rows="5" required>{{ old('idea') }}</textarea></label><label class="wide">Mô tả dự án *<textarea name="description" rows="8" required>{{ old('description') }}</textarea></label>
  <div class="chunk-upload" data-uploader data-kind="explanation" data-max-files="1"><b>Thuyết minh *</b><div><input type="file" accept=".pdf" aria-label="Thuyết minh PDF"></div><small>PDF, tối đa 20 MB. Số trang nội dung không tính bìa và minh chứng do đơn vị xác nhận.</small><input type="hidden" name="explanation_token"><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div></div>
  <div class="chunk-upload" data-uploader data-kind="registration_letter" data-max-files="1">
   <b>Công văn cử dự thi *</b>
   <div><input type="file" accept=".pdf" aria-label="Công văn cử dự thi"></div>
   <small>Một bản PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB.</small>
   <input type="hidden" name="registration_letter_token">
   <div class="document-previews edit-project-gallery" data-document-previews hidden></div>
   <div class="upload-queue" data-upload-queue></div>
  </div>
  <label>Số trang nội dung thuyết minh *<input type="number" name="explanation_content_pages" min="1" max="1000" required value="{{ old('explanation_content_pages') }}"></label>
  <label class="wide"><span><input type="checkbox" name="explanation_pages_confirmed" value="1" required @checked(old('explanation_pages_confirmed'))> Đơn vị xác nhận số trang nội dung đã khai báo (không tính bìa và minh chứng).</span></label>
  <div class="wide chunk-upload" data-uploader data-kind="video" data-max-files="1"><b>Video thuyết minh *</b><div><input type="file" accept=".mp4,video/mp4" aria-label="Video thuyết minh MP4"></div><small>MP4, tối đa 3 phút và 500 MB, độ phân giải tối thiểu 720p.</small><input type="hidden" name="video_token"><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div></div>
  <div class="wide chunk-upload" data-uploader data-kind="evidence" data-max-files="{{ \App\Support\SubmissionFiles::evidenceMax($competition) }}" data-max-total="{{ \App\Support\SubmissionFiles::evidenceBytes($competition) }}"><b>Minh chứng bổ sung</b><div><input type="file" accept=".pdf,.jpg,.jpeg,.png" multiple></div><small>PDF/JPG/PNG; tối đa {{ \App\Support\SubmissionFiles::evidenceMax($competition) }} tệp, tổng {{ $competition->evidence_total_mb ?? 50 }} MB.</small><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div><div data-upload-tokens></div></div>
 </div></fieldset><fieldset class="additional-info-section"><legend>Thông tin bổ sung</legend><p class="step-help">Khai báo nếu có.</p><div class="submission-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>[]])</div></fieldset><div class="submission-confirm"><p>Sau khi lưu, tài khoản được tạo với <b>email liên hệ</b> và mật khẩu ban đầu là <b>số điện thoại liên hệ</b>.</p><div class="step-actions"><button type="button" class="back" data-back><i class="fa-solid fa-arrow-left"></i> Quay lại</button><button type="submit" name="status" value="draft" data-save-draft>Nháp</button><button type="submit" name="status" value="submitted" data-submit-project>Nộp chính thức</button></div></div>
</div>
</form></div></section>
<template id="member-template"><div class="member-row"><span class="member-index" data-member-index></span><input name="member_name[]" placeholder="Họ và tên"><input type="tel" inputmode="numeric" name="member_phone[]" placeholder="SĐT" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0"><input type="email" name="member_email[]" placeholder="Email"><input name="member_class[]" placeholder="Năm thứ/Lớp"><button type="button" data-remove-member aria-label="Xóa thành viên">×</button></div></template>
<script>
(()=>{const form=document.querySelector('[data-submission-form]'),steps=[...document.querySelectorAll('[data-step]')],tabs=[...document.querySelectorAll('[data-step-tab]')];let current=1;
const field=n=>form.querySelector(`[name="${n}"]`),show=n=>{current=n;steps.forEach(s=>s.classList.toggle('active',+s.dataset.step===n));tabs.forEach(t=>{const x=+t.dataset.stepTab;t.classList.toggle('active',x===n);t.classList.toggle('done',x<n)});if(n===3)review();window.scrollTo({top:document.querySelector('.submission-stepper').offsetTop-20,behavior:'smooth'})};
const valid=()=>{for(const el of steps[current-1].querySelectorAll('input,select,textarea'))if(!el.checkValidity()){el.reportValidity();return false}return true};
const checkOfficer=async()=>{const error=form.querySelector('[data-officer-error]'),button=form.querySelector('[data-next]');error.hidden=true;button.disabled=true;try{const response=await fetch(form.dataset.officerCheckUrl,{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':form.querySelector('[name="_token"]').value},body:JSON.stringify({email:field('officer_email').value,phone:field('officer_phone').value})}),data=await response.json();if(!response.ok||!data.valid){error.textContent=data.message||Object.values(data.errors||{})[0]?.[0]||'Không thể kiểm tra thông tin cán bộ.';error.hidden=false;field(data.field||'officer_phone')?.focus();return false}return true}catch(e){error.textContent='Không thể kiểm tra thông tin cán bộ. Vui lòng thử lại.';error.hidden=false;return false}finally{button.disabled=false}};
const esc=v=>String(v||'—').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c])),text=n=>field(n)?.value||'—',selected=n=>field(n)?.selectedOptions[0]?.text||'—';
const review=()=>{};
const members=document.querySelector('[data-members]'),reindex=()=>members.querySelectorAll('.member-row').forEach((row,i)=>row.querySelector('[data-member-index]').textContent=i+1),addMember=()=>{const fragment=document.getElementById('member-template').content.cloneNode(true);fragment.querySelector('[data-remove-member]').onclick=function(){this.closest('.member-row').remove();reindex()};members.append(fragment);reindex()};
document.querySelectorAll('[data-next]').forEach(b=>b.onclick=async()=>{if(valid()&&await checkOfficer())show(current+1)});document.querySelectorAll('[data-back]').forEach(b=>b.onclick=()=>show(current-1));tabs.forEach(tab=>tab.onclick=async()=>{const target=+tab.dataset.stepTab;if(target===1)return show(1);if(target===2){if(current===2)return;if(valid()&&await checkOfficer())show(2)}});document.querySelector('[data-add-member]').onclick=addMember;
window.showSubmissionStep=show;
@if($errors->has('institution_id'))
show(2);
@endif
})();
</script>
<script>
(() => {
 const audience = document.querySelector('[name="audience_id"]');
 const provinceField=document.querySelector('[data-province-field]');
 const province=provinceField.querySelector('select');
 const field = document.querySelector('[data-institution-field]');
 const search = field.querySelector('#institution-search');
 const selected = field.querySelector('[name="institution_id"]');
 const list = field.querySelector('#institution-options');
 const empty = field.querySelector('[data-institution-empty]');
 const label = field.querySelector('[data-institution-label]');
 const options = [...list.querySelectorAll('[data-institution-id]')];
 const group = () => audience.selectedOptions[0]?.dataset.institutionGroup || '';
 const normalize = value => value.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();

 const setOpen = open => {
  list.hidden = !open;
  search.setAttribute('aria-expanded', String(open));
 };
 const filter = query => {
  const term = normalize(query);
  options.forEach(option => { option.hidden = option.dataset.institutionGroup !== group() || (group()!=='school' && option.dataset.institutionParent!==province.value) || !normalize(option.textContent).includes(term); });
  empty.hidden = options.some(option => !option.hidden);
  empty.textContent = options.some(option => option.dataset.institutionGroup === group())
   ? 'Không tìm thấy đơn vị phù hợp.' : 'Cuộc thi chưa cấu hình đơn vị cho khối này. Vui lòng liên hệ ban tổ chức.';
 };
 const validateSelection = () => search.setCustomValidity(
  search.required && !selected.value ? 'Vui lòng chọn cơ sở GD & ĐT trong danh sách.' : ''
 );
 const sync = () => {
  const required = Boolean(group());
  const higher=required&&group()!=='school';
  provinceField.hidden=!higher;
  province.disabled=!higher;
  province.required=higher;
  label.textContent = group() === 'school' ? 'Sở GD&ĐT *' : 'Tên trường *';
  search.placeholder = group() === 'school' ? 'Tìm và chọn Sở GD&ĐT' : 'Tìm và chọn trường trong tỉnh thành';
  field.hidden = !required;
  search.disabled = !required || (higher&&!province.value);
  selected.disabled = !required;
  search.required = required;
  if (!options.some(option => option.dataset.institutionId === selected.value && option.dataset.institutionGroup === group() && (!higher || option.dataset.institutionParent===province.value))) {
   search.value = selected.value = '';
  }
  setOpen(false);
  validateSelection();
 };
 const saved = options.find(option => option.dataset.institutionId === selected.value);
 if(saved?.dataset.institutionParent&&!province.value)province.value=saved.dataset.institutionParent;
 selected.value = saved?.dataset.institutionId || '';
 search.value = saved?.textContent.trim() || '';

 audience.addEventListener('change', sync);
 province.addEventListener('change',()=>{selected.value='';search.value='';sync();});
 search.addEventListener('focus', () => { filter(selected.value ? '' : search.value); setOpen(true); });
 search.addEventListener('click', () => { if (list.hidden) { filter(selected.value ? '' : search.value); setOpen(true); } });
 search.addEventListener('input', () => {
  selected.value = '';
  validateSelection();
  filter(search.value);
  setOpen(true);
 });
 search.addEventListener('keydown', event => {
  if (event.key === 'Enter' || event.key === 'ArrowDown') {
   event.preventDefault();
   if (list.hidden) { filter(selected.value ? '' : search.value); setOpen(true); }
   options.find(option => !option.hidden)?.focus();
  }
 });
 list.addEventListener('click', event => {
  const option = event.target.closest('[data-institution-id]');
  if (!option) return;
  selected.value = option.dataset.institutionId;
  search.value = option.textContent.trim();
  validateSelection();
  search.focus();
  setOpen(false);
  search.dispatchEvent(new Event('change', { bubbles: true }));
 });
 field.addEventListener('keydown', event => {
  if (event.key === 'Escape' && !list.hidden) { search.focus(); setOpen(false); }
 });
 field.addEventListener('focusout', event => { if (!field.contains(event.relatedTarget)) setOpen(false); });
 sync();
})();
</script>
<script src="{{ asset('js/submission-upload.js').'?v='.filemtime(public_path('js/submission-upload.js')) }}"></script>
@endsection
