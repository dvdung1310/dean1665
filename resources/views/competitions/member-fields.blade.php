{{-- Danh sách thành viên (ngoài trưởng nhóm). $members (array of arrays), $required (bool), $compact (bool: nhãn nằm trong placeholder) --}}
@php
    $required = $required ?? true;
    $compact = $compact ?? false;
    $memberRows = old('_token') ? (old('members') ?? []) : ($members ?? []);
    $memberRows = is_array($memberRows) ? array_values($memberRows) : [];
    $memberMax = \App\Support\ProjectMembers::MAX_MEMBERS;
@endphp
<div class="pm-members" data-pm-members data-max="{{ $memberMax }}">
    <p class="pm-help"><i class="fa-solid fa-circle-info"></i> Đội thi có từ 01 đến 05 người: trưởng nhóm và tối đa 04 thành viên. Nhập đầy đủ họ tên, ngày sinh, trường/lớp hoặc ngành học, vai trò và phần việc trực tiếp thực hiện của từng thành viên.</p>
    @error('members')<p class="pm-error" role="alert">{{ $message }}</p>@enderror
    <div class="pm-list" data-pm-list>
        @foreach($memberRows as $index => $member)
            @include('competitions.member-row', ['index' => $index, 'member' => $member, 'required' => $required, 'compact' => $compact])
        @endforeach
    </div>
    <button type="button" class="pm-add" data-pm-add><i class="fa-solid fa-plus"></i> Thêm thành viên <span data-pm-count></span></button>
    <template data-pm-template>
        @include('competitions.member-row', ['index' => '__INDEX__', 'member' => [], 'required' => $required, 'compact' => $compact])
    </template>
</div>
<script>
(() => {
    document.querySelectorAll('[data-pm-members]:not([data-pm-ready])').forEach(box => {
        box.dataset.pmReady = '1';
        const list = box.querySelector('[data-pm-list]'), add = box.querySelector('[data-pm-add]');
        const template = box.querySelector('[data-pm-template]'), count = box.querySelector('[data-pm-count]');
        const max = Number(box.dataset.max);
        let next = Math.max(-1, ...[...list.children].map(row => Number(row.dataset.index) || 0)) + 1;
        const refresh = () => {
            const rows = [...list.querySelectorAll('[data-pm-row]')];
            rows.forEach((row, i) => row.querySelector('[data-pm-number]').textContent = i + 1);
            count.textContent = `(${rows.length}/${max})`;
            add.disabled = rows.length >= max;
            add.title = add.disabled ? 'Đã đủ tối đa 04 thành viên (05 người tính cả trưởng nhóm)' : '';
        };
        add.addEventListener('click', () => {
            if (list.children.length >= max) return;
            const html = template.innerHTML.replaceAll('__INDEX__', String(next++));
            list.insertAdjacentHTML('beforeend', html);
            refresh();
            list.lastElementChild.querySelector('input')?.focus();
        });
        list.addEventListener('click', event => {
            const remove = event.target.closest('[data-pm-remove]');
            if (!remove) return;
            remove.closest('[data-pm-row]').remove();
            refresh();
        });
        refresh();
    });
})();
</script>
