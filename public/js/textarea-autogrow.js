/**
 * Ô nhập [data-autogrow] tự cao lên theo nội dung; thuộc tính rows là chiều cao tối thiểu.
 */
(() => {
    const fit = field => {
        if (!field.offsetParent) return; // Đang ẩn (bước khác) thì chưa đo được.
        field.style.height = 'auto';
        field.style.height = `${field.scrollHeight + field.offsetHeight - field.clientHeight}px`;
    };
    document.querySelectorAll('textarea[data-autogrow]').forEach(field => {
        field.style.overflowY = 'hidden';
        field.style.resize = 'none';
        field.addEventListener('input', () => fit(field));
        // Đo lại khi bề rộng đổi, gồm cả lúc bước chứa ô này vừa hiện ra.
        let width = 0;
        new ResizeObserver(() => {
            if (field.offsetWidth === width) return;
            width = field.offsetWidth;
            requestAnimationFrame(() => fit(field));
        }).observe(field);
        fit(field);
    });
    document.fonts?.ready.then(() => document.querySelectorAll('textarea[data-autogrow]').forEach(fit));
})();
