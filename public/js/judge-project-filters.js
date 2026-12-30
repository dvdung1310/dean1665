(() => {
    const filters = document.querySelector('[data-judge-filters]');
    if (!filters) return;

    const list = document.querySelector('[data-judge-project-list]');
    const cards = Array.from(list.querySelectorAll('[data-judge-project]'));
    const empty = document.querySelector('[data-judge-filter-empty]');
    const search = filters.querySelector('[data-judge-search]');
    const category = filters.querySelector('[data-judge-category]');
    const audience = filters.querySelector('[data-judge-audience]');
    const sort = filters.querySelector('[data-judge-sort]');
    const count = filters.querySelector('[data-judge-filter-count]');
    const reset = filters.querySelector('[data-judge-filter-reset]');
    const tabs = [...filters.querySelectorAll('[data-judge-status]')];
    const collator = new Intl.Collator('vi', { numeric: true });
    const normalize = value => value.toLocaleLowerCase('vi').normalize('NFD')
        .replace(/\p{M}/gu, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, ' ').trim();
    const indexed = cards.map(card => ({
        card, search: normalize(card.dataset.search), title: card.dataset.title, date: card.dataset.submitted,
        score: card.dataset.score === '' ? null : Number(card.dataset.score),
    }));
    const scoreSort = document.querySelector('[data-judge-score-sort]');
    let status = '';
    let lastSort = null;

    function restore() {
        const params = new URLSearchParams(location.search);
        search.value = (params.get('q') || '').slice(0, 120);
        category.value = params.get('linh-vuc') || '';
        audience.value = params.get('doi-tuong') || '';
        sort.value = params.get('sap-xep') || '';
        const savedStatus = params.get('trang-thai');
        status = tabs.some(tab => tab.dataset.judgeStatus === savedStatus) ? savedStatus : '';
    }

    function updateUrl() {
        const url = new URL(location.href);
        const values = {'q': search.value.trim(), 'linh-vuc': category.value, 'doi-tuong': audience.value, 'trang-thai': status, 'sap-xep': sort.value};
        for (const [key, value] of Object.entries(values)) {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        history.replaceState(history.state, '', url);
    }

    function apply() {
        const words = normalize(search.value).split(' ').filter(Boolean);
        let matches = 0;
        for (const entry of indexed) {
            const {card} = entry;
            const visible = words.every(word => entry.search.includes(word))
                && (!category.value || card.dataset.category === category.value)
                && (!audience.value || card.dataset.audience === audience.value)
                && (!status || card.dataset.scoreStatus.split(' ').includes(status));
            card.hidden = !visible;
            if (visible) matches++;
        }

        if (lastSort !== sort.value) {
            // Luôn giữ dự án chưa chấm ở trên, đã chấm ở dưới; tiêu chí phụ theo lựa chọn sắp xếp.
            const pendingFirst = (a, b) => Number(a.score !== null) - Number(b.score !== null);
            const byDateDesc = (a, b) => (b.date || '').localeCompare(a.date || '');
            const comparators = {
                '': (a, b) => (a.score !== null && b.score !== null && a.score !== b.score) ? b.score - a.score : byDateDesc(a, b),
                'score-desc': (a, b) => (a.score !== null && b.score !== null && a.score !== b.score) ? b.score - a.score : byDateDesc(a, b),
                'score-asc': (a, b) => (a.score !== null && b.score !== null && a.score !== b.score) ? a.score - b.score : byDateDesc(a, b),
                'newest': byDateDesc,
                'oldest': (a, b) => (a.date || '9999').localeCompare(b.date || '9999'),
                'name': (a, b) => collator.compare(a.title, b.title),
            };
            const secondary = comparators[sort.value] || comparators[''];
            const ordered = indexed.slice().sort((a, b) => pendingFirst(a, b) || secondary(a, b));
            list.append(...ordered.map(entry => entry.card));
            lastSort = sort.value;
        }

        let position = 0;
        for (const row of list.querySelectorAll('[data-judge-project]')) {
            if (row.hidden) continue;
            const cell = row.querySelector('[data-judge-index]');
            if (cell) cell.textContent = String(++position);
        }
        if (scoreSort) {
            const icon = scoreSort.querySelector('i');
            icon.className = 'fa-solid ' + (sort.value === 'score-asc' ? 'fa-sort-up' : (sort.value === 'score-desc' || sort.value === '' ? 'fa-sort-down' : 'fa-sort'));
        }

        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.judgeStatus === status)));
        count.textContent = `Hiển thị ${matches}/${cards.length} dự án`;
        empty.hidden = matches > 0;
        reset.disabled = !(search.value || category.value || audience.value || status || sort.value);
    }

    function refresh() {
        apply();
        updateUrl();
    }

    search.addEventListener('input', refresh);
    category.addEventListener('change', refresh);
    audience.addEventListener('change', refresh);
    sort.addEventListener('change', refresh);
    tabs.forEach(tab => tab.addEventListener('click', () => {
        status = tab.dataset.judgeStatus;
        refresh();
    }));
    scoreSort?.addEventListener('click', () => {
        sort.value = sort.value === 'score-desc' || sort.value === '' ? 'score-asc' : 'score-desc';
        refresh();
    });
    list.addEventListener('click', event => {
        if (event.target.closest('a, button')) return;
        const row = event.target.closest('[data-judge-project]');
        if (row?.dataset.href) location.href = row.dataset.href;
    });
    reset.addEventListener('click', () => {
        search.value = category.value = audience.value = sort.value = status = '';
        refresh();
        search.focus();
    });
    restore();
    apply();

    // Trên điện thoại các ô lọc được gập lại (CSS); đang lọc dở thì mở sẵn.
    const toggle = filters.querySelector('[data-judge-filter-toggle]');
    const collapse = closed => {
        filters.classList.toggle('is-collapsed', closed);
        toggle.setAttribute('aria-expanded', String(!closed));
        toggle.querySelector('i').className = 'fa-solid ' + (closed ? 'fa-chevron-down' : 'fa-chevron-up');
    };
    toggle.addEventListener('click', () => collapse(!filters.classList.contains('is-collapsed')));
    collapse(!(category.value || audience.value || sort.value));
})();
