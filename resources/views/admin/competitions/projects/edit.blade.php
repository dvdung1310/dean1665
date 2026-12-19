@extends('layouts.admin')
@section('title','Sửa dự án')
@section('content')
<div class="project-edit-head"><div><span>CHỈNH SỬA TOÀN BỘ HỒ SƠ</span><h1>{{ $item->code }} · {{ $item->title }}</h1></div><a href="{{ route('admin.competitions.projects.show',[$competition,$item->id]) }}"><i class="fa-solid fa-arrow-left"></i> Xem dự án</a></div>
<div class="project-edit-errors" data-edit-errors role="alert" tabindex="-1" @if(!$errors->any()) hidden @endif>
    <b><i class="fa-solid fa-circle-exclamation"></i> <span data-edit-errors-title>Chưa lưu được: vui lòng kiểm tra {{ $errors->count() }} mục bên dưới.</span></b>
    <ul data-edit-errors-list>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
</div>
<script>window.projectEditErrors = @json($errors->getMessages());</script>
<style>
    .project-edit-errors { margin:0 0 14px; padding:12px 16px; border:1px solid #fda29b !important; border-left:4px solid #d92d20 !important; border-radius:8px !important; background:#fef3f2; color:#b42318; font-size:13px; }
    .project-edit-errors ul { margin:6px 0 0; padding-left:20px; line-height:1.6; }
    .project-full-edit .is-invalid { border-color:#d92d20 !important; box-shadow:0 0 0 3px rgba(217,45,32,.12) !important; background:#fffbfa !important; }
    .project-full-edit .field-error { display:block; margin-top:4px; color:#b42318; font-size:12px; font-weight:600; }
    .admin-project-sync { display:grid; grid-template-columns:minmax(0,1fr); gap:16px; }
    .admin-project-sync h3 { margin:16px 0 8px; color:#101828; font-size:14px; }
    .admin-project-sync .section-help { margin:-4px 0 10px; color:#667085; font-size:12px; }
    .admin-project-sync .file-block { display:grid; gap:8px; margin-top:12px; padding:12px; border:1px dashed #cfd9e6 !important; border-radius:8px !important; background:#fbfcfe; }
    .admin-project-sync .file-block > b { color:#344054; font-size:13px; }
    .admin-project-sync .file-row { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .admin-project-sync input[type="file"] { min-width:0; width:100%; }
    .admin-project-sync input[type="file"]::file-selector-button { cursor:pointer; }
    .admin-project-sync [data-admin-keep] input { width:1px; height:1px; padding:0; }
    .admin-project-sync [data-admin-gallery]:empty { display:none; }
    .admin-project-sync [data-admin-keep] input:not(:checked) ~ .admin-delete-icon,
    .admin-project-sync [data-admin-keep] input:checked ~ .admin-restore-icon { display:none; }
    .admin-project-sync figure:has([data-admin-keep] input:not(:checked)) :is(img, .edit-file-visual) { opacity:.4; }
    .admin-project-sync figure:has([data-admin-keep] input:not(:checked)) .edit-image-removal { display:block; }
    .admin-project-sync figure:has([data-admin-keep] input:checked) :is(img, .edit-file-visual) { opacity:1; }
    .admin-project-sync figure:has([data-admin-keep] input:checked) .edit-image-removal { display:none; }
    .admin-edit-columns { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr); gap:16px; align-items:start; }
    .admin-edit-col { display:grid; gap:16px; min-width:0; }
    .admin-edit-col > section { min-width:0; padding:18px; border:1px solid #b8c8df !important; border-radius:9px !important; background:#fff; }
    .admin-edit-col > section.additional-info-section { padding:14px 16px; }
    .admin-edit-col > section > h2 { display:flex; align-items:center; gap:8px; margin-bottom:10px; padding-bottom:6px; font-weight:800; }
    .admin-edit-col > section > h2 b { display:inline-grid; place-items:center; min-width:28px; height:22px; padding:0 6px; border-radius:6px !important; background:#0b3d91; color:#fff; font-size:12px; }
    .project-unit-fields { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
    .project-unit-fields > [data-admin-institution] { grid-column:1/-1; }
    .officer-readonly .section-help a { color:#0b3d91; font-weight:700; }
    .officer-readonly dl { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 18px; margin:0; }
    .officer-readonly dl div { display:flex; flex-direction:column; gap:2px; min-width:0; }
    .officer-readonly dt { color:#667085; font-size:11px; font-weight:600; }
    .officer-readonly dd { margin:0; color:#101828; font-size:13px; font-weight:600; overflow-wrap:anywhere; }
    .officer-readonly dd a { color:#0b3d91; }
    .officer-readonly .wide { grid-column:1/-1; }
    @media (max-width:1100px) { .admin-edit-columns { grid-template-columns:minmax(0,1fr); } }
    @media (max-width:750px) { .admin-project-sync .file-row { grid-template-columns:1fr; } }
</style>
@php
    $officer = $item->data['officer'] ?? [];
    $leader = $item->data['leader'] ?? [];
    $groupedFiles = $documents->groupBy(fn ($document) => \App\Support\SubmissionFiles::type($document));
    $letter = $groupedFiles->get('registration_letter', collect())->last();
    $canManageAccounts = auth()->user()->is_admin || auth()->user()->hasPermission('accounts.submitters.manage') || auth()->user()->hasPermission('accounts.manage');
    $keepCards = function (string $type) use ($groupedFiles) { return $groupedFiles->get($type, collect()); };
@endphp
<form id="project-edit-main" class="project-edit-form project-full-edit admin-project-sync" style="display:block" method="post" novalidate enctype="multipart/form-data" action="{{ route('admin.competitions.projects.update',[$competition,$item->id]) }}">@csrf @method('put')

<div class="admin-edit-columns">
<div class="admin-edit-col">
<section class="officer-readonly">
    <h2>Cán bộ nộp bài</h2>
    <p class="section-help">Thông tin theo tài khoản cán bộ nộp bài, không sửa tại đây.@if($account && $canManageAccounts) <a href="{{ route('admin.submitters.edit', $account) }}" target="_blank" rel="noopener">Sửa thông tin cán bộ</a>@endif</p>
    <dl>
        <div><dt>Họ và tên</dt><dd>{{ $officer['name'] ?? $account?->name ?? '—' }}</dd></div>
        <div><dt>Chức vụ</dt><dd>{{ ($officer['position'] ?? $account?->position) ?: '—' }}</dd></div>
        <div><dt>SĐT liên hệ</dt><dd>{{ ($officer['phone'] ?? $account?->phone) ?: '—' }}</dd></div>
        <div><dt>Email liên hệ</dt><dd>{{ ($officer['email'] ?? $account?->email) ?: '—' }}</dd></div>
        <div><dt>Đối tượng dự thi</dt><dd>{{ implode(', ', (array) ($officer['audiences'] ?? [])) ?: (optional($audiences->find($item->audience_id))->name ?? '—') }}</dd></div>
        <div><dt>Đơn vị</dt><dd>{{ ($officer['unit'] ?? $item->data['institution']['name'] ?? null) ?: '—' }}</dd></div>
        <div class="wide"><dt>Tài khoản nộp bài</dt><dd>{{ $account?->email ?? 'Không gắn với tài khoản' }}</dd></div>
        <div class="wide"><dt>Công văn cử dự thi</dt><dd>@if($letter)<i class="fa-regular fa-file-pdf" style="color:#d92d20"></i> <a href="{{ \App\Support\ProjectAttachment::url($letter->path, $letter->disk) }}" target="_blank" rel="noopener">{{ Str::after($letter->name, \App\Http\Controllers\RegistrationLetterController::NAME_PREFIX) }}</a>@else — @endif</dd></div>
    </dl>
</section>

<section>
    <h2><b>01</b> Thông tin đội thi</h2>
    <h3>Trưởng nhóm dự thi</h3>
    <div class="project-edit-grid">
        <label>Họ và tên *<input name="leader_name" value="{{ old('leader_name',$leader['name']??'') }}" maxlength="150" required></label>
        <label>Trường học<input name="leader_school" value="{{ old('leader_school',$leader['school']??'') }}" maxlength="200" placeholder="VD: Trường THPT ABC"></label>
        <label>Lớp/ngành học<input name="leader_class" value="{{ old('leader_class',$leader['class']??'') }}" maxlength="200" placeholder="VD: Lớp 11A1 / Ngành CNTT"></label>
        <label>Ngày sinh<input type="date" name="leader_birth_date" value="{{ old('leader_birth_date',$leader['birth_date']??'') }}" max="{{ now()->subDay()->format('Y-m-d') }}"></label>
        <label class="full">Phần việc trực tiếp thực hiện<textarea name="leader_task" rows="2" maxlength="1000">{{ old('leader_task',$leader['task']??'') }}</textarea></label>
    </div>
    <h3>Thành viên trong nhóm</h3>
    @include('competitions.member-fields', ['members' => $members, 'required' => false])
    <section class="file-block">
        <b>Hình ảnh đội thi</b>
        <div class="file-row">
            <label class="admin-file-input">Chọn ảnh thay thế
                <input type="file" name="team_image" accept="image/*" data-admin-file-picker>
                <small>Tối đa 10 MB</small>
            </label>
            <label class="admin-file-input">Hoặc nhập đường dẫn ảnh có sẵn
                <input type="text" name="team_image_url" value="{{ old('team_image_url') }}" maxlength="255" placeholder="/uploads/doi-thi.jpg">
            </label>
        </div>
        <div class="project-image-previews edit-project-gallery" data-admin-gallery>
            @if(filled($item->data['team_image'] ?? null))
                <figure>
                    <img src="{{ \App\Support\ProjectAttachment::url($item->data['team_image']) }}" alt="Ảnh đội thi hiện tại">
                    <figcaption>Ảnh hiện tại</figcaption>
                </figure>
            @endif
        </div>
    </section>
</section>


<section>
    <h2>Thông tin người hướng dẫn</h2>
    @include('competitions.mentor-fields', ['mentors' => $item->data['mentors'] ?? [], 'required' => $item->status !== 'draft'])
</section>

</div>
<div class="admin-edit-col">
<section>
    <h2>Trạng thái hồ sơ</h2>
    <div class="project-edit-grid">
        <label>Vòng hiện tại<select name="current_round_id" required>@foreach($rounds as $round)<option value="{{ $round->id }}" @selected(old('current_round_id',$item->current_round_id)==$round->id)>{{ $round->name }}</option>@endforeach</select></label>
        <label>Trạng thái<select name="status"><option value="draft" @selected(old('status',$item->status)==='draft')>Nháp</option><option value="submitted" @selected(old('status',$item->status)==='submitted')>Nộp chính thức</option><option value="reviewed" @selected(old('status',$item->status)==='reviewed')>Thẩm định</option></select></label>
    </div>
</section>


<section>
    <h2><b>02</b> Thông tin dự án</h2>
    <div class="project-edit-grid">
        <label class="full">Tên dự án *<input name="title" value="{{ old('title',$item->title) }}" maxlength="250" required></label>
        <div class="full project-unit-fields">
        <label>Đối tượng dự thi *<select name="audience_id" required>@foreach($audiences as $audience)<option value="{{ $audience->id }}" data-institution-group="{{ $audience->institutionGroup() }}" @selected(old('audience_id',$item->audience_id)==$audience->id)>{{ $audience->name }}</option>@endforeach</select></label>
            <label data-admin-province>Tỉnh thành *<select name="province_id"><option value="">Chọn tỉnh thành</option>@foreach($competition->provincesByName() as $province)<option value="{{ $province->id }}" @selected(old('province_id',$item->data['province']['id']??null)==$province->id)>{{ $province->name }}</option>@endforeach</select></label>
            @php($needsInstitution = $audiences->find(old('audience_id', $item->audience_id))?->requiresInstitution() ?? false)
            <div data-admin-institution @if(!$needsInstitution) hidden @endif>
                <label>Đơn vị dự thi (Tỉnh/Thành phố / trường) *
                    <select name="institution_id" @disabled(!$needsInstitution) @required($needsInstitution)>
                        <option value="">Chọn đơn vị</option>
                        @foreach($competition->institutionsByName() as $institution)
                            @if($institution->isProvince() || $institution->parent_id)<option value="{{ $institution->id }}" data-institution-group="{{ $institution->institutionGroup() }}" data-institution-parent="{{ $institution->parent_id }}" @selected(old('institution_id', $item->data['institution']['id'] ?? null) == $institution->id)>{{ $institution->name }}</option>@endif
                        @endforeach
                    </select>
                </label>
                @error('institution_id')<p role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <label>Lĩnh vực dự thi *<select name="category_id" required data-category data-original="{{ $item->category_id }}">@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$item->category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label class="full" data-category-reason @if(!$item->category_id || (int) old('category_id', $item->category_id) === (int) $item->category_id) hidden @endif>Lý do chuyển lĩnh vực *<textarea name="category_reason" rows="2" maxlength="2000" placeholder="Lĩnh vực ban đầu và lý do được lưu lại, đơn vị được thông báo theo cấu hình">{{ old('category_reason') }}</textarea></label>
        <label class="full">Ý tưởng dự án<textarea name="idea" rows="5" maxlength="10000">{{ old('idea',$item->data['idea']??'') }}</textarea></label>
        <label class="full">Mô tả dự án<textarea name="description" rows="8" maxlength="30000">{{ old('description',$item->data['description']??'') }}</textarea></label>
    </div>
    <section class="file-block">
        <b>Thuyết minh</b>
        <div class="file-row">
            <label class="admin-file-input">Tải PDF thay thế
                <input type="file" name="explanation" accept=".pdf" data-admin-file-picker>
                <small>PDF, tối đa 20 MB</small>
            </label>
            <label class="admin-file-input">Số trang nội dung thuyết minh (không tính bìa và minh chứng)
                <input type="number" name="explanation_content_pages" min="1" max="1000" value="{{ old('explanation_content_pages', $item->data['explanation_content_pages'] ?? '') }}">
            </label>
        </div>
        <div class="document-previews edit-project-gallery" data-admin-gallery>
            @foreach($keepCards('explanation') as $document)
                @include('admin.competitions.projects.edit-file-card', ['name' => $document->name, 'fileUrl' => \App\Support\ProjectAttachment::url($document->path, $document->disk), 'keepField' => 'keep_document_ids', 'keepValue' => $document->id])
            @endforeach
        </div>
    </section>
    <section class="file-block">
        <b>Video thuyết minh</b>
        <label class="admin-file-input">Tải MP4 thay thế
            <input type="file" name="video" accept=".mp4,video/mp4" data-admin-file-picker>
            <small>MP4, tối đa 3 phút, 500 MB, tối thiểu 720p</small>
        </label>
        <div class="document-previews edit-project-gallery" data-admin-gallery>
            @foreach($keepCards('video') as $document)
                @include('admin.competitions.projects.edit-file-card', ['name' => $document->name, 'fileUrl' => \App\Support\ProjectAttachment::url($document->path, $document->disk), 'keepField' => 'keep_document_ids', 'keepValue' => $document->id])
            @endforeach
        </div>
    </section>
    <section class="file-block">
        <b>Minh chứng bổ sung</b>
        <label class="admin-file-input">Chọn minh chứng mới
            <input type="file" name="evidence[]" accept=".pdf,.jpg,.jpeg,.png,.mp4" multiple data-admin-file-picker>
            <small>PDF/JPG/PNG/video MP4; tối đa {{ \App\Support\SubmissionFiles::evidenceMax($competition) }} tệp, tổng {{ $competition->evidence_total_mb ?? 50 }} MB</small>
        </label>
        <div class="document-previews edit-project-gallery" data-admin-gallery>
            @foreach($documents->reject(fn ($document) => in_array(\App\Support\SubmissionFiles::type($document), ['registration_letter', 'explanation', 'video'], true)) as $document)
                @include('admin.competitions.projects.edit-file-card', ['name' => $document->name, 'fileUrl' => \App\Support\ProjectAttachment::url($document->path, $document->disk), 'keepField' => 'keep_document_ids', 'keepValue' => $document->id])
            @endforeach
        </div>
    </section>
</section>


<section class="additional-info-section">
    <h2>Thông tin bổ sung</h2>
    <div class="project-edit-grid">@include('competitions.additional-info-fields', ['additionalInfo'=>$item->data['additional_info'] ?? []])</div>
</section>
</div>
</div>
</form>

<div class="project-edit-actions admin-project-edit-footer"><a href="{{ route('admin.competitions.projects.show',[$competition,$item->id]) }}">Hủy</a><button type="submit" form="project-edit-main"><i class="fa-regular fa-floppy-disk"></i> Lưu toàn bộ thay đổi</button></div>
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
<script>
(() => {
    const category = document.querySelector('[data-category]');
    const reason = document.querySelector('[data-category-reason]');
    category?.addEventListener('change', () => { if (category.dataset.original) reason.hidden = category.value === category.dataset.original; });
})();
</script>
<script>
(() => {
    const form = document.getElementById('project-edit-main');
    const box = document.querySelector('[data-edit-errors]');
    const list = box.querySelector('[data-edit-errors-list]');
    const title = box.querySelector('[data-edit-errors-title]');
    const fieldsFor = key => {
        const name = key.split('.').map((part, i) => i ? `[${part}]` : part).join('');
        return [...document.querySelectorAll(`[name="${name}"], [name="${name}[]"]`)].filter(field => field.form === form || form.contains(field));
    };
    const labelOf = field => {
        const label = field.closest('label');
        const text = label ? (label.querySelector('.pm-label')?.textContent || [...label.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent).join(' ')) : field.name;
        return text.replace(/\*/g, '').replace(/\s+/g, ' ').trim() || field.name;
    };
    const clear = () => {
        form.querySelectorAll('.is-invalid').forEach(field => field.classList.remove('is-invalid'));
        document.querySelectorAll('.field-error[data-client]').forEach(note => note.remove());
    };
    const mark = (field, message) => {
        field.classList.add('is-invalid');
        const holder = field.closest('label') || field.parentElement;
        if (holder.querySelector(':scope > .field-error')) return;
        const note = document.createElement('small');
        note.className = 'field-error'; note.dataset.client = '1'; note.textContent = message;
        holder.appendChild(note);
        field.addEventListener('input', () => { field.classList.remove('is-invalid'); note.remove(); }, { once: true });
        field.addEventListener('change', () => { field.classList.remove('is-invalid'); note.remove(); }, { once: true });
    };
    const show = messages => {
        list.innerHTML = '';
        messages.forEach(message => { const li = document.createElement('li'); li.textContent = message; list.appendChild(li); });
        title.textContent = `Chưa lưu được: vui lòng kiểm tra ${messages.length} mục bên dưới.`;
        box.hidden = false;
    };
    const focusFirst = () => {
        const first = form.querySelector('.is-invalid') || document.querySelector('.is-invalid');
        (first || box).scrollIntoView({ behavior: 'smooth', block: 'center' });
        first?.focus({ preventScroll: true });
    };

    // Lỗi trả về từ máy chủ: đánh dấu từng ô.
    const serverErrors = window.projectEditErrors || {};
    Object.entries(serverErrors).forEach(([key, messages]) => fieldsFor(key).forEach(field => mark(field, messages[0])));
    if (Object.keys(serverErrors).length) focusFirst();

    // Kiểm tra trước khi gửi: báo rõ ô còn thiếu hoặc sai thay vì để trình duyệt chặn im lặng.
    form.addEventListener('submit', event => {
        clear();
        const messages = [];
        const controls = [...form.elements, ...document.querySelectorAll('[form="project-edit-main"]')];
        new Set(controls).forEach(field => {
            if (!field.name || field.disabled || field.closest('[hidden], template') || !field.willValidate) return;
            if (field.checkValidity()) return;
            const label = labelOf(field);
            const message = field.validity.valueMissing ? `Vui lòng nhập ${label.toLowerCase()}.` : `${label}: ${field.validationMessage}`;
            mark(field, message);
            messages.push(message);
        });
        if (!messages.length) return;
        event.preventDefault();
        show(messages);
        focusFirst();
    });
})();
</script>
@endsection
