<style>
.province-rename{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;margin-top:10px;padding:12px;border-radius:7px;background:#f5f8fd}
.province-rename label{flex:1 1 260px;display:grid;gap:5px;color:#344054;font-size:12px;font-weight:700}
.province-rename input{box-sizing:border-box;width:100%;height:38px;padding:0 10px;border:1px solid #cfd9e6!important;border-radius:6px!important;background:#fff;font:inherit;font-size:14px;font-weight:500}
.province-rename button{height:38px;padding:0 16px;border:0;border-radius:6px!important;background:#0b3d91;color:#fff;font-weight:700;cursor:pointer}
.province-rename-hint{color:#0b3d91;font-weight:700;white-space:nowrap}
.province-add{display:flex!important;margin:0 0 14px}
.province-add select{box-sizing:border-box;width:100%;height:38px;padding:0 10px;border:1px solid #cfd9e6!important;border-radius:6px!important;background:#fff;font:inherit;font-size:14px;font-weight:500}
.province-delete{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin:10px 0 0;color:#667085;font-size:13px}
.province-delete button{height:34px;padding:0 14px;border:1px solid #d92d20!important;border-radius:6px!important;background:#fff;color:#d92d20;font-weight:700;cursor:pointer}
.competition-institution-card>form:not(.province-add) select{border:1px solid #cfd9e6!important;border-radius:6px!important}
.directory-search{display:flex;align-items:center;gap:10px;margin-top:14px;color:#667085;font-size:13px}
.directory-search input{box-sizing:border-box;flex:1;min-width:0;height:40px;padding:0 12px;border:1px solid #cfd9e6!important;border-radius:6px!important;background:#fff;font:inherit;font-size:14px}
.directory-search span:empty{display:none}
.school-list{display:grid;gap:8px;margin:12px 0 0;padding:0;list-style:none}
.school-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:10px 12px;padding:9px 12px;border:1px solid #dbe3ed!important;border-radius:7px!important;background:#fff}
.school-row:hover{background:#f9fbfe}
.school-row.is-editing{border-color:#0b3d91!important;background:#f5f8fd}
.school-row>b{color:#172b4d;font-size:14px;line-height:1.4;overflow-wrap:anywhere}
.school-badge{min-width:48px;padding:4px 8px;border-radius:999px!important;font-size:11px;font-weight:700;text-align:center}
.school-badge.is-university{background:#e4edfd;color:#0b3d91}
.school-badge.is-vocational{background:#e7f5e4;color:#2b6e1d}
.school-actions{display:flex;gap:6px}
.school-actions form{margin:0}
.school-actions button,.school-edit button{height:34px;padding:0 12px;border:1px solid #cfd9e6!important;border-radius:6px!important;background:#fff;color:#0b3d91;font:inherit;font-size:13px;font-weight:700;white-space:nowrap;cursor:pointer}
.school-actions button:hover{border-color:#0b3d91!important}
.school-actions .is-danger{color:#d92d20}
.school-actions .is-danger:hover{border-color:#d92d20!important;background:#fff5f4}
.school-edit{grid-column:1/-1;display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1.3fr) minmax(0,.8fr) auto;align-items:end;gap:10px;margin:0;padding-top:10px;border-top:1px solid #dbe3ed}
.school-edit[hidden],[data-school][hidden],.competition-province-item[hidden]{display:none!important}
.school-edit label{display:grid;gap:5px;min-width:0;color:#344054;font-size:12px;font-weight:700}
.school-edit input,.school-edit select{box-sizing:border-box;width:100%;min-width:0;height:38px;padding:0 10px;border:1px solid #cfd9e6!important;border-radius:6px!important;background:#fff;font:inherit;font-size:14px;font-weight:500}
.school-edit div{display:flex;gap:6px}
.school-edit button{height:38px}
.school-edit button[type=submit]{border-color:#0b3d91!important;background:#0b3d91;color:#fff}
.school-empty{margin:12px 0 0;color:#667085;font-size:13px}
@media(max-width:760px){.school-row{grid-template-columns:auto minmax(0,1fr)}.school-actions{grid-column:1/-1;justify-content:flex-end}.school-edit{grid-template-columns:minmax(0,1fr)}.school-edit div button{flex:1}}
</style>
<section class="competition-config-card competition-institution-card" data-institution-directory>
    <div class="competition-config-title">
        <div>
            <h2>Tỉnh/Thành phố và trường GDĐH/GDNN</h2>
            <p>THCS/THPT chọn Tỉnh/Thành phố. GDĐH/GDNN chọn tỉnh thành, sau đó chọn trường được liên kết tại đây. Bấm vào một tỉnh thành để sửa tên hoặc xóa; khi đổi tên, hồ sơ và tài khoản cán bộ liên quan được cập nhật theo.</p>
        </div>
        <b>{{ $provinces->count() }} tỉnh thành</b>
    </div>
    <form class="province-rename province-add" method="post" action="{{ route('admin.competitions.provinces.store',$competition) }}">
        @csrf
        <label>Thêm tỉnh/thành phố <input name="name" placeholder="Ví dụ: Tỉnh Đồng Nai" maxlength="150" required></label>
        <label>Hạn mức số dự án
            <select name="province_quota_group" required>
                <option value="school">Thông thường</option>
                <option value="school_extended" @selected(old('province_quota_group')==='school_extended')>Mở rộng (như Hà Nội, TP. Hồ Chí Minh)</option>
            </select>
        </label>
        <button type="submit"><i class="fa-solid fa-plus"></i> Thêm tỉnh thành</button>
    </form>
    <form method="post" action="{{ route('admin.competitions.institutions.store',$competition) }}">
        @csrf
        <input name="name" placeholder="Tên trường GDĐH/GDNN" maxlength="150" required>
        <select name="parent_id" aria-label="Tỉnh thành" required>
            <option value="">Chọn tỉnh thành</option>
            @foreach($provinces as $province)<option value="{{ $province->id }}" @selected(old('parent_id')==$province->id)>{{ $province->name }}</option>@endforeach
        </select>
        <select name="quota_group" aria-label="Khối trường" required>
            <option value="university" @selected(old('quota_group')==='university')>GDĐH</option>
            <option value="vocational" @selected(old('quota_group')==='vocational')>GDNN</option>
        </select>
        <button type="submit"><i class="fa-solid fa-plus"></i> Thêm trường</button>
    </form>
    <div class="competition-school-import">
        <a href="{{ route('admin.competitions.institutions.template',$competition) }}"><i class="fa-solid fa-file-excel"></i> Tải Excel mẫu</a>
        <form method="post" enctype="multipart/form-data" action="{{ route('admin.competitions.institutions.import',$competition) }}">
            @csrf
            <label>Import danh sách trường <input type="file" name="file" accept=".xlsx,.xls" required></label>
            <button type="submit">Import Excel</button>
        </form>
    </div>
    @error('file')<p class="submission-error" role="alert">{{ $message }}</p>@enderror
    @foreach(['name','institution','province','province_quota_group','parent_id','quota_group'] as $field)@error($field)<p class="submission-error" role="alert">{{ $message }}</p>@enderror @endforeach
    <div class="directory-search">
        <input type="search" data-directory-search placeholder="Tìm tỉnh thành hoặc tên trường…" aria-label="Tìm tỉnh thành hoặc tên trường">
        <span data-directory-empty role="status"></span>
    </div>
    <div class="competition-province-list">
        @foreach($provinces as $province)
            @php($schools=$schoolsByProvince->get($province->id,collect()))
            <details class="competition-province-item" data-province="{{ $province->id }}">
                <summary><strong>{{ $province->name }}</strong><small>{{ $schools->count() }} trường GDĐH/GDNN · <span class="province-rename-hint"><i class="fa-solid fa-pen" aria-hidden="true"></i> Sửa / Xóa</span></small></summary>
                <form class="province-rename" method="post" action="{{ route('admin.competitions.provinces.update',[$competition,$province]) }}">
                    @csrf @method('patch')
                    <label>Tên tỉnh/thành phố <input name="name" value="{{ $province->name }}" maxlength="150" required></label>
                    <button type="submit">Lưu tên</button>
                </form>
                @if($schools->isEmpty())
                    <form class="province-delete" method="post" action="{{ route('admin.competitions.provinces.destroy',[$competition,$province]) }}" onsubmit="return confirm('Xóa tỉnh/thành phố này khỏi cuộc thi?')">
                        @csrf @method('delete')
                        <button type="submit"><i class="fa-regular fa-trash-can"></i> Xóa tỉnh thành</button>
                    </form>
                @else
                    <p class="province-delete">Muốn xóa tỉnh thành này, hãy chuyển hoặc xóa {{ $schools->count() }} trường bên dưới trước.</p>
                @endif
                @if($schools->isNotEmpty())
                    <ul class="school-list">@foreach($schools as $school)@include('admin.competitions.institution-school', ['item'=>$school])@endforeach</ul>
                @else
                    <p class="school-empty">Chưa có trường GDĐH/GDNN được liên kết.</p>
                @endif
            </details>
        @endforeach
    </div>
    @if($unlinkedSchools->isNotEmpty())
        <details class="competition-province-item" data-province="0">
            <summary><strong>Trường chưa gắn tỉnh thành</strong><small>{{ $unlinkedSchools->count() }} trường</small></summary>
            <p>Gắn tỉnh thành để cán bộ có thể chọn trường khi nộp bài.</p>
            <ul class="school-list">@foreach($unlinkedSchools as $school)@include('admin.competitions.institution-school', ['item'=>$school])@endforeach</ul>
        </details>
    @endif
    {{-- Một form sửa dùng chung cho mọi trường, được chuyển vào dòng đang sửa. --}}
    <form class="school-edit" method="post" data-school-form hidden>
        @csrf @method('patch')
        <label>Tên trường <input name="name" maxlength="150" required></label>
        <label>Tỉnh/Thành phố
            <select name="parent_id" required>
                <option value="">Chọn tỉnh thành</option>
                @foreach($provinces as $province)<option value="{{ $province->id }}">{{ $province->name }}</option>@endforeach
            </select>
        </label>
        <label>Khối <select name="quota_group" required><option value="university">GDĐH</option><option value="vocational">GDNN</option></select></label>
        <div><button type="submit">Lưu</button><button type="button" data-school-cancel>Hủy</button></div>
    </form>
</section>
@push('scripts')
<script>
(() => {
    const root = document.querySelector('[data-institution-directory]');
    const form = root.querySelector('[data-school-form]');
    const list = root.querySelector('.competition-province-list');
    const groups = [...root.querySelectorAll('[data-province]')];
    const storageKey = 'institution-directory:{{ $competition->id }}';
    const closeEdit = () => {
        const row = form.closest('[data-school]');
        form.hidden = true;
        row?.classList.remove('is-editing');
        row?.querySelector('[data-school-edit]').setAttribute('aria-expanded', 'false');
        return row;
    };

    root.addEventListener('click', event => {
        const button = event.target.closest('[data-school-edit]');
        if (button) {
            const row = button.closest('[data-school]');
            const wasOpen = !form.hidden && row.contains(form);
            closeEdit();
            if (wasOpen) return;
            form.action = row.dataset.url;
            form.elements.name.value = row.dataset.name;
            form.elements.parent_id.value = row.dataset.parent;
            form.elements.quota_group.value = row.dataset.group;
            row.append(form);
            row.classList.add('is-editing');
            button.setAttribute('aria-expanded', 'true');
            form.hidden = false;
            form.elements.name.focus();
        } else if (event.target.closest('[data-school-cancel]')) {
            closeEdit()?.querySelector('[data-school-edit]').focus();
        }
    });

    // Sau khi lưu hoặc xóa, mở lại đúng tỉnh thành đang làm việc.
    root.addEventListener('submit', event => {
        if (event.target.dataset.confirm && !confirm(event.target.dataset.confirm)) return event.preventDefault();
        const group = event.target.closest('[data-province]');
        if (group && !event.defaultPrevented) try { sessionStorage.setItem(storageKey, group.dataset.province); } catch {}
    });
    try {
        const last = sessionStorage.getItem(storageKey);
        sessionStorage.removeItem(storageKey);
        const group = last !== null && groups.find(item => item.dataset.province === last);
        if (group) {
            group.open = true;
            root.scrollIntoView();
            if (list.contains(group)) list.scrollTop += group.getBoundingClientRect().top - list.getBoundingClientRect().top;
        }
    } catch {}

    const plain = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLowerCase().trim();
    const entries = groups.map(group => ({
        group, name: plain(group.querySelector('summary strong').textContent),
        schools: [...group.querySelectorAll('[data-school]')].map(row => ({ row, name: plain(row.dataset.name) })),
    }));
    let openBefore = null;
    root.querySelector('[data-directory-search]').addEventListener('input', event => {
        const term = plain(event.target.value);
        if (term && !openBefore) openBefore = new Set(groups.filter(group => group.open));
        let found = 0;
        for (const { group, name, schools } of entries) {
            const groupHit = name.includes(term);
            let hits = 0;
            for (const school of schools) {
                const hit = school.name.includes(term);
                school.row.hidden = !groupHit && !hit;
                hits += hit;
            }
            group.hidden = !groupHit && !hits;
            if (term) group.open = hits > 0;
            else if (openBefore) group.open = openBefore.has(group);
            found += !group.hidden;
        }
        if (!term) openBefore = null;
        root.querySelector('[data-directory-empty]').textContent = found ? '' : 'Không tìm thấy.';
    });
})();
</script>
@endpush
