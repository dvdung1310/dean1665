(() => {
    const widget = document.querySelector('[data-assistant]');
    if (!widget) return;

    const panel = widget.querySelector('section');
    const toggle = widget.querySelector('[data-assistant-toggle]');
    const form = widget.querySelector('form');
    const field = form.elements.question;
    const send = form.querySelector('button');
    const log = widget.querySelector('[data-assistant-log]');
    const status = widget.querySelector('[data-assistant-status]');
    const suggestions = widget.querySelector('[data-assistant-suggestions]');
    const mode = widget.querySelector('[data-assistant-mode]');
    const storageKey = 'dean1665.assistant.history.v1';
    const maxStoredMessages = 50;
    const history = readHistory();
    let busy = false;

    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) {
            log.scrollTop = log.scrollHeight;
            widget.querySelector('[data-assistant-close]').focus();
        } else {
            toggle.focus();
        }
    }

    function append(message, isUser = false) {
        const bubble = document.createElement('p');
        bubble.className = 'submission-assistant__message';
        if (isUser) bubble.classList.add('submission-assistant__message--user');
        bubble.textContent = message;
        log.append(bubble);
        log.scrollTop = log.scrollHeight;
    }

    function readHistory() {
        try {
            const messages = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
            if (!Array.isArray(messages)) return [];
            return messages.filter(message => message
                && ['user', 'assistant'].includes(message.role)
                && typeof message.content === 'string'
                && message.content.length > 0
                && message.content.length <= 1600
            ).slice(-maxStoredMessages);
        } catch {
            return [];
        }
    }

    function saveHistory() {
        if (history.length > maxStoredMessages) {
            history.splice(0, history.length - maxStoredMessages);
        }
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(history));
        } catch {
            // The current page can continue chatting if browser storage is unavailable.
        }
    }

    history.forEach(({role, content}) => append(content, role === 'user'));
    suggestions.hidden = history.length > 0;

    function showTyping() {
        const bubble = document.createElement('p');
        bubble.className = 'submission-assistant__message submission-assistant__typing';
        bubble.setAttribute('aria-hidden', 'true');
        for (let index = 0; index < 3; index++) {
            bubble.append(document.createElement('span'));
        }
        log.append(bubble);
        log.scrollTop = log.scrollHeight;
        return bubble;
    }

    async function ask(value) {
        const question = value.trim();
        if (!question || busy) return;

        busy = true;
        send.disabled = true;
        suggestions.querySelectorAll('button').forEach(button => { button.disabled = true; });
        field.value = '';
        status.textContent = 'Đang trả lời…';
        append(question, true);
        const typing = showTyping();
        try {
            const response = await fetch(widget.dataset.endpoint, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value},
                body: JSON.stringify({question, history: history.slice(-6)}),
            });
            if (response.status === 429) throw new Error('Bạn đã gửi nhiều câu hỏi. Vui lòng thử lại sau một phút.');
            if (response.status === 419) throw new Error('Phiên đã hết hạn. Hãy tải lại trang rồi thử lại.');
            if (!response.ok) throw new Error('Chưa gửi được câu hỏi. Vui lòng thử lại.');

            const {answer, mode: replyMode} = await response.json();
            typing.remove();
            append(answer);
            history.push({role: 'user', content: question}, {role: 'assistant', content: answer});
            saveHistory();
            mode.textContent = replyMode === 'ai' ? 'Hỗ trợ bằng AI' : 'Hướng dẫn tự động';
            suggestions.hidden = true;
            status.textContent = '';
        } catch (error) {
            status.textContent = error instanceof TypeError ? 'Mất kết nối. Vui lòng thử lại.' : error.message;
            if (!field.value) field.value = question;
        } finally {
            typing.remove();
            busy = false;
            send.disabled = false;
            suggestions.querySelectorAll('button').forEach(button => { button.disabled = false; });
        }
    }

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    widget.querySelector('[data-assistant-close]').addEventListener('click', () => setOpen(false));
    widget.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !panel.hidden) setOpen(false);
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        ask(field.value);
    });
    suggestions.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (button) ask(button.textContent);
    });
})();
