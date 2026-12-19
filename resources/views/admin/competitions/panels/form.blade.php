@extends('layouts.admin')
@section('title', $panel->exists ? 'Sửa tổ chấm thi' : 'Thêm tổ chấm thi')
@section('content')
@include('admin.competitions.panels.styles')
@php
    $selectedAudiences = array_map('intval', old('audience_ids', $panel->audienceIds()));
    $selectedCategories = array_map('intval', old('category_ids', $panel->categoryIds()));
    $oldRoles = old('roles');
@endphp
<div class="competition-project-head">
    <div>
        <h1>{{ $panel->exists ? $panel->name : 'Thêm tổ chấm thi' }}</h1>
        <p>{{ $competition->name }}</p>
    </div>
    <a href="{{ route('admin.competitions.panels.index', $competition) }}"><i class="fa-solid fa-arrow-left"></i> Danh sách tổ</a>
</div>

@if($errors->any())
    <div class="panel-errors"><b>Chưa lưu được tổ:</b><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<form method="post" action="{{ $panel->exists ? route('admin.competitions.panels.update', [$competition, $panel]) : route('admin.competitions.panels.store', $competition) }}" novalidate>
    @csrf
    @if($panel->exists) @method('put') @endif
    <div class="panel-form-grid">
        <section class="panel-box">
            <h2>Thông tin tổ</h2>
            <p>Tổ chấm các dự án thuộc đối tượng dự thi và lĩnh vực được phân công.</p>
            <label class="panel-field"><span>Tên tổ <b>*</b></span><input type="text" name="name" maxlength="150" value="{{ old('name', $panel->name) }}" placeholder="VD: Tổ A"></label>
            <div class="panel-field">
                <span>Đối tượng dự thi</span>
                <div class="panel-checks">
                    @forelse($audiences as $id => $name)
                        <label><input type="checkbox" name="audience_ids[]" value="{{ $id }}" @checked(in_array((int) $id, $selectedAudiences, true))> {{ $name }}</label>
                    @empty
                        <span class="panel-muted">Cuộc thi chưa có đối tượng dự thi.</span>
                    @endforelse
                </div>
                <small class="panel-muted">Không chọn đối tượng nào = tổ phụ trách tất cả đối tượng.</small>
            </div>
            <div class="panel-field">
                <span>Lĩnh vực phụ trách</span>
                <div class="panel-checks">
                    @forelse($categories as $id => $name)
                        <label><input type="checkbox" name="category_ids[]" value="{{ $id }}" @checked(in_array((int) $id, $selectedCategories, true))> {{ $name }}</label>
                    @empty
                        <span class="panel-muted">Cuộc thi chưa có lĩnh vực.</span>
                    @endforelse
                </div>
                <small class="panel-muted">Không chọn lĩnh vực nào = tổ phụ trách tất cả lĩnh vực.</small>
            </div>
            <label class="panel-field"><span>Ghi chú</span><textarea name="note" rows="3" maxlength="2000">{{ old('note', $panel->note) }}</textarea></label>
        </section>

        <section class="panel-box">
            <h2>Thành viên tổ</h2>
            <p>Chọn vai trò cho từng cán bộ chấm thi. Mỗi tổ có một tổ trưởng; có thể có nhiều tổ phó. Một cán bộ có thể ở nhiều tổ.</p>
            <input type="search" class="panel-search" placeholder="Tìm cán bộ…" data-member-search>
            @if($judges->isEmpty())
                <p class="panel-muted" style="margin-top:12px">Cuộc thi chưa có cán bộ chấm thi. Hãy thêm cán bộ ở <a href="{{ route('admin.competitions.judges.index', $competition) }}">Phân công chấm thi</a>.</p>
            @else
                <table class="panel-members">
                    <thead><tr><th>Cán bộ chấm thi</th><th>Vai trò trong tổ</th></tr></thead>
                    <tbody>
                    @foreach($judges as $judge)
                        @php
                            $role = is_array($oldRoles) ? ($oldRoles[$judge->id] ?? '') : ($roles[$judge->id] ?? '');
                        @endphp
                        <tr data-member-row data-search="{{ \Illuminate\Support\Str::lower($judge->name.' '.$judge->email) }}" @class(['active' => $role])>
                            <td><b>{{ $judge->name }}</b><small>{{ $judge->email }}</small>@if(!empty($otherPanels[$judge->id]))<small class="other">Đang ở: {{ implode(', ', $otherPanels[$judge->id]) }}</small>@endif</td>
                            <td><select name="roles[{{ $judge->id }}]" data-member-role>
                                <option value="">— Không tham gia —</option>
                                @foreach(\App\Models\JudgePanelMember::ROLES as $key => $label)<option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>@endforeach
                            </select></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="panel-summary"><span>Tổ trưởng: <b data-count="leader">0</b></span><span>Tổ phó: <b data-count="deputy">0</b></span><span>Thành viên: <b data-count="member">0</b></span></div>
            @endif
        </section>
    </div>
    <div class="panel-actions">
        <a href="{{ route('admin.competitions.panels.index', $competition) }}">Hủy</a>
        <button type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $panel->exists ? 'Lưu thay đổi' : 'Tạo tổ' }}</button>
    </div>
</form>
<script>
(() => {
    const selects = [...document.querySelectorAll('[data-member-role]')];
    const norm = value => String(value || '').toLocaleLowerCase('vi').normalize('NFD').replace(/[̀-ͯ]/g, '');
    const refresh = () => {
        selects.forEach(select => select.closest('tr').classList.toggle('active', !!select.value));
        ['leader', 'deputy', 'member'].forEach(role => {
            const counter = document.querySelector(`[data-count="${role}"]`);
            if (counter) counter.textContent = selects.filter(select => select.value === role).length;
        });
    };
    selects.forEach(select => select.addEventListener('change', () => {
        // Mỗi tổ một tổ trưởng: chọn tổ trưởng mới thì người cũ chuyển thành thành viên.
        if (select.value === 'leader') selects.forEach(other => { if (other !== select && other.value === 'leader') other.value = 'member'; });
        refresh();
    }));
    document.querySelector('[data-member-search]')?.addEventListener('input', event => {
        const keyword = norm(event.target.value);
        document.querySelectorAll('[data-member-row]').forEach(row => row.hidden = !norm(row.dataset.search).includes(keyword));
    });
    refresh();
})();
</script>
@endsection
