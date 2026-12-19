/**
 * Thanh thu phóng theo % cho PDF và ảnh đang xem.
 * 100% = vừa khung. PDF mở với view=FitH nên đổi bề rộng iframe là trang phóng theo, không phải tải lại tệp.
 */
window.createMediaZoom = (bar, box) => {
    const STEPS = [25, 50, 75, 100, 125, 150, 200, 300, 400];
    let viewer = null, type = '', percent = 100;

    const button = (icon, label, run) => {
        const node = document.createElement('button');
        node.type = 'button';
        node.title = label;
        node.setAttribute('aria-label', label);
        node.innerHTML = '<i class="fa-solid ' + icon + '" aria-hidden="true"></i>';
        node.addEventListener('click', run);
        return node;
    };
    const select = document.createElement('select');
    select.setAttribute('aria-label', 'Mức thu phóng');
    STEPS.forEach(step => select.add(new Option(step + '%', step)));
    select.addEventListener('change', () => apply(Number(select.value)));
    const out = button('fa-minus', 'Thu nhỏ', () => apply([...STEPS].reverse().find(step => step < percent) ?? percent));
    const into = button('fa-plus', 'Phóng to', () => apply(STEPS.find(step => step > percent) ?? percent));
    const fit = button('fa-rotate-left', 'Về 100% (vừa khung)', () => apply(100));
    bar.replaceChildren(out, select, into, fit);

    const set = (name, value) => value === null ? viewer.style.removeProperty(name) : viewer.style.setProperty(name, value, 'important');

    function apply(next) {
        if (!viewer) return;
        // Giữ nguyên điểm đang xem ở giữa khung sau khi đổi mức.
        const x = (box.scrollLeft + box.clientWidth / 2) / Math.max(box.scrollWidth, 1);
        const y = (box.scrollTop + box.clientHeight / 2) / Math.max(box.scrollHeight, 1);
        percent = next;
        ['width', 'height', 'max-width', 'max-height'].forEach(name => set(name, null));
        box.classList.toggle('is-zoomed', percent !== 100);
        if (percent !== 100) {
            if (type === 'pdf') {
                set('width', percent + '%');
            } else {
                box.classList.remove('is-zoomed');
                const width = viewer.getBoundingClientRect().width;
                box.classList.add('is-zoomed');
                set('width', width * percent / 100 + 'px');
                set('height', 'auto');
                set('max-height', 'none');
            }
            set('max-width', 'none');
        }
        box.scrollLeft = x * box.scrollWidth - box.clientWidth / 2;
        box.scrollTop = y * box.scrollHeight - box.clientHeight / 2;
        select.value = String(percent);
        out.disabled = percent === STEPS[0];
        into.disabled = percent === STEPS[STEPS.length - 1];
        fit.disabled = percent === 100;
    }

    return {
        /** Gắn vào tệp vừa mở; video không có thu phóng nên ẩn thanh. */
        attach(node, kind) {
            viewer = kind === 'pdf' || kind === 'image' ? node : null;
            type = kind;
            bar.hidden = !viewer;
            box.classList.remove('is-zoomed');
            apply(100);
        },
    };
};
