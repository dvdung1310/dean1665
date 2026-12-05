(() => {
    const modal = document.querySelector('.admin-media-preview');
    if (!modal) return;

    const content = modal.querySelector('[data-project-preview-content]');
    const title = modal.querySelector('[data-project-preview-title]');
    const closeButton = modal.querySelector('header [data-close-project-preview]');
    const navigation = modal.querySelector('[data-preview-navigation]');
    const position = navigation.querySelector('[data-preview-position]');
    const mediaTags = new Map([['image', 'img'], ['video', 'video'], ['pdf', 'iframe']]);
    const previews = Array.from(document.querySelectorAll('[data-project-preview]'))
        .filter(button => button.dataset.previewUrl && mediaTags.has(button.dataset.previewType));
    const gallery = previews.filter(button => ['image', 'pdf'].includes(button.dataset.previewType));
    let opener;
    let currentIndex = -1;

    function close() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        delete modal.dataset.mediaType;
        content.replaceChildren();
        document.body.classList.remove('project-preview-open');
        currentIndex = -1;
        opener?.focus();
    }

    function showMedia(button) {
        const { previewType, previewName, previewUrl } = button.dataset;
        const media = document.createElement(mediaTags.get(previewType));
        media.src = previewUrl;
        if (previewType === 'image') media.alt = previewName;
        if (previewType === 'pdf') media.title = previewName;
        if (previewType === 'video') {
            media.controls = true;
            media.playsInline = true;
            media.preload = 'metadata';
        }

        currentIndex = gallery.indexOf(button);
        navigation.hidden = currentIndex < 0 || gallery.length < 2;
        position.textContent = navigation.hidden ? '' : `${currentIndex + 1} / ${gallery.length}`;
        title.textContent = previewName;
        title.title = previewName;
        modal.dataset.mediaType = previewType;
        content.replaceChildren(media);
    }

    function move(direction) {
        if (navigation.hidden || currentIndex < 0) return;
        const nextIndex = (currentIndex + direction + gallery.length) % gallery.length;
        showMedia(gallery[nextIndex]);
    }

    previews.forEach(button => {
        button.addEventListener('click', () => {
            opener = button;
            showMedia(button);
            modal.classList.add('open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('project-preview-open');
            closeButton.focus();
        });
    });

    navigation.querySelector('[data-preview-previous]').addEventListener('click', () => move(-1));
    navigation.querySelector('[data-preview-next]').addEventListener('click', () => move(1));
    modal.querySelectorAll('[data-close-project-preview]').forEach(button => button.addEventListener('click', close));
    document.addEventListener('keydown', event => {
        if (!modal.classList.contains('open')) return;
        if (event.key === 'Escape') close();
        if (!navigation.hidden && !event.altKey && !event.ctrlKey && !event.metaKey
            && (event.key === 'ArrowLeft' || event.key === 'ArrowRight')) {
            event.preventDefault();
            move(event.key === 'ArrowLeft' ? -1 : 1);
        }
    });
})();
