(() => {
    const panel = document.querySelector('[data-judge-analysis]');
    if (!panel) return;

    const summary = panel.querySelector('[data-analysis-summary]');
    const review = panel.querySelector('[data-analysis-review]');
    const criterion = panel.querySelector('[data-analysis-criterion]');
    const status = panel.querySelector('[data-analysis-status]');
    const overview = panel.querySelector('[data-analysis-overview]');
    const reviewResult = panel.querySelector('[data-analysis-review-result]');
    const dialog = panel.querySelector('[data-analysis-dialog]');
    const sources = panel.querySelector('[data-analysis-sources]');
    const list = panel.querySelector('[data-analysis-sources-list]');
    const completed = new Map();
    const buttons = [summary, review].filter(Boolean);
    let busy = false;

    function renderAnalysis(target, analysis) {
        const labelPattern = /^\s*(?:[-•]\s*|\d+[.)]\s*)?(?:\*\*)?(Vấn đề|Giải pháp|Mức độ phù hợp với lĩnh vực|Minh chứng tìm thấy|Điều chưa rõ|Câu hỏi phản biện)(?:\*\*)?\s*[:：](?:\*\*)?/iu;
        target.replaceChildren();
        analysis.split(/\r?\n/).forEach((line, index) => {
            if (index) target.append('\n');
            const match = line.match(labelPattern);
            if (!match) {
                target.append(line);
                return;
            }
            const label = document.createElement('strong');
            label.textContent = match[1] + ':';
            target.append(label, line.slice(match[0].length));
        });
    }

    function showSources(files) {
        list.replaceChildren();
        for (const file of files) {
            const item = document.createElement('li');
            item.textContent = file.included
                ? `${file.reference} · ${file.name}`
                : `${file.name} · Bỏ qua: ${file.reason}`;
            list.append(item);
        }
        const included = files.filter(file => file.included).length;
        panel.querySelector('[data-analysis-sources-label]').textContent = `Tệp dùng để phân tích (${included}/${files.length})`;
        sources.hidden = false;
    }

    async function analyze(key, data, target) {
        if (busy) return;
        busy = true;
        buttons.forEach(button => { button.disabled = true; });
        if (criterion) criterion.disabled = true;
        status.classList.add('is-loading');
        status.textContent = 'Đang đọc hồ sơ và phân tích…';
        target.hidden = true;
        try {
            let result = completed.get(key);
            if (!result) {
                const response = await fetch(panel.dataset.url, {
                    method: 'POST',
                    headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': panel.dataset.token},
                    body: JSON.stringify(data),
                });
                if (response.status === 429) throw new Error('Bạn đã gửi nhiều lượt phân tích. Vui lòng thử lại sau một phút.');
                if ([403, 419].includes(response.status)) throw new Error('Bạn không còn quyền truy cập hồ sơ hoặc phiên đã hết hạn. Hãy tải lại trang.');
                result = await response.json();
                if (!response.ok) throw new Error(response.status === 503 ? result.message : 'Không thể phân tích hồ sơ.');
                completed.set(key, result);
            }
            renderAnalysis(target, result.analysis);
            target.hidden = false;
            if (target === overview) summary.hidden = true;
            showSources(result.sources);
            status.textContent = '';
        } catch (error) {
            status.textContent = error instanceof TypeError ? 'Mất kết nối. Vui lòng thử lại.' : error.message;
        } finally {
            status.classList.remove('is-loading');
            buttons.forEach(button => { button.disabled = false; });
            if (criterion) criterion.disabled = false;
            busy = false;
        }
    }

    panel.querySelector('[data-analysis-open]').addEventListener('click', () => dialog.showModal());
    panel.querySelector('[data-analysis-close]').addEventListener('click', () => dialog.close());
    summary.addEventListener('click', () => analyze('summary', {}, overview));
    criterion?.addEventListener('change', () => { reviewResult.hidden = true; });
    review?.addEventListener('click', () => {
        const selected = criterion.selectedOptions[0];
        if (selected) analyze(`${selected.dataset.round}:${selected.value}`, {
            round_id: Number(selected.dataset.round), criterion_id: selected.value,
        }, reviewResult);
    });
})();
