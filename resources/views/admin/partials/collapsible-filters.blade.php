{{-- Bộ lọc mở rộng: hàng "filter-extra" trong form [data-filter-collapsible] chỉ hiện (bên dưới các bộ lọc gốc) khi bấm "Bộ lọc +" --}}
<style>
/* Giữ nguyên lưới bộ lọc gốc, chỉ thêm một cột cho nút "Bộ lọc +" */
@media(min-width:1201px){.competition-project-filters[data-filter-collapsible]{grid-template-columns:minmax(210px,1.45fr) repeat(4,minmax(135px,1fr)) 120px auto auto auto auto}}
@media(min-width:1051px){.project-scoring-filters[data-filter-collapsible]:not(.has-mode){grid-template-columns:minmax(145px,1.3fr) repeat(3,minmax(100px,1fr)) auto auto auto auto}}
/* Hàng bộ lọc mới, hiện ở dưới khi bấm "Bộ lọc +" */
.filter-extra-row{grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,240px));align-items:end;gap:8px;padding-top:10px;border-top:1px dashed #c7d3e4}
/* Ô chọn trường GDĐH/GDNN (có tìm kiếm) */
.scoring-institution-filter{display:flex;flex-direction:column;gap:5px;min-width:0;color:#475467;font-size:11px;font-weight:700}.scoring-institution-filter[hidden]{display:none!important}
.competition-project-filters .scoring-institution-filter>span{color:#667085;font-size:10px;font-weight:800}
.scoring-institution-filter details{position:relative}
.scoring-institution-filter summary{display:flex;align-items:center;justify-content:space-between;gap:6px;height:38px;padding:0 10px;border:1px solid #cfd9e6;border-radius:7px;background:#fff;color:#344054;font-size:12px;font-weight:400;cursor:pointer;list-style:none}
.project-scoring-filters .scoring-institution-filter summary{height:40px;border:1.5px solid #4b78b3;border-radius:6px;font-size:11px}
.scoring-institution-filter summary::-webkit-details-marker{display:none}.scoring-institution-filter summary>span{overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.scoring-institution-filter details>div{position:absolute;z-index:5;top:calc(100% + 4px);left:0;min-width:max(100%,280px);display:flex;flex-direction:column;gap:6px;padding:8px;border:1px solid #cfd9e6;border-radius:7px;background:#fff;box-shadow:0 8px 20px #1018281f}
[data-filter-collapsible]:not(.is-expanded) .filter-extra{display:none!important}
.filter-toggle{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:38px;padding:0 14px;border:1px solid #c7d3e4!important;border-radius:9px!important;background:#eef3fb;color:#0b3d91;font-size:12px;font-weight:800;white-space:nowrap;cursor:pointer}
.project-scoring-filters .filter-toggle{height:40px;background:#eef3fb;color:#0b3d91}
.filter-toggle:hover{background:#e2eaf7}
.filter-toggle sup{font-size:11px;font-weight:900;line-height:0}
.filter-toggle sup.is-count{display:inline-grid;place-items:center;min-width:17px;height:17px;padding:0 4px;border-radius:9px;background:#0b3d91;color:#fff;font-size:10px;line-height:1}
[data-filter-collapsible].is-expanded .filter-toggle{background:#0b3d91;color:#fff}
[data-filter-collapsible].is-expanded .filter-toggle sup.is-count{background:#fff;color:#0b3d91}
</style>
<script>
(() => {
    document.querySelectorAll('[data-filter-collapsible]').forEach(form => {
        const button = form.querySelector('[data-filter-toggle]');
        if (!button) return;
        const badge = button.querySelector('sup');
        const extras = [...form.querySelectorAll('.filter-extra')];
        const isActive = control => control.name && !control.disabled && control.value !== '' && control.value !== (control.dataset.filterDefault ?? '');
        const refresh = () => {
            const count = extras.flatMap(extra => [...extra.querySelectorAll('select[name],input[name]')]).filter(isActive).length;
            badge.textContent = count ? count : '+';
            badge.classList.toggle('is-count', count > 0);
            return count;
        };
        const expand = open => {
            form.classList.toggle('is-expanded', open);
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        button.addEventListener('click', () => expand(!form.classList.contains('is-expanded')));
        form.addEventListener('change', refresh);
        // Nếu lọc Sở / tỉnh / trường nằm ở hàng mở rộng: chọn đối tượng thì mở hàng đó.
        if (form.querySelector('.filter-extra [data-project-filter-province]')) {
            form.querySelector('[data-project-filter-audience]')?.addEventListener('change', event => {
                if (event.target.value) expand(true);
            });
        }
        expand(refresh() > 0);
    });
})();
</script>
