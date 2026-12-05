@extends('layouts.app')
@section('title', 'Sửa dự án')
@section('content')
<section class="submission-page">
    <div class="submission-container">
        <header>
            <h1>Sửa dự án</h1>
            <p>{{ $competition->name }} · {{ $p->code }} · Hạn sửa {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p>
            <p>Trạng thái hiện tại: <strong>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức'][$p->status] ?? 'Đã lưu' }}</strong></p>
        </header>
        <a class="portal-back" href="{{ route('portal.projects') }}">Quay lại danh sách dự án</a>
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('portal.update', [$competition, $p->id]) }}" data-submission-form data-edit-submission data-upload-url="{{ route('submissions.upload') }}" novalidate>
            @csrf
            @method('put')
            <input type="hidden" name="status" value="submitted">
            @foreach([
                'leader' => ['Trưởng nhóm dự thi', ['name'=>'Họ và tên', 'school'=>'Trường học', 'phone'=>'Số điện thoại', 'email'=>'Email', 'class'=>'Lớp/Năm học']],
            ] as $role => [$heading, $labels])
                <fieldset>
                    <legend>{{ $heading }}</legend>
                    <div class="submission-grid">
                        @foreach($labels as $key => $label)
                            <label>{{ $label }}
                                <input name="{{ $role }}[{{ $key }}]" value="{{ old($role.'.'.$key, $p->data[$role][$key] ?? '') }}"
                                    type="{{ ['phone'=>'tel','email'=>'email'][$key] ?? 'text' }}" @if($key === 'phone') pattern="0[0-9]{9}" inputmode="numeric" maxlength="10" @endif @if($p->status!=='draft') required @endif>
                            </label>
                        @endforeach
                    </div>
                    @if($role === 'leader')
                        <h3>Thành viên trong nhóm</h3>
                        <input type="hidden" name="edit_members" value="1">
                        <div data-edit-members>
                            @foreach(old('_token') ? old('members', []) : $members as $index => $member)
                                @include('portal.edit-member')
                            @endforeach
                        </div>
                        <button class="add-member" type="button" data-add-edit-member>+ Thêm thành viên</button>
                        @include('portal.edit-upload', ['kind'=>'team_image', 'heading'=>'Ảnh đội thi', 'max'=>1, 'accept'=>'.jpg,.jpeg,.png,.webp,.gif', 'paths'=>array_filter([$p->data['team_image'] ?? null])])
                    @endif
                </fieldset>
            @endforeach
            <fieldset>
                <legend>Thông tin người hướng dẫn</legend>
                @include('competitions.mentor-fields', ['mentors' => $p->data['mentors'] ?? []])
            </fieldset>
            <fieldset>
                <legend>Thông tin dự án</legend>
                <div class="submission-grid">
                    <label class="wide">Tên dự án
                        <input name="title" value="{{ old('title', $p->title) }}" maxlength="250" required>
                    </label>
                    <label>Lĩnh vực
                        <select name="category_id" @if($p->status!=='draft') required @endif>
                            <option value="">Chọn lĩnh vực</option>
                            @foreach($competition->categories as $category)
                                <option value="{{ $category->id }}" @selected(old('category_id', $p->category_id) == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Đối tượng
                        <select name="audience_id" @if($p->status!=='draft') required @endif>
                            <option value="">Chọn đối tượng</option>
                            @foreach($competition->audiences as $audience)
                                <option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected(old('audience_id', $p->audience_id) == $audience->id)>{{ $audience->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label data-edit-province>Tỉnh thành
                        <select name="province_id"><option value="">Chọn tỉnh thành</option>
                            @foreach($competition->provinces as $province)<option value="{{ $province->id }}" @selected(old('province_id',$p->data['province']['id']??null)==$province->id)>{{ $province->name }}</option>@endforeach
                        </select>
                    </label>
                    <div style="grid-column:1/-1" data-edit-institution>
                        <label>Đơn vị dự thi
                            <select name="institution_id">
                                <option value="">Chọn đơn vị</option>
                                @foreach($competition->institutionsByName() as $institution)
                                    @if($institution->isProvince() || $institution->parent_id)<option value="{{ $institution->id }}" data-institution-group="{{ $institution->institutionGroup() }}" data-institution-parent="{{ $institution->parent_id }}" @selected(old('institution_id', $p->data['institution']['id'] ?? null) == $institution->id)>{{ $institution->name }}</option>@endif
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="wide">Ý tưởng dự án
                        <textarea name="idea" rows="5" maxlength="10000" @if($p->status!=='draft') required @endif>{{ old('idea', $p->data['idea'] ?? '') }}</textarea>
                    </label>
                    <label class="wide">Mô tả dự án
                        <textarea name="description" rows="8" maxlength="30000" @if($p->status!=='draft') required @endif>{{ old('description', $p->data['description'] ?? '') }}</textarea>
                    </label>
                </div>
            </fieldset>
            <fieldset class="additional-info-section"><legend>Thông tin bổ sung</legend><div class="submission-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>$p->data['additional_info'] ?? []])</div></fieldset>
            <fieldset>
                <legend>Ảnh và tài liệu dự thi</legend>
                @php($groupedFiles = $documents->groupBy(fn ($doc) => \App\Support\SubmissionFiles::type($doc)))
                <div class="submission-grid submission-file-pair">
                    @include('portal.edit-upload', ['kind'=>'explanation', 'heading'=>'Thuyết minh', 'max'=>1, 'accept'=>'.pdf', 'files'=>$groupedFiles->get('explanation', collect())])
                    @include('portal.edit-upload', ['kind'=>'registration_letter', 'heading'=>'Công văn cử dự thi', 'max'=>1, 'accept'=>'.pdf', 'files'=>$groupedFiles->get('registration_letter', collect())])
                </div>
                <div class="submission-grid"><label>Số trang nội dung thuyết minh *<input type="number" name="explanation_content_pages" min="1" max="1000" value="{{ old('explanation_content_pages', $p->data['explanation_content_pages'] ?? '') }}" @required($p->status!=='draft')></label><label class="wide"><span><input type="checkbox" name="explanation_pages_confirmed" value="1" @checked(old('explanation_pages_confirmed', $p->data['explanation_pages_confirmed'] ?? false)) @required($p->status!=='draft')> Đơn vị xác nhận số trang nội dung (không tính bìa và minh chứng).</span></label></div>
                @include('portal.edit-upload', ['kind'=>'video', 'heading'=>'Video thuyết minh', 'max'=>1, 'accept'=>'.mp4,video/mp4', 'files'=>$groupedFiles->get('video', collect())])
                @include('portal.edit-upload', ['kind'=>'evidence', 'heading'=>'Minh chứng bổ sung', 'max'=>\App\Support\SubmissionFiles::evidenceMax($competition), 'maxTotal'=>\App\Support\SubmissionFiles::evidenceBytes($competition), 'accept'=>'.pdf,.jpg,.jpeg,.png', 'files'=>$groupedFiles->get('evidence', collect())])
            </fieldset>
            <div class="step-actions right"><button type="submit" name="status" value="draft" data-save-draft>Lưu nháp</button><button type="submit" name="status" value="submitted" data-submit-project>{{ $p->status==='draft'?'Nộp chính thức':'Lưu & nộp chính thức' }}</button></div>
        </form>
    </div>
</section>
<template data-edit-member-template>
    @include('portal.edit-member', ['index'=>'__index__', 'member'=>[]])
</template>
<script>
    (() => {
        const audience = document.querySelector('[name="audience_id"]');
        const institution = document.querySelector('[data-edit-institution]');
        const select = institution.querySelector('select');
        const provinceField=document.querySelector('[data-edit-province]');
        const province=provinceField.querySelector('select');
        const sync = () => {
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
        audience.addEventListener('change', sync);
        province.addEventListener('change',()=>{select.value='';sync();});
        sync();

        const members = document.querySelector('[data-edit-members]');
        const template = document.querySelector('[data-edit-member-template]');
        const renumber = () => {
            Array.from(members.children).forEach((row, index) => {
                row.querySelector('[data-edit-member-number]').textContent = index + 1;
            });
        };
        renumber();
        let nextIndex = Math.max(-1, ...Array.from(members.children, row => Number(row.dataset.index))) + 1;
        document.querySelector('[data-add-edit-member]').addEventListener('click', () => {
            if (members.children.length >= 20) return;
            const row = template.content.firstElementChild.cloneNode(true);
            row.dataset.index = nextIndex;
            row.querySelectorAll('input').forEach(input => { input.name = input.name.replace('__index__', nextIndex); });
            nextIndex++;
            members.append(row);
            renumber();
            row.querySelector('input').focus();
        });
        members.addEventListener('click', event => {
            const remove = event.target.closest('[data-remove-member]');
            if (!remove) return;
            remove.closest('[data-index]').remove();
            renumber();
        });
    })();
</script>
<script src="{{ asset('js/submission-upload.js').'?v='.filemtime(public_path('js/submission-upload.js')) }}"></script>
@endsection
