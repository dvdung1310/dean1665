{{-- Bộ lọc trường GDĐH/GDNN theo đối tượng + tỉnh (dùng chung cho Quản lý dự án và Thẩm định) --}}
<script>
(() => {
    const audience = document.querySelector('[data-project-filter-audience]');
    const province=document.querySelector('[data-project-filter-province]');
    const field = document.querySelector('[data-project-filter-institution]');
    const search = field.querySelector('[data-institution-search]');
    const select = field.querySelector('select');
    const picker = field.querySelector('[data-institution-picker]');
    const label = field.querySelector('[data-institution-label]');
    const [all, ...options] = Array.from(select.options);
    const normalize = text => text.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '').replace(/đ/g, 'd').trim();

    const filter = () => {
        const selected = select.value;
        const keyword = normalize(search.value);
        const group=audience.selectedOptions[0]?.dataset.institutionGroup;
        select.replaceChildren(all, ...options.filter(option =>
            option.dataset.group===group && option.dataset.parent===province.value && (option.value===selected || normalize(option.textContent).includes(keyword))
        ));
        if(![...select.options].some(option=>option.value===selected))select.value='';
        select.value = selected;
    };
    const sync = () => {
        const enabled = ['university','vocational'].includes(audience.selectedOptions[0]?.dataset.institutionGroup) && Boolean(province.value);
        field.hidden = !enabled;
        select.disabled = !enabled;
        if (!enabled) {
            picker.open = false;
            search.value = '';
            select.value = '';
        }
        filter();
        label.textContent = select.selectedOptions[0]?.textContent.trim() || all.textContent;
    };

    audience.addEventListener('change', sync);
    province.addEventListener('change',()=>{select.value='';search.value='';sync();});
    search.addEventListener('input', filter);
    picker.addEventListener('toggle', () => {
        if (picker.open) search.focus();
    });
    select.addEventListener('change', () => {
        label.textContent = select.selectedOptions[0]?.textContent.trim() || all.textContent;
        picker.open = false;
        search.value = '';
        filter();
        picker.querySelector('summary').focus();
    });
    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) picker.open = false;
    });
    sync();
})();
</script>
