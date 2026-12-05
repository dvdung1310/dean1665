@extends('layouts.admin')
@section('title','Sửa dự án')
@section('content')
<div class="project-edit-head"><div><span>CHỈNH SỬA TOÀN BỘ HỒ SƠ</span><h1>{{ $item->code }} · {{ $item->title }}</h1></div><a href="{{ route('admin.competitions.projects.show',[$competition,$item->id]) }}"><i class="fa-solid fa-arrow-left"></i> Xem dự án</a></div>
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<style>
    .admin-project-edit-columns { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:16px; align-items:start; }
    .admin-project-edit-columns > .project-full-edit { display:grid; grid-template-columns:minmax(0, 1fr); min-width:0; }
    .admin-project-edit-columns > .admin-project-files { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .admin-project-files > section:first-of-type { grid-column:1/-1; }
    .admin-project-files > .admin-explanation-files { order:1; }
    .admin-project-files > #registration-letter { order:2; }
    .admin-project-files > .admin-other-files { order:3; }
    .admin-project-edit-columns input[type="file"] { min-width:0; width:100%; }
    .admin-project-edit-columns input[type="file"]::file-selector-button { cursor:pointer; }
    .admin-project-edit-columns [data-admin-keep] input { width:1px; height:1px; padding:0; }
    .admin-project-edit-columns .admin-member-row > input { min-width:0; }
    .admin-project-edit-columns .project-full-edit > section > h2 {
        margin-bottom:8px;
        padding-bottom:6px;
        font-weight:800;
    }
    .admin-project-edit-columns .submission-page { padding:0; background:transparent; }
    .admin-project-edit-columns [data-admin-gallery] { margin-top:10px; }
    .admin-project-edit-columns [data-admin-gallery]:empty { display:none; }
    .admin-project-edit-columns [data-admin-keep] input:not(:checked) ~ .admin-delete-icon,
    .admin-project-edit-columns [data-admin-keep] input:checked ~ .admin-restore-icon { display:none; }
    .admin-project-edit-columns figure:has([data-admin-keep] input:not(:checked)) :is(img, .edit-file-visual) { opacity:.4; }
    .admin-project-edit-columns figure:has([data-admin-keep] input:not(:checked)) .edit-image-removal { display:block; }
    .admin-project-edit-columns figure:has([data-admin-keep] input:checked) :is(img, .edit-file-visual) { opacity:1; }
    .admin-project-edit-columns figure:has([data-admin-keep] input:checked) .edit-image-removal { display:none; }
    .admin-project-edit-columns #registration-letter form { display:grid; gap:8px; margin-top:12px; }
    .admin-project-edit-columns #registration-letter p { overflow-wrap:anywhere; }
    .admin-project-edit-footer { margin-top:16px; }
    .admin-project-edit-columns .admin-file-input input[type="checkbox"] { width:auto; height:auto; }
    @media (max-width:1050px) { .admin-project-edit-columns { grid-template-columns:minmax(0, 1fr); } }
    @media (max-width:700px) { .admin-project-edit-columns > .admin-project-files { grid-template-columns:minmax(0,1fr); } .admin-project-files > section { grid-column:1/-1; } }
</style>
<div class="admin-project-edit-columns">
<form id="project-edit-main" class="project-edit-form project-full-edit" method="post" enctype="multipart/form-data" action="{{ route('admin.competitions.projects.update',[$competition,$item->id]) }}">@csrf @method('put')
<section><h2>Thông tin dự án</h2><div class="project-edit-grid"><label class="full">Tên dự án<input name="title" value="{{ old('title',$item->title) }}" required></label><label>Lĩnh vực<select name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$item->category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label><label>Đối tượng<select name="audience_id" required>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected(old('audience_id',$item->audience_id)==$audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
<label data-admin-province>Tỉnh thành *<select name="province_id"><option value="">Chọn tỉnh thành</option>@foreach($competition->provinces as $province)<option value="{{ $province->id }}" @selected(old('province_id',$item->data['province']['id']??null)==$province->id)>{{ $province->name }}</option>@endforeach</select></label>
@php
    $needsInstitution = $audiences->find(old('audience_id', $item->audience_id))?->requiresInstitution() ?? false;
@endphp
<div data-admin-institution @if(!$needsInstitution) hidden @endif>
    <label>Đơn vị dự thi *
        <select name="institution_id" @disabled(!$needsInstitution) @required($needsInstitution)>
            <option value="">Chọn đơn vị</option>
            @foreach($competition->institutionsByName() as $institution)
                @if($institution->isProvince() || $institution->parent_id)<option value="{{ $institution->id }}" data-institution-group="{{ $institution->institutionGroup() }}" data-institution-parent="{{ $institution->parent_id }}" @selected(old('institution_id', $item->data['institution']['id'] ?? null) == $institution->id)>{{ $institution->name }}</option>@endif
            @endforeach
        </select>
    </label>
    @error('institution_id')<p role="alert">{{ $message }}</p>@enderror
</div>
<label>Vòng hiện tại<select name="current_round_id" required>@foreach($rounds as $round)<option value="{{ $round->id }}" @selected(old('current_round_id',$item->current_round_id)==$round->id)>{{ $round->name }}</option>@endforeach</select></label><label>Trạng thái<select name="status"><option value="draft" @selected(old('status',$item->status)==='draft')>Nháp</option><option value="submitted" @selected(old('status',$item->status)==='submitted')>Nộp chính thức</option><option value="reviewed" @selected(old('status',$item->status)==='reviewed')>Thẩm định</option></select></label><label class="full">Ý tưởng<textarea name="idea" rows="5">{{ old('idea',$item->data['idea']??'') }}</textarea></label><label class="full">Mô tả dự án<textarea name="description" rows="8">{{ old('description',$item->data['description']??'') }}</textarea></label></div></section>
@php($officer=$item->data['officer']??[]) @php($leader=$item->data['leader']??[])
<section><h2>Người đại diện nộp bài</h2><div class="project-edit-grid"><label>Họ và tên<input name="officer_name" value="{{ old('officer_name',$officer['name']??'') }}" required></label><label>Chức vụ<input name="officer_position" value="{{ old('officer_position',$officer['position']??'') }}"></label><label>Đơn vị<input name="officer_unit" value="{{ old('officer_unit',$officer['unit']??'') }}"></label><label>Điện thoại<input name="officer_phone" value="{{ old('officer_phone',$officer['phone']??'') }}"></label><label class="full">Email<input type="email" name="officer_email" value="{{ old('officer_email',$officer['email']??'') }}"></label></div></section>
<section><h2>Trưởng nhóm dự thi</h2><div class="project-edit-grid"><label>Họ và tên<input name="leader_name" value="{{ old('leader_name',$leader['name']??'') }}" required></label><label>Trường học<input name="leader_school" value="{{ old('leader_school',$leader['school']??'') }}"></label><label>Lớp/Năm học<input name="leader_class" value="{{ old('leader_class',$leader['class']??'') }}"></label><label>Điện thoại<input name="leader_phone" value="{{ old('leader_phone',$leader['phone']??'') }}"></label><label class="full">Email<input type="email" name="leader_email" value="{{ old('leader_email',$leader['email']??'') }}"></label></div></section>
<section class="full-section"><h2>Thành viên đội thi</h2><div data-admin-members>@foreach($members as $index=>$member)<div class="admin-member-row"><input name="member_name[]" value="{{ $member->name }}" placeholder="Họ và tên"><input name="member_phone[]" value="{{ $member->phone }}" placeholder="Điện thoại"><input type="email" name="member_email[]" value="{{ $member->email }}" placeholder="Email"><input name="member_class[]" value="{{ $member->data['class']??'' }}" placeholder="Lớp/Năm học"><button type="button" data-remove-member><i class="fa-solid fa-xmark"></i></button></div>@endforeach</div><button class="admin-add-member" type="button" data-add-member><i class="fa-solid fa-plus"></i> Thêm thành viên</button></section>
<section class="full-section">
    <h2>Thông tin người hướng dẫn</h2>
    @include('competitions.mentor-fields', ['mentors' => $item->data['mentors'] ?? []])
</section>
<section class="full-section additional-info-section"><h2>Thông tin bổ sung</h2><div class="project-edit-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>$item->data['additional_info'] ?? []])</div></section>
</form>
<aside class="project-edit-form project-full-edit submission-page admin-project-files" aria-label="Tệp đính kèm dự án">
    <?php
        $groupedFiles = $documents->groupBy(fn ($document) => \App\Support\SubmissionFiles::type($document));
        $letters = $groupedFiles->get('registration_letter', collect());
        $files = $documents->reject(fn ($document) => \App\Support\SubmissionFiles::type($document)==='registration_letter');
        $letter = $letters->last();
    ?>

    <section>
        <h2>Ảnh đội thi</h2>
        <label class="admin-file-input">Chọn ảnh thay thế
            <input form="project-edit-main" type="file" name="team_image" accept="image/*" data-admin-file-picker>
            <small>Tối đa 10 MB</small>
        </label>
        <label class="admin-file-input">Hoặc nhập đường dẫn ảnh đội thi có sẵn
            <input form="project-edit-main" type="text" name="team_image_url" value="{{ old('team_image_url') }}" maxlength="255" placeholder="/uploads/doi-thi.jpg">
        </label>
        <div class="project-image-previews edit-project-gallery" data-admin-gallery>
            @if(filled($item->data['team_image'] ?? null))
                <figure>
                    <img src="{{ \App\Support\ProjectAttachment::url($item->data['team_image']) }}" alt="Ảnh đội thi hiện tại">
                    <figcaption>Ảnh hiện tại</figcaption>
                </figure>
            @endif
        </div>
    </section>

    <section id="registration-letter">
        <h2>Công văn cử dự thi</h2>
        @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
        <form method="post" action="{{ route('admin.competitions.projects.registration-letter.update', [$competition, $item->id]) }}" enctype="multipart/form-data">
            @csrf
            @method('put')
            <label class="admin-file-input">{{ $letter ? 'Chọn công văn thay thế' : 'Chọn công văn' }}
                <input type="file" name="registration_letter" accept=".pdf" data-admin-file-picker>
                <small>PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB</small>
            </label>
            <div class="document-previews edit-project-gallery" data-admin-gallery>
                @if($letter)
                    @include('admin.competitions.projects.edit-file-card', [
                        'name' => Str::after($letter->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX),
                        'fileUrl' => \App\Support\ProjectAttachment::url($letter->path, $letter->disk),
                        'externalLink' => $letter->disk === 'external',
                        'deleteForm' => 'delete-admin-registration-letter',
                    ])
                @endif
            </div>
            <div class="project-edit-actions"><button type="submit">{{ $letter ? 'Thay công văn' : 'Tải lên công văn' }}</button></div>
        </form>
        @if($letter)
            <form id="delete-admin-registration-letter" method="post" action="{{ route('admin.competitions.projects.registration-letter.destroy', [$competition, $item->id]) }}"
                onsubmit="return confirm('Xóa công văn đăng ký dự thi này?')">
                @csrf
                @method('delete')
            </form>
        @endif
    </section>

    <section class="admin-explanation-files">
        <h2>Thuyết minh</h2>
        <label class="admin-file-input">Tải PDF thay thế
            <input form="project-edit-main" type="file" name="explanation" accept=".pdf" data-admin-file-picker>
            <small>PDF, tối đa 20 MB</small>
        </label>
        <label class="admin-file-input">Số trang nội dung (không tính bìa/minh chứng)
            <input form="project-edit-main" type="number" name="explanation_content_pages" min="1" max="1000" value="{{ old('explanation_content_pages', $item->data['explanation_content_pages'] ?? '') }}">
        </label>
        <label class="admin-file-input"><input form="project-edit-main" type="checkbox" name="explanation_pages_confirmed" value="1" @checked(old('explanation_pages_confirmed', $item->data['explanation_pages_confirmed'] ?? false))> Đơn vị xác nhận số trang đã khai báo</label>
    </section>
    <section class="full-section admin-other-files">
        <h2>Video thuyết minh</h2>
        <label class="admin-file-input">Tải MP4 thay thế
            <input form="project-edit-main" type="file" name="video" accept=".mp4,video/mp4" data-admin-file-picker>
            <small>MP4, tối đa 3 phút, 500 MB, tối thiểu 720p</small>
        </label>
        <h2>Minh chứng bổ sung</h2>
        <label class="admin-file-input">Chọn minh chứng mới
            <input form="project-edit-main" type="file" name="evidence[]" accept=".pdf,.jpg,.jpeg,.png" multiple data-admin-file-picker>
            <small>PDF/JPG/PNG; tối đa {{ \App\Support\SubmissionFiles::evidenceMax($competition) }} tệp, tổng {{ $competition->evidence_total_mb ?? 50 }} MB</small>
        </label>
        <div class="document-previews edit-project-gallery" data-admin-gallery>
            @foreach($files as $document)
                @include('admin.competitions.projects.edit-file-card', [
                    'name' => $document->name,
                    'keepField' => 'keep_document_ids',
                    'keepValue' => $document->id,
                ])
            @endforeach
        </div>
    </section>
</aside>
</div>
<div class="project-edit-actions admin-project-edit-footer"><a href="{{ route('admin.competitions.projects.show',[$competition,$item->id]) }}">Hủy</a><button type="submit" form="project-edit-main"><i class="fa-regular fa-floppy-disk"></i> Lưu toàn bộ thay đổi</button></div>
<template id="admin-member-template"><div class="admin-member-row"><input name="member_name[]" placeholder="Họ và tên"><input name="member_phone[]" placeholder="Điện thoại"><input type="email" name="member_email[]" placeholder="Email"><input name="member_class[]" placeholder="Lớp/Năm học"><button type="button" data-remove-member><i class="fa-solid fa-xmark"></i></button></div></template>
<script>document.addEventListener('DOMContentLoaded',()=>{const list=document.querySelector('[data-admin-members]'),template=document.querySelector('#admin-member-template');document.querySelector('[data-add-member]')?.addEventListener('click',()=>list.append(template.content.firstElementChild.cloneNode(true)));list?.addEventListener('click',event=>event.target.closest('[data-remove-member]')?.closest('.admin-member-row').remove())});</script>
<script>document.querySelector('input[name="video"]')?.addEventListener('change',function(){const file=this.files[0];this.setCustomValidity('');if(!file)return;const url=URL.createObjectURL(file),probe=document.createElement('video');probe.preload='metadata';probe.onloadedmetadata=()=>{URL.revokeObjectURL(url);if((Number.isFinite(probe.duration)&&probe.duration>180)||(probe.videoHeight&&probe.videoHeight<720)){this.setCustomValidity('Video tối đa 3 phút và tối thiểu 720p.');this.reportValidity();this.value=''}};probe.onerror=()=>URL.revokeObjectURL(url);probe.src=url});</script>
<script src="{{ asset('js/admin-project-file-previews.js') }}" defer></script>
<script>
(() => {
    const audience = document.querySelector('#project-edit-main [name="audience_id"]');
    const institution = document.querySelector('[data-admin-institution]');
    const select = institution.querySelector('select');
    const provinceField=document.querySelector('[data-admin-province]');
    const province=provinceField.querySelector('select');
    const syncInstitution = () => {
        const group = audience.selectedOptions[0]?.dataset.institutionGroup;
        const required = Boolean(group);
        const higher=required&&group!=='school';
        provinceField.hidden=!higher;
        province.disabled=!higher;
        province.required=higher;
        for (const option of select.options) {
            if (option.value) option.hidden = option.disabled = option.dataset.institutionGroup !== group || (higher && option.dataset.institutionParent!==province.value);
        }
        if (select.selectedOptions[0]?.disabled) select.value = '';
        institution.hidden = !required;
        select.disabled = !required;
        select.required = required;
    };
    audience.addEventListener('change', syncInstitution);
    province.addEventListener('change',()=>{select.value='';syncInstitution();});
    syncInstitution();
})();
</script>
@endsection
