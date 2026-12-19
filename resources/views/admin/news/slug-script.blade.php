{{-- Tự tạo slug tiếng Việt từ tên/tiêu đề; slug đã có (khi sửa) chỉ đổi khi bấm "Tạo lại". --}}
<script>
(() => {
    const form = document.querySelector('[data-slug-form]');
    if (!form) return;
    const source = form.querySelector('[data-slug-source]');
    const target = form.querySelector('[data-slug-target]');
    if (!source || !target) return;
    const slugify = value => value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd')
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 240);
    let manual = target.hasAttribute('data-slug-locked') || (target.value !== '' && target.value !== slugify(source.value));
    const sync = () => { if (!manual) target.value = slugify(source.value); target.dispatchEvent(new Event('slug:change')); };
    source.addEventListener('input', sync);
    target.addEventListener('input', () => { manual = target.value !== ''; target.dispatchEvent(new Event('slug:change')); });
    target.addEventListener('blur', () => { target.value = slugify(target.value); target.dispatchEvent(new Event('slug:change')); });
    form.querySelector('[data-slug-regen]')?.addEventListener('click', () => { manual = false; sync(); target.focus(); });
})();
</script>
