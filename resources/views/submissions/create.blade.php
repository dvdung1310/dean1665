@extends('layouts.app')
@section('title','Nộp dự án - '.$competition->name)
@section('content')
<link rel="stylesheet" href="{{ asset('css/submission-progress.css') }}?v=2">
<style>
.officer-summary dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 18px;margin:0}
.officer-summary dl div{display:flex;flex-direction:column;gap:2px;min-width:0}
.officer-summary dt{color:#667085;font-size:11px;font-weight:600}
.officer-summary dd{margin:0;color:#101828;font-size:13px;font-weight:600;overflow-wrap:anywhere}
.officer-summary .wide{grid-column:1/-1}
.officer-summary dl .officer-summary__unit{gap:10px}
.officer-summary__head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px}
.officer-summary__head a{display:inline-flex;align-items:center;gap:6px;color:#0b3d91;font-size:12px;font-weight:700}
.officer-summary__warn{margin:12px 0 0;padding:10px 12px;border:1px solid #fedf89!important;border-radius:8px!important;background:#fffaeb;color:#93370d;font-size:12px}
.officer-summary__warn a{color:#0b3d91;font-weight:700}
@media(max-width:750px){.officer-summary dl{grid-template-columns:1fr}}
/* Ô tải tệp gọn: nhãn và nút chọn tệp cùng một hàng, phần xem trước chỉ chiếm chỗ khi có tệp. */
.submission-page .chunk-upload[data-uploader]{flex-flow:row wrap;align-items:center;gap:6px 12px;margin-top:10px;padding:8px 12px}
.submission-page .chunk-upload[data-uploader]>b{flex:0 0 auto;min-width:130px;margin:0}
.submission-page .chunk-upload[data-uploader]>div:first-of-type{flex:1 1 240px;width:auto;flex-wrap:wrap}
.submission-page .chunk-upload[data-uploader]>:not(b):not(div:first-of-type){flex:1 0 100%;order:2;margin:0}
.submission-page .chunk-upload[data-uploader]>.field-error{order:1}
.submission-page .chunk-upload[data-uploader] .project-image-previews:not(:has(figure:not([hidden]))),.submission-page .chunk-upload[data-uploader]>.upload-queue:empty,.submission-page .chunk-upload[data-uploader]>[data-upload-tokens]{display:none}
.submission-page .chunk-upload[data-uploader] input[type=file]{padding:4px;font-size:13px}
.submission-page .chunk-upload[data-uploader] input[type=file]::file-selector-button{margin-right:10px;padding:5px 12px;border:1px solid #0b3d91;border-radius:5px;background:#eef3fb;color:#0b3d91;font:inherit;font-weight:700;cursor:pointer}
/* Số trang thuyết minh: nhãn và ô nhập nhỏ trong cùng một khung. */
.submission-page .page-count-box{box-sizing:border-box;display:flex;flex-flow:row wrap;align-items:center;gap:6px 12px;margin-top:10px;padding:8px 12px;border:1px solid #cfd9e6!important;border-radius:7px!important;background:#f8fafc}
.submission-page .page-count-box input{flex:0 0 96px;width:96px;height:36px;min-height:0;margin:0;padding:0 8px;text-align:center}
.submission-page .page-count-box .field-error{flex:1 0 100%;margin:0}
</style>
<dialog class="submission-progress" data-submission-progress aria-labelledby="submission-progress-title">
    <span class="submission-progress__spinner" aria-hidden="true"></span>
    <p id="submission-progress-title" role="status">Đang lưu hồ sơ, vui lòng chờ…</p>
</dialog>
<section class="submission-page"><div class="submission-container">
<header><span>NỘP BÀI DỰ THI</span><h1>{{ $competition->name }}</h1><p class="submission-deadline"><i class="fa-regular fa-clock"></i> Hạn nộp: {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p></header>
<form method="post" action="{{ route('submissions.store',$competition) }}" data-submission-form data-upload-url="{{ route('submissions.upload') }}" novalidate>@csrf<input type="hidden" name="status" value="submitted">
@if($errors->any())<div class="submission-error">{{ $errors->first() }}</div>@endif

@php($needsUnit=$audiences->contains(fn($audience)=>$audience->requiresInstitution()))
@php($missing=array_filter(['đối tượng dự thi'=>$audiences->isEmpty(),'đơn vị dự thi (Tỉnh/Thành phố / trường)'=>$needsUnit&&!$institution,'công văn cử dự thi'=>!$hasLetter]))
<fieldset class="officer-summary">
 <legend>Cán bộ nộp bài</legend>
 <div class="officer-summary__head"><p class="step-help" style="margin:0">Thông tin lấy từ tài khoản của bạn.</p><a href="{{ route('portal.profile') }}"><i class="fa-regular fa-pen-to-square"></i> Sửa thông tin cán bộ</a></div>
 <dl>
  <div><dt>Họ và tên</dt><dd>{{ $account->name }}</dd></div>
  <div><dt>Chức vụ</dt><dd>{{ $account->position ?: '—' }}</dd></div>
  <div><dt>SĐT liên hệ</dt><dd>{{ $account->phone }}</dd></div>
  <div><dt>Email liên hệ</dt><dd>{{ $account->email }}</dd></div>
  <div><dt>Đối tượng dự thi</dt><dd>{{ $audiences->pluck('name')->implode(', ') ?: '—' }}</dd></div>
  @php($institutionProvince = $institution && in_array($institution->institutionGroup(), ['university', 'vocational'], true) && $institution->parent_id ? $competition->institutions->find($institution->parent_id) : null)
  <div class="officer-summary__unit">
   @if($institutionProvince)<div><dt>Tỉnh/Thành phố</dt><dd>{{ $institutionProvince->name }}</dd></div>@endif
   <div><dt>{{ $institution?->isProvince() ? 'Tỉnh/Thành phố' : 'Đơn vị / Trường' }}</dt><dd>{{ $institution?->name ?: '—' }}</dd></div>
  </div>
  <div class="wide"><dt>Công văn cử dự thi</dt><dd>@if($hasLetter)<i class="fa-regular fa-file-pdf" style="color:#d92d20"></i> {{ $account->registration_letter_name }} · <a href="{{ route('portal.profile.letter') }}" target="_blank" rel="noopener">Xem</a>@else — @endif</dd></div>
 </dl>
 @if($missing)<p class="officer-summary__warn" role="alert"><i class="fa-solid fa-triangle-exclamation"></i> Còn thiếu {{ implode(', ', array_keys($missing)) }}. Vui lòng cập nhật <a href="{{ route('portal.profile') }}">Thông tin cán bộ</a> trước khi nộp chính thức (vẫn có thể lưu nháp).</p>@endif
</fieldset>

<div>
 <fieldset><legend><b>01</b> Thông tin đội thi</legend><h3>Trưởng nhóm dự thi</h3><div class="submission-grid">
  <label><input name="leader_name" placeholder="Họ và tên *" aria-label="Họ và tên trưởng nhóm" value="{{ old('leader_name') }}" required></label><label><input name="leader_school" placeholder="Trường học * (VD: Trường THPT ABC)" aria-label="Trường học của trưởng nhóm" value="{{ old('leader_school') }}" required></label>
  <label><input name="leader_class" placeholder="Sinh viên năm thứ/lớp * (VD: Sinh viên năm thứ 2 / Lớp 11A1)" aria-label="Sinh viên năm thứ/lớp của trưởng nhóm" value="{{ old('leader_class') }}" required></label>
  <label><input type="date" name="leader_birth_date" aria-label="Ngày sinh của trưởng nhóm" title="Ngày sinh *" value="{{ old('leader_birth_date') }}" max="{{ now()->subDay()->format('Y-m-d') }}" required></label>
  <label class="wide"><textarea name="leader_task" rows="2" maxlength="1000" placeholder="Phần việc trực tiếp thực hiện * (mô tả phần việc trưởng nhóm trực tiếp thực hiện trong dự án)" aria-label="Phần việc trưởng nhóm trực tiếp thực hiện" required>{{ old('leader_task') }}</textarea></label>
 </div><h3>Thành viên trong nhóm</h3>@include('competitions.member-fields', ['members' => [], 'required' => true, 'compact' => true])@include('competitions.minor-confirmation', ['checked' => (bool) old(\App\Support\MinorConfirmation::FIELD)])<div class="chunk-upload" data-uploader data-kind="team_image" data-max-files="1" data-accept=".jpg,.jpeg,.png,.webp,.gif"><b>Hình ảnh đội thi *</b><div><input type="file" accept=".jpg,.jpeg,.png,.webp,.gif"></div><div class="project-image-previews edit-project-gallery"><figure data-team-image-preview hidden><img alt="Xem trước hình ảnh đội thi"><figcaption></figcaption></figure></div><input type="hidden" name="team_image_token" required><div class="upload-queue" data-upload-queue></div></div></fieldset>
 <fieldset>
     <legend>Thông tin người hướng dẫn</legend>
     @include('competitions.mentor-fields', ['compact' => true])
 </fieldset>
 <fieldset><legend><b>02</b> Thông tin dự án</legend><div class="submission-grid">
  <label class="wide">Tên dự án *<input name="project_title" placeholder="Nhập tên dự án" value="{{ old('project_title') }}" required></label>
  @if($audiences->count() > 1)<label>Đối tượng dự thi của dự án *<select name="audience_id" required><option value="">Chọn đối tượng</option>@foreach($audiences as $item)<option value="{{ $item->id }}" @selected(old('audience_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>@endif
  <label>Lĩnh vực dự thi *<select name="category_id" required><option value="">Chọn lĩnh vực</option>@foreach($competition->categories as $item)<option value="{{ $item->id }}" @selected(old('category_id')==$item->id)>{{ $item->name }}</option>@endforeach</select></label>
  <label class="wide">Ý tưởng dự án *<textarea data-autogrow name="idea" placeholder="Trình bày ngắn gọn ý tưởng của dự án (1-2 dòng)" rows="2" required>{{ old('idea') }}</textarea></label><label class="wide">Mô tả dự án *<textarea data-autogrow name="description" placeholder="Mục tiêu, giải pháp, kết quả đạt được… (3-5 dòng)" rows="3" required>{{ old('description') }}</textarea></label>
  <div class="chunk-upload" data-uploader data-kind="explanation" data-max-files="1"><b>Thuyết minh *</b><div><input type="file" accept=".pdf" aria-label="Thuyết minh PDF"></div><small>PDF, tối đa 20 MB. Số trang nội dung không tính bìa và minh chứng do đơn vị xác nhận.</small><input type="hidden" name="explanation_token"><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div></div>
  <label class="page-count-box"><span>Số trang nội dung thuyết minh *</span><input type="number" name="explanation_content_pages" placeholder="VD: 15" min="1" max="1000" required value="{{ old('explanation_content_pages') }}"></label>
  <div class="wide chunk-upload" data-uploader data-kind="video" data-max-files="1"><b>Video thuyết minh *</b><div><input type="file" accept=".mp4,video/mp4" aria-label="Video thuyết minh MP4"></div><small>MP4, tối đa 3 phút và 500 MB, độ phân giải tối thiểu 720p.</small><input type="hidden" name="video_token"><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div></div>
  <div class="wide chunk-upload" data-uploader data-kind="evidence" data-max-files="{{ \App\Support\SubmissionFiles::evidenceMax($competition) }}" data-max-total="{{ \App\Support\SubmissionFiles::evidenceBytes($competition) }}"><b>Minh chứng bổ sung</b><div><input type="file" accept=".pdf,.jpg,.jpeg,.png,.mp4" multiple></div><small>PDF/JPG/PNG/video MP4; tối đa {{ \App\Support\SubmissionFiles::evidenceMax($competition) }} tệp, tổng {{ $competition->evidence_total_mb ?? 50 }} MB.</small><div class="document-previews edit-project-gallery" data-document-previews hidden></div><div class="upload-queue" data-upload-queue></div><div data-upload-tokens></div></div>
 </div></fieldset><fieldset class="additional-info-section"><legend>Thông tin bổ sung</legend><p class="step-help">Khai báo nếu có.</p><div class="submission-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>[]])</div></fieldset><div class="submission-confirm"><p>Hồ sơ được lưu vào tài khoản <b>{{ $account->email }}</b>. Bạn có thể xem và sửa tại mục Dự án của tôi.</p><div class="step-actions"><button type="submit" name="status" value="draft" data-save-draft>Nháp</button><button type="submit" name="status" value="submitted" data-submit-project>Nộp chính thức</button></div></div>
</div>
</form></div></section>
@php($autoSchool = in_array($institution?->institutionGroup(), ['university', 'vocational'], true) ? $institution->name : '')
<script>
// GDĐH/GDNN: điền sẵn trường của cán bộ vào ô Trường học của trưởng nhóm và thành viên (vẫn sửa được).
(() => {
 const school = @json($autoSchool);
 if (!school) return;
 const fill = () => document.querySelectorAll('[name="leader_school"],[data-member-school]').forEach(input => {
  if (!input.dataset.autoSchool && input.value.trim() === '') { input.value = school; input.dataset.autoSchool = '1'; }
 });
 const list = document.querySelector('[data-pm-list]');
 if (list) new MutationObserver(fill).observe(list, { childList: true });
 fill();
})();
</script>
<script src="{{ asset('js/submission-upload.js').'?v='.filemtime(public_path('js/submission-upload.js')) }}"></script>
<script src="{{ asset('js/textarea-autogrow.js').'?v='.filemtime(public_path('js/textarea-autogrow.js')) }}"></script>
@endsection
