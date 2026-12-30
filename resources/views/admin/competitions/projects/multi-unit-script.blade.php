{{-- Chọn nhiều sở / trường đại học; đặt sau filter-script và trước collapsible-filters --}}
<script>
(() => {
    const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();
    const setup = name => {
        const root = document.querySelector(`[data-multi-unit="${name}"]`);
        return {
            root,
            value: root.querySelector('input[type=hidden]'),
            menu: root.querySelector('details'),
            label: root.querySelector('[data-unit-label]'),
            search: root.querySelector('[data-unit-search]'),
            all: root.querySelector('[data-unit-all]'),
            empty: root.querySelector('[data-unit-empty]'),
            items: [...root.querySelectorAll('[data-unit]')].map(row => ({ row, box: row.querySelector('input'), name: row.textContent.trim(), key: normalize(row.textContent) })),
            allowed: () => true,
        };
    };
    const provinces = setup('province_ids');
    const schools = setup('institution_ids');
    const pickers = [provinces, schools];
    // Đã chọn sở thì chỉ liệt kê trường thuộc các sở đó.
    schools.allowed = item => {
        const chosen = provinces.items.filter(({ box }) => box.checked);
        return !chosen.length || chosen.some(({ box }) => box.value === item.box.dataset.parent);
    };

    const render = picker => {
        const available = picker.items.filter(picker.allowed);
        const keyword = normalize(picker.search.value);
        picker.items.forEach(item => {
            if (!available.includes(item)) item.box.checked = false;
            item.row.hidden = !available.includes(item) || !item.key.includes(keyword);
        });
        const visible = picker.items.filter(item => !item.row.hidden);
        const chosen = available.filter(({ box }) => box.checked);
        const visibleChosen = visible.filter(({ box }) => box.checked).length;
        const isAll = chosen.length > 0 && chosen.length === available.length;
        picker.value.value = isAll ? 'all' : chosen.map(({ box }) => box.value).join(',');
        picker.all.disabled = !visible.length;
        picker.all.checked = visible.length > 0 && visibleChosen === visible.length;
        picker.all.indeterminate = visibleChosen > 0 && visibleChosen < visible.length;
        picker.empty.hidden = visible.length > 0;
        picker.label.textContent = !chosen.length ? 'Chưa chọn' : isAll ? `Tất cả (${chosen.length})` : chosen.length === 1 ? chosen[0].name : `Đã chọn ${chosen.length}`;
        picker.label.title = chosen.length <= 10 ? chosen.map(item => item.name).join(', ') : '';
        picker.root.classList.toggle('is-active', chosen.length > 0);
    };

    // Ô tỉnh/trường bên ngoài bị bỏ đi khi đã chọn sở hoặc trường ở đây.
    const outer = document.querySelector('[data-project-filter-province]');
    const syncOuter = () => {
        const active = pickers.some(picker => picker.value.value !== '');
        if (active && outer.value) {
            outer.value = '';
            outer.dispatchEvent(new Event('change'));
        }
        outer.disabled = active;
        outer.closest('label').style.display = active ? 'none' : '';
    };
    const refresh = source => {
        const keepAllSchools = schools.value.value === 'all';
        render(provinces);
        if (keepAllSchools && source === provinces) schools.items.filter(schools.allowed).forEach(({ box }) => { box.checked = true; });
        render(schools);
        syncOuter();
    };

    pickers.forEach(picker => {
        picker.root.addEventListener('change', event => {
            if (event.target.type !== 'checkbox') return;
            if (event.target === picker.all) picker.items.forEach(({ row, box }) => { if (!row.hidden) box.checked = picker.all.checked; });
            refresh(picker);
        });
        picker.search.addEventListener('input', () => render(picker));
        picker.search.addEventListener('keydown', event => { if (event.key === 'Enter') event.preventDefault(); });
        picker.menu.addEventListener('toggle', () => {
            if (picker.menu.open) return picker.search.focus();
            picker.search.value = '';
            render(picker);
        });
        document.addEventListener('click', event => { if (!picker.menu.contains(event.target)) picker.menu.open = false; });
    });
    refresh();
})();
</script>
