/**
 * Ô nhập ngày sinh: gõ trực tiếp dd/mm/yyyy (tự chèn dấu /, nhận cả dán "12-3-2008", "2008-03-12", "12032008")
 * hoặc chọn trên lịch có chọn nhanh tháng/năm. Giá trị gửi lên server vẫn là Y-m-d qua input gốc (đổi thành hidden).
 * Áp dụng cho mọi input[type=date] có name chứa "birth_date", kể cả các dòng thành viên thêm sau.
 */
const MONTHS = ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'];
const WEEKDAYS = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
const SELECTOR = 'input[type="date"][name*="birth_date"]:not([data-birth-ready])';

const pad = value => String(value).padStart(2, '0');
const iso = date => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const display = date => `${pad(date.getDate())}/${pad(date.getMonth() + 1)}/${date.getFullYear()}`;
const fromIso = value => {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
    return match ? build(+match[3], +match[2], +match[1]) : null;
};
/** Ngày có thật (loại 31/02, 30/02…), trả về Date hoặc null. */
function build(day, month, year) {
    const date = new Date(year, month - 1, day);
    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day ? date : null;
}
/** Đọc chuỗi người dùng gõ/dán. Năm 2 chữ số được hiểu là 19xx/20xx theo năm hiện tại. */
function parse(text) {
    const value = text.trim();
    if (!value) return null;
    let match = /^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$/.exec(value);
    if (match) return build(+match[3], +match[2], +match[1]);
    match = /^(\d{1,2})[-/. ](\d{1,2})[-/. ](\d{2}|\d{4})$/.exec(value) || /^(\d{2})(\d{2})(\d{4})$/.exec(value);
    if (!match) return undefined;
    let year = +match[3];
    if (match[3].length === 2) year += year > new Date().getFullYear() % 100 ? 1900 : 2000;
    return build(+match[1], +match[2], year) || undefined;
}
const age = date => {
    const today = new Date();
    let years = today.getFullYear() - date.getFullYear();
    if (today.getMonth() < date.getMonth() || (today.getMonth() === date.getMonth() && today.getDate() < date.getDate())) years--;
    return years;
};

let openPicker = null;
document.addEventListener('mousedown', event => {
    if (openPicker && !openPicker.root.contains(event.target)) openPicker.close();
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && openPicker) {
        const picker = openPicker;
        picker.close();
        picker.text.focus();
    }
});

function enhance(original) {
    original.dataset.birthReady = '1';
    const min = fromIso(original.min) || new Date(1900, 0, 1);
    const max = fromIso(original.max) || new Date();
    const required = original.required;

    const root = document.createElement('span');
    root.className = 'birth-date';
    root.innerHTML = `
        <span class="birth-date__field">
            <input type="text" class="birth-date__text" inputmode="numeric" autocomplete="off" maxlength="10" placeholder="dd/mm/yyyy" aria-label="Ngày sinh (ngày/tháng/năm)">
            <button type="button" class="birth-date__toggle" aria-label="Chọn ngày trên lịch" aria-haspopup="dialog" aria-expanded="false"><i class="fa-regular fa-calendar"></i></button>
        </span>
        <small class="birth-date__hint" aria-live="polite"></small>
        <div class="birth-date__popup" role="dialog" aria-label="Chọn ngày sinh" hidden>
            <div class="birth-date__head">
                <button type="button" class="birth-date__nav" data-step="-1" aria-label="Tháng trước"><i class="fa-solid fa-chevron-left"></i></button>
                <select class="birth-date__month" aria-label="Tháng"></select>
                <select class="birth-date__year" aria-label="Năm"></select>
                <button type="button" class="birth-date__nav" data-step="1" aria-label="Tháng sau"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
            <div class="birth-date__weekdays">${WEEKDAYS.map(day => `<span>${day}</span>`).join('')}</div>
            <div class="birth-date__days" role="grid"></div>
            <div class="birth-date__foot"><button type="button" data-clear>Xóa</button><button type="button" data-close>Đóng</button></div>
        </div>`;
    original.after(root);
    original.type = 'hidden';
    original.required = false;
    // Input gốc nằm trong khối mới để các script tìm theo label/hàng vẫn thấy nó.
    root.prepend(original);

    const text = root.querySelector('.birth-date__text');
    const toggle = root.querySelector('.birth-date__toggle');
    const hint = root.querySelector('.birth-date__hint');
    const popup = root.querySelector('.birth-date__popup');
    const monthSelect = root.querySelector('.birth-date__month');
    const yearSelect = root.querySelector('.birth-date__year');
    const days = root.querySelector('.birth-date__days');
    text.required = required;

    MONTHS.forEach((label, index) => monthSelect.add(new Option(label, index)));
    for (let year = max.getFullYear(); year >= min.getFullYear(); year--) yearSelect.add(new Option(year, year));

    let selected = fromIso(original.value);
    // Chưa có ngày: mở lịch ở độ tuổi học sinh, sinh viên thường gặp.
    let view = selected ? new Date(selected) : new Date(Math.max(min, Math.min(max, new Date(max.getFullYear() - 16, 0, 1))));

    const setHint = (message, error = false) => {
        hint.textContent = message;
        hint.classList.toggle('is-error', error);
    };
    const clearOuterError = () => {
        const label = root.closest('label') || root.parentElement;
        label?.querySelector(':scope > .field-error')?.remove();
        text.removeAttribute('aria-invalid');
    };
    const commit = (date, { silent = false } = {}) => {
        selected = date;
        const value = date ? iso(date) : '';
        const changed = original.value !== value;
        original.value = value;
        text.setCustomValidity('');
        root.classList.remove('is-invalid');
        if (date) {
            text.value = display(date);
            setHint(`${age(date)} tuổi`);
            clearOuterError();
        } else {
            setHint('');
        }
        if (changed && !silent) {
            original.dispatchEvent(new Event('input', { bubbles: true }));
            original.dispatchEvent(new Event('change', { bubbles: true }));
        }
    };
    const fail = message => {
        selected = null;
        if (original.value) {
            original.value = '';
            original.dispatchEvent(new Event('change', { bubbles: true }));
        }
        text.setCustomValidity(message);
        root.classList.add('is-invalid');
        setHint(message, true);
    };
    const readText = () => {
        const raw = text.value.trim();
        if (!raw) return commit(null);
        const date = parse(raw);
        if (!date) return fail('Ngày sinh không hợp lệ, nhập theo dạng ngày/tháng/năm (VD: 05/09/2008).');
        if (date > max) return fail(`Ngày sinh phải trước ngày ${display(new Date(max.getTime() + 86400000))}.`);
        if (date < min) return fail(`Ngày sinh phải từ ngày ${display(min)} trở đi.`);
        commit(date);
    };

    const render = () => {
        const year = view.getFullYear(), month = view.getMonth();
        monthSelect.value = month;
        yearSelect.value = year;
        const first = new Date(year, month, 1);
        const offset = (first.getDay() + 6) % 7;
        const total = new Date(year, month + 1, 0).getDate();
        const today = iso(new Date());
        const cells = [];
        for (let i = 0; i < offset; i++) cells.push('<span></span>');
        for (let day = 1; day <= total; day++) {
            const date = new Date(year, month, day);
            const key = iso(date);
            const classes = ['birth-date__day'];
            if (selected && key === iso(selected)) classes.push('is-selected');
            if (key === today) classes.push('is-today');
            const disabled = date > max || date < min;
            cells.push(`<button type="button" class="${classes.join(' ')}" data-date="${key}" ${disabled ? 'disabled' : ''} tabindex="-1">${day}</button>`);
        }
        days.innerHTML = cells.join('');
        const prev = new Date(year, month, 0), next = new Date(year, month + 1, 1);
        popup.querySelector('[data-step="-1"]').disabled = prev < min;
        popup.querySelector('[data-step="1"]').disabled = next > max;
        const focus = days.querySelector('.is-selected') || days.querySelector('button:not([disabled])');
        if (focus) focus.tabIndex = 0;
    };
    const moveFocus = (current, delta) => {
        const date = fromIso(current.dataset.date);
        date.setDate(date.getDate() + delta);
        if (date > max || date < min) return;
        if (date.getMonth() !== view.getMonth() || date.getFullYear() !== view.getFullYear()) {
            view = new Date(date.getFullYear(), date.getMonth(), 1);
            render();
        }
        days.querySelector(`[data-date="${iso(date)}"]`)?.focus();
    };

    const picker = {
        root, text,
        open() {
            if (openPicker && openPicker !== picker) openPicker.close();
            if (selected) view = new Date(selected.getFullYear(), selected.getMonth(), 1);
            render();
            popup.hidden = false;
            root.classList.add('is-open');
            toggle.setAttribute('aria-expanded', 'true');
            openPicker = picker;
            // Lịch bật lên phía trên khi phía dưới không đủ chỗ.
            popup.classList.remove('is-above');
            const rect = popup.getBoundingClientRect();
            if (rect.bottom > window.innerHeight && rect.height < root.getBoundingClientRect().top) popup.classList.add('is-above');
        },
        close() {
            popup.hidden = true;
            root.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            if (openPicker === picker) openPicker = null;
        },
    };

    text.addEventListener('input', event => {
        // Tự chèn dấu / khi gõ số liền: 05092008 -> 05/09/2008 (không can thiệp khi đang xóa).
        if (event.inputType?.startsWith('delete')) return;
        const digits = text.value.replace(/\D/g, '');
        // Chỉ định dạng lại khi người dùng gõ số liền (hoặc theo đúng khuôn dd/mm/); gõ tay "5/9/2008" thì để nguyên.
        if (/^(\d{2}\/){0,2}\d*$/.test(text.value) && digits.length <= 8) {
            let formatted = digits.slice(0, 2);
            if (digits.length >= 2) formatted += '/' + digits.slice(2, 4);
            if (digits.length >= 4) formatted += '/' + digits.slice(4, 8);
            text.value = formatted;
        }
        root.classList.remove('is-invalid');
        text.setCustomValidity('');
        if (text.value.length === 10) readText(); else setHint('');
    });
    text.addEventListener('blur', readText);
    text.addEventListener('keydown', event => {
        if (event.key === 'ArrowDown' && event.altKey) { event.preventDefault(); picker.open(); }
        if (event.key === 'Enter' && text.value) { readText(); }
    });
    toggle.addEventListener('click', () => {
        if (!popup.hidden) return picker.close();
        readText();
        picker.open();
        (days.querySelector('[tabindex="0"]'))?.focus();
    });
    monthSelect.addEventListener('change', () => { view = new Date(+yearSelect.value, +monthSelect.value, 1); render(); });
    yearSelect.addEventListener('change', () => { view = new Date(+yearSelect.value, +monthSelect.value, 1); render(); });
    popup.addEventListener('click', event => {
        const nav = event.target.closest('[data-step]');
        if (nav) { view = new Date(view.getFullYear(), view.getMonth() + Number(nav.dataset.step), 1); render(); return; }
        const day = event.target.closest('[data-date]');
        if (day) { commit(fromIso(day.dataset.date)); picker.close(); text.focus(); return; }
        if (event.target.closest('[data-clear]')) { text.value = ''; commit(null); picker.close(); text.focus(); return; }
        if (event.target.closest('[data-close]')) { picker.close(); text.focus(); }
    });
    days.addEventListener('keydown', event => {
        const current = event.target.closest('[data-date]');
        if (!current) return;
        const moves = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
        if (moves[event.key]) { event.preventDefault(); moveFocus(current, moves[event.key]); }
    });
    // Nhấn vào vùng trống trong lịch (nằm trong <label>) không được làm label chuyển focus về ô nhập.
    popup.addEventListener('mousedown', event => { if (!event.target.closest('button,select')) event.preventDefault(); });
    root.addEventListener('click', event => { if (popup.contains(event.target) || event.target.closest('.birth-date__toggle')) event.preventDefault(); });

    if (selected) commit(selected, { silent: true });
}

const scan = scope => scope.querySelectorAll?.(SELECTOR).forEach(enhance);
const start = () => {
    scan(document);
    new MutationObserver(mutations => mutations.forEach(mutation => mutation.addedNodes.forEach(node => {
        if (node.nodeType !== 1) return;
        if (node.matches(SELECTOR)) enhance(node); else scan(node);
    }))).observe(document.body, { childList: true, subtree: true });
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
