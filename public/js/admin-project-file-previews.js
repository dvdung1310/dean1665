document.querySelectorAll('[data-admin-file-picker]').forEach(input => {
    const gallery = input.closest('section').querySelector('[data-admin-gallery]');
    let urls = [];

    function render() {
        urls.forEach(url => URL.revokeObjectURL(url));
        urls = [];
        gallery.querySelectorAll('[data-pending-file]').forEach(card => card.remove());

        Array.from(input.files).forEach((file, index) => {
            const card = document.createElement('figure');
            card.dataset.pendingFile = '';
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.alt = file.name;
                urls.push(img.src);
                card.append(img);
            } else {
                const visual = document.createElement('div');
                visual.className = 'edit-file-visual';
                const icon = document.createElement('i');
                const type = file.type === 'application/pdf' ? 'fa-file-pdf'
                    : file.type.startsWith('video/') ? 'fa-file-video'
                    : /\.docx?$/i.test(file.name) ? 'fa-file-word' : 'fa-file';
                icon.className = 'fa-regular ' + type;
                icon.setAttribute('aria-hidden', 'true');
                visual.append(icon);
                card.append(visual);
            }

            const caption = document.createElement('figcaption');
            caption.textContent = file.name;
            caption.title = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'edit-image-action';
            remove.title = 'Bỏ tệp mới';
            remove.setAttribute('aria-label', 'Bỏ ' + file.name);
            const icon = document.createElement('i');
            icon.className = 'fa-regular fa-trash-can';
            icon.setAttribute('aria-hidden', 'true');
            remove.append(icon);
            remove.addEventListener('click', () => {
                const remaining = new DataTransfer();
                Array.from(input.files).forEach((item, position) => {
                    if (position !== index) remaining.items.add(item);
                });
                input.files = remaining.files;
                render();
            });
            card.append(caption, remove);
            gallery.append(card);
        });
    }

    input.addEventListener('change', render);
});
