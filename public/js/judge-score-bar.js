/**
 * Thanh chấm điểm cố định trên điện thoại, máy tính bảng: hiện tổng điểm đang chấm và mở phiếu chấm đè lên hồ sơ,
 * để giám khảo vừa xem hồ sơ vừa chấm mà không phải cuộn hết trang. Không có JS thì phiếu vẫn nằm cuối trang.
 */
(() => {
    const page = document.querySelector('.jd-page');
    const bar = page?.querySelector('[data-score-bar]');
    const panel = page?.querySelector('.jd-panel');
    if (!bar || !panel) return;

    const form = panel.querySelector('[data-score-sheet]');
    const fields = form ? [...form.querySelectorAll('[data-score-field]')] : [];
    const opener = bar.querySelector('[data-panel-open]');
    const small = window.matchMedia('(max-width: 960px)');
    const behind = [document.querySelector('.judge-topbar'), ...page.querySelectorAll('.jd-breadcrumb, .jd-hero, .jd-content'), bar];

    const refresh = () => {
        const count = fields.filter(field => field.value !== '').length + '/' + fields.length;
        document.querySelectorAll('[data-score-count]').forEach(node => { node.textContent = count; });
        if (form) bar.querySelector('[data-bar-total]').textContent = form.querySelector('[data-score-total]').textContent;
    };
    fields.forEach(field => field.addEventListener('change', refresh));
    refresh();

    const toggle = open => {
        page.classList.toggle('is-panel-open', open);
        document.body.classList.toggle('jd-panel-locked', open);
        opener.setAttribute('aria-expanded', String(open));
        behind.forEach(node => { if (node) node.inert = open; });
    };
    const close = () => {
        if (!page.classList.contains('is-panel-open')) return;
        toggle(false);
        opener.focus({ preventScroll: true });
    };
    page.classList.add('has-score-bar');
    opener.addEventListener('click', () => { toggle(true); panel.querySelector('[data-panel-close]').focus({ preventScroll: true }); });
    page.querySelectorAll('[data-panel-close]').forEach(node => node.addEventListener('click', close));
    document.addEventListener('keydown', event => {
        // Hộp thoại đang mở trên phiếu thì Esc chỉ đóng hộp thoại đó.
        if (event.key === 'Escape' && !document.querySelector('.jd-dialog.open, dialog[open]')) close();
    }, true);
    small.addEventListener('change', event => { if (!event.matches) toggle(false); });
    // Laptop: phiếu luôn vừa phần màn hình còn lại, nên tổng điểm và nút Nộp phiếu thấy được cả khi chưa cuộn trang.
    let queued = false;
    const fit = () => {
        queued = false;
        if (small.matches) return;
        const top = Math.max(12, panel.getBoundingClientRect().top);
        panel.style.setProperty('--jd-panel-height', Math.max(360, window.innerHeight - top - 12) + 'px');
    };
    const queue = () => { if (!queued) { queued = true; requestAnimationFrame(fit); } };
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    fit();
    // Vừa gửi phiếu bị lỗi hoặc vừa mở lại phiếu: mở sẵn để chấm tiếp.
    if (small.matches && panel.hasAttribute('data-panel-autoopen')) toggle(true);
})();
