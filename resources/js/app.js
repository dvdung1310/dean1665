import './bootstrap';

document.querySelector('.admin-toggle')?.addEventListener('click', () => document.querySelector('.admin-side')?.classList.toggle('open'));
const mobileMenuButton = document.querySelector('.store-nav .menu-toggle');
const mobileMenu = document.querySelector('.store-nav .nav-links');

if (mobileMenuButton && mobileMenu) {
    const setMobileMenu = open => {
        mobileMenu.classList.toggle('open', open);
        mobileMenuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        mobileMenuButton.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
        mobileMenuButton.querySelector('i')?.classList.toggle('fa-bars', !open);
        mobileMenuButton.querySelector('i')?.classList.toggle('fa-xmark', open);
        document.body.classList.toggle('mobile-menu-open', open);
    };      

    mobileMenuButton.addEventListener('click', event => {
        event.stopPropagation();
        setMobileMenu(!mobileMenu.classList.contains('open'));
    });
    mobileMenu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setMobileMenu(false)));
    document.addEventListener('click', event => {
        if (mobileMenu.classList.contains('open') && !event.target.closest('.store-nav')) setMobileMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') setMobileMenu(false);
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) setMobileMenu(false);
    });
}
document.querySelector('.dropdown-toggle')?.addEventListener('click', event => { if (window.innerWidth <= 900) event.currentTarget.closest('.nav-dropdown')?.classList.toggle('open'); });
const galleryImage = document.querySelector('#mainImage');
const galleryThumbs = [...document.querySelectorAll('.thumbs [data-image]')];

if (galleryImage && galleryThumbs.length) {
    const setActiveThumb = activeButton => {
        galleryThumbs.forEach(button => {
            const active = button === activeButton;
            button.classList.toggle('active', active);
            button.setAttribute('aria-current', active ? 'true' : 'false');
        });
    };

    const initialThumb = galleryThumbs.find(button => button.dataset.image === galleryImage.getAttribute('src')) || galleryThumbs[0];
    setActiveThumb(initialThumb);

    galleryThumbs.forEach(button => button.addEventListener('click', () => {
        galleryImage.src = button.dataset.image;
        setActiveThumb(button);
    }));
}

const latestProductsSection = document.querySelector('.latest-products-section');
const homeNewsSection = document.querySelector('.home-news');
if (latestProductsSection && homeNewsSection) homeNewsSection.before(latestProductsSection);

document.querySelectorAll('.market-section .market-heading > a').forEach(link => {
    link.innerHTML = 'Xem tất cả <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
});

const slugSource = document.querySelector('[data-slug-source]');
const slugTarget = document.querySelector('[data-slug-target]');

// Handle news megamenu hover
document.querySelectorAll('.nav-dropdown').forEach(dropdown => {
    const megamenu = dropdown.querySelector('.nav-megamenu');
    if (!megamenu) return;

    let hideTimer = null;

    const showMenu = () => {
        clearTimeout(hideTimer);
        const rect = dropdown.getBoundingClientRect();
        megamenu.style.display = 'grid';
        megamenu.style.top = (rect.bottom + window.scrollY) + 'px';
        megamenu.style.left = rect.left + 'px';
    };

    const hideMenu = () => {
        hideTimer = setTimeout(() => {
            megamenu.style.display = 'none';
        }, 100);
    };

    dropdown.addEventListener('mouseenter', showMenu);
    dropdown.addEventListener('mouseleave', hideMenu);
    megamenu.addEventListener('mouseenter', () => clearTimeout(hideTimer));
    megamenu.addEventListener('mouseleave', hideMenu);
});

if (slugSource && slugTarget) {
    const slugify = value => value
        .trim()
        .toLowerCase()
        .replace(/[đĐ]/g, 'd')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    let isManuallyEdited = slugTarget.dataset.hasSavedSlug === 'true' || slugTarget.value.trim() !== '';

    slugSource.addEventListener('input', () => {
        if (!isManuallyEdited) slugTarget.value = slugify(slugSource.value);
    });
    slugTarget.addEventListener('input', () => {
        isManuallyEdited = slugTarget.value.trim() !== '';
        if (!isManuallyEdited) slugTarget.value = slugify(slugSource.value);
    });

    if (!isManuallyEdited) slugTarget.value = slugify(slugSource.value);
}

const richTextEditor = document.querySelector('#post-content, #product-description');
if (richTextEditor) {
    Promise.all([import('ckeditor5'), import('ckeditor5/ckeditor5.css')]).then(([editor]) => {
        const { ClassicEditor, Essentials, Paragraph, Heading, Bold, Italic, Underline, Link, List, BlockQuote, Table, TableToolbar, TableColumnResize, TableProperties, TableCellProperties, Alignment, Font, Indent, IndentBlock, Style, Image, ImageCaption, ImageStyle, ImageToolbar, ImageInsertViaUrl, ImageUpload, ImageResize } = editor;
        return ClassicEditor.create(richTextEditor, {
            licenseKey: 'GPL',
            plugins: [Essentials, Paragraph, Heading, Bold, Italic, Underline, Link, List, BlockQuote, Table, TableToolbar, TableColumnResize, TableProperties, TableCellProperties, Alignment, Font, Indent, IndentBlock, Style, Image, ImageCaption, ImageStyle, ImageToolbar, ImageInsertViaUrl, ImageUpload, ImageResize],
            toolbar: {
                items: ['undo','redo','|','heading','fontSize','style','|','bold','italic','underline','fontColor','fontBackgroundColor','|','alignment','outdent','indent','bulletedList','numberedList','|','link','insertTable','uploadImage','insertImageViaUrl','blockQuote'],
                shouldNotGroupWhenFull: false
            },
            fontSize: {
                options: [12, 14, 'default', 18, 20, 24, 28, 32],
                supportAllValues: false
            },
            style: {
                definitions: [
                    { name: 'Giãn dòng gọn', element: 'p', classes: ['line-spacing-compact'] },
                    { name: 'Giãn dòng 1.5', element: 'p', classes: ['line-spacing-relaxed'] },
                    { name: 'Giãn dòng 2.0', element: 'p', classes: ['line-spacing-loose'] }
                ]
            },
            table: { contentToolbar: ['tableColumn','tableRow','mergeTableCells','tableProperties','tableCellProperties'] },
            image: {
                resizeUnit: '%',
                resizeOptions: [
                    { name: 'resizeImage:original', value: null, label: 'Kích thước gốc' },
                    { name: 'resizeImage:75', value: '75', label: '75%' },
                    { name: 'resizeImage:50', value: '50', label: '50%' },
                    { name: 'resizeImage:25', value: '25', label: '25%' }
                ],
                toolbar: ['imageTextAlternative','toggleImageCaption','imageStyle:alignBlockLeft','imageStyle:alignCenter','imageStyle:alignBlockRight','|','resizeImage']
            },
            link: { addTargetToExternalLinks: true },
            placeholder: 'Nhập nội dung bài viết...'
        }).then(editorInstance => {
            editorInstance.plugins.get('FileRepository').createUploadAdapter = loader => new LaravelMediaUploadAdapter(loader, richTextEditor.dataset.uploadUrl);
            let addingAlt=false;
            editorInstance.model.document.on('change:data',()=>{
                if(addingAlt)return;
                const images=[];
                for(const value of editorInstance.model.createRangeIn(editorInstance.model.document.getRoot()).getWalker({ignoreElementEnd:true})){
                    if((value.item.name==='imageBlock'||value.item.name==='imageInline')&&!value.item.getAttribute('alt'))images.push(value.item);
                }
                if(images.length){addingAlt=true;editorInstance.model.change(writer=>images.forEach(image=>writer.setAttribute('alt','Hình ảnh nông sản Việt Nam',image)));addingAlt=false;}
            });
            return editorInstance;
        });
    }).catch(error => console.error('Không thể khởi tạo CKEditor:', error));
}

class LaravelMediaUploadAdapter {
    constructor(loader, url) { this.loader=loader; this.url=url; this.controller=new AbortController(); }
    upload() {
        return this.loader.file.then(file => {
            const data=new FormData(); data.append('upload',file);
            return fetch(this.url,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content,'Accept':'application/json'},body:data,signal:this.controller.signal})
                .then(async response => { const json=await response.json(); if(!response.ok) throw new Error(json.message || 'Không thể tải ảnh lên.'); return {default:json.url}; });
        });
    }
    abort() { this.controller.abort(); }
}

const mediaModal=document.querySelector('#media-modal');
if(mediaModal){
    const hidden=document.querySelector('#featured-image-id'), preview=document.querySelector('#featured-preview'), confirm=document.querySelector('#confirm-featured'), selectedName=document.querySelector('#selected-media-name'), upload=document.querySelector('#featured-upload'), progress=document.querySelector('#upload-progress');
    let selected={id:hidden.value,url:preview.querySelector('img')?.src || '',name:selectedName.textContent};
    const open=()=>{mediaModal.classList.add('open');mediaModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open')};
    const close=()=>{mediaModal.classList.remove('open');mediaModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};
    document.querySelector('.media-modal-open')?.addEventListener('click',open);
    mediaModal.querySelectorAll('[data-close-media]').forEach(button=>button.addEventListener('click',close));
    mediaModal.querySelectorAll('[data-media-tab]').forEach(button=>button.addEventListener('click',()=>{mediaModal.querySelectorAll('[data-media-tab]').forEach(x=>x.classList.remove('active'));mediaModal.querySelectorAll('[data-media-pane]').forEach(x=>x.classList.remove('active'));button.classList.add('active');mediaModal.querySelector(`[data-media-pane="${button.dataset.mediaTab}"]`).classList.add('active')}));
    const selectItem=item=>{mediaModal.querySelectorAll('.modal-media-item').forEach(x=>x.classList.remove('selected'));item.classList.add('selected');selected={id:item.dataset.mediaId,url:item.dataset.mediaUrl,name:item.dataset.mediaName};selectedName.textContent=selected.name;confirm.disabled=false};
    mediaModal.addEventListener('click',event=>{const item=event.target.closest('.modal-media-item');if(item)selectItem(item)});
    confirm.addEventListener('click',()=>{hidden.value=selected.id;preview.innerHTML=`<img src="${selected.url}" alt="${selected.name}">`;preview.classList.add('has-image');document.querySelector('#remove-featured').hidden=false;close()});
    document.querySelector('#remove-featured')?.addEventListener('click',event=>{hidden.value='';selected={id:'',url:'',name:'Chưa chọn ảnh'};preview.innerHTML='<span>Chưa có ảnh đại diện</span>';preview.classList.remove('has-image');event.currentTarget.hidden=true});
    const uploadFile=file=>{if(!file)return;progress.hidden=false;const data=new FormData();data.append('upload',file);fetch(mediaModal.dataset.uploadUrl,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data}).then(async response=>{const json=await response.json();if(!response.ok)throw new Error(json.message||'Tải ảnh thất bại');return json}).then(json=>{const item=document.createElement('button');item.type='button';item.className='modal-media-item';item.dataset.mediaId=json.media.id;item.dataset.mediaUrl=json.media.url;item.dataset.mediaName=json.media.name;item.innerHTML=`<img src="${json.media.url}" alt="${json.media.alt_text||''}" loading="lazy"><span>${json.media.name}</span>`;document.querySelector('#modal-media-grid').prepend(item);selectItem(item);mediaModal.querySelector('[data-media-tab="library"]').click()}).catch(error=>alert(error.message)).finally(()=>{progress.hidden=true;upload.value=''})};
    upload.addEventListener('change',()=>uploadFile(upload.files[0]));
    const dropbox=mediaModal.querySelector('.wp-upload-box'); ['dragenter','dragover'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.add('dragging')})); ['dragleave','drop'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.remove('dragging')})); dropbox.addEventListener('drop',event=>uploadFile(event.dataTransfer.files[0]));
}

const productMediaModal=document.querySelector('#product-media-modal');
if(productMediaModal){
    const inputs=document.querySelector('#product-media-inputs'), preview=document.querySelector('#product-media-preview'), count=document.querySelector('#product-selected-count'), confirm=document.querySelector('#confirm-product-media'), upload=document.querySelector('#product-media-upload'), progress=document.querySelector('#product-upload-progress');
    let selectedIds=new Set([...inputs.querySelectorAll('input[name="media_ids[]"]')].map(input=>input.value));
    let primaryId=inputs.querySelector('input[name="primary_media_id"]')?.value || '';
    let draftIds=new Set(selectedIds), draftPrimary=primaryId;
    const escapeHtml=value=>String(value??'').replace(/[&<>'"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
    const items=()=>[...productMediaModal.querySelectorAll('.product-modal-media-item')];
    const syncModal=()=>{items().forEach(item=>{item.classList.toggle('selected',draftIds.has(item.dataset.mediaId));item.classList.toggle('primary',item.dataset.mediaId===draftPrimary)});count.textContent=`Đã chọn ${draftIds.size} ảnh`};
    const open=()=>{draftIds=new Set(selectedIds);draftPrimary=primaryId;syncModal();productMediaModal.classList.add('open');productMediaModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open')};
    const close=()=>{productMediaModal.classList.remove('open');productMediaModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};
    document.querySelector('.product-media-open')?.addEventListener('click',open);
    productMediaModal.querySelectorAll('[data-close-product-media]').forEach(button=>button.addEventListener('click',close));
    productMediaModal.querySelectorAll('[data-product-media-tab]').forEach(button=>button.addEventListener('click',()=>{productMediaModal.querySelectorAll('[data-product-media-tab]').forEach(item=>item.classList.remove('active'));productMediaModal.querySelectorAll('[data-product-media-pane]').forEach(item=>item.classList.remove('active'));button.classList.add('active');productMediaModal.querySelector(`[data-product-media-pane="${button.dataset.productMediaTab}"]`)?.classList.add('active')}));
    productMediaModal.addEventListener('click',event=>{
        const item=event.target.closest('.product-modal-media-item');if(!item)return;
        const id=item.dataset.mediaId;
        if(event.target.closest('.product-primary-mark')){draftIds.add(id);draftPrimary=id}
        else if(draftIds.has(id)){draftIds.delete(id);if(draftPrimary===id)draftPrimary=[...draftIds][0]||''}
        else{draftIds.add(id);if(!draftPrimary)draftPrimary=id}
        syncModal();
    });
    confirm.addEventListener('click',()=>{
        selectedIds=new Set(draftIds);primaryId=draftPrimary || [...selectedIds][0] || '';
        inputs.innerHTML=[...selectedIds].map(id=>`<input type="hidden" name="media_ids[]" value="${escapeHtml(id)}">`).join('')+`<input type="hidden" name="primary_media_id" value="${escapeHtml(primaryId)}">`;
        const selectedItems=items().filter(item=>selectedIds.has(item.dataset.mediaId));
        preview.classList.toggle('empty',selectedItems.length===0);
        preview.innerHTML=selectedItems.length?selectedItems.map(item=>`<figure data-preview-id="${escapeHtml(item.dataset.mediaId)}"><img src="${escapeHtml(item.dataset.mediaUrl)}" alt="${escapeHtml(item.dataset.mediaName)}"><figcaption>${escapeHtml(item.dataset.mediaName)}</figcaption>${item.dataset.mediaId===primaryId?'<span>Ảnh đại diện</span>':''}</figure>`).join(''):'<div><b>Chưa có ảnh sản phẩm</b><small>Nhấn “Chọn / chỉnh sửa ảnh” để mở thư viện.</small></div>';
        close();
    });
    const uploadFile=async file=>{const data=new FormData();data.append('upload',file);const response=await fetch(productMediaModal.dataset.uploadUrl,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});const json=await response.json();if(!response.ok)throw new Error(json.message||'Tải ảnh thất bại');const item=document.createElement('button');item.type='button';item.className='modal-media-item product-modal-media-item selected';item.dataset.mediaId=json.media.id;item.dataset.mediaUrl=json.media.url;item.dataset.mediaName=json.media.name;item.innerHTML=`<img src="${escapeHtml(json.media.url)}" alt="${escapeHtml(json.media.alt_text||'')}" loading="lazy"><span>${escapeHtml(json.media.name)}</span><i class="product-primary-mark" title="Đặt làm ảnh đại diện">★</i>`;document.querySelector('#product-modal-media-grid').prepend(item);draftIds.add(String(json.media.id));if(!draftPrimary)draftPrimary=String(json.media.id)};
    const uploadFiles=async files=>{if(!files?.length)return;progress.hidden=false;try{for(const file of files)await uploadFile(file);syncModal();productMediaModal.querySelector('[data-product-media-tab="library"]')?.click()}catch(error){alert(error.message)}finally{progress.hidden=true;upload.value=''}};
    upload.addEventListener('change',()=>uploadFiles(upload.files));
    const dropbox=productMediaModal.querySelector('.wp-upload-box');['dragenter','dragover'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.add('dragging')}));['dragleave','drop'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.remove('dragging')}));dropbox.addEventListener('drop',event=>uploadFiles(event.dataTransfer.files));
}

document.querySelectorAll('[data-settings-tab]').forEach(button=>button.addEventListener('click',()=>{
    document.querySelectorAll('[data-settings-tab]').forEach(item=>item.classList.remove('active'));
    document.querySelectorAll('[data-settings-pane]').forEach(item=>item.classList.remove('active'));
    button.classList.add('active'); document.querySelector(`[data-settings-pane="${button.dataset.settingsTab}"]`)?.classList.add('active');
}));
document.querySelectorAll('.seo-image-select').forEach(select=>select.addEventListener('change',()=>{
    const preview=document.querySelector(`#${select.dataset.preview}`), option=select.options[select.selectedIndex], url=option.dataset.url;
    preview.innerHTML=url?`<img src="${url}" alt="Ảnh SEO">`:'<span>Chưa chọn ảnh</span>';
}));
document.querySelectorAll('[data-seo-count]').forEach(counter=>{const input=document.querySelector(`#${counter.dataset.seoCount}`);const update=()=>counter.textContent=`${input.value.length}/180`;input?.addEventListener('input',update);if(input)update()});
const settingsMediaModal=document.querySelector('#settings-media-modal');
if(settingsMediaModal){
    const hidden=document.querySelector('#favicon-image-id'),preview=document.querySelector('#preview-favicon'),confirm=document.querySelector('#confirm-settings-media'),selectedName=document.querySelector('#settings-selected-media-name'),upload=document.querySelector('#settings-media-upload'),progress=document.querySelector('#settings-media-progress');
    let selected={id:hidden.value,url:preview.querySelector('img')?.src||'',name:selectedName.textContent};
    let activeSeoSelect=null;
    const escape=value=>String(value??'').replace(/[&<>'"]/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[char]));
    const open=()=>{settingsMediaModal.classList.add('open');settingsMediaModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open')};
    const close=()=>{settingsMediaModal.classList.remove('open');settingsMediaModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};
    const select=item=>{settingsMediaModal.querySelectorAll('.settings-media-item').forEach(x=>x.classList.remove('selected'));item.classList.add('selected');selected={id:item.dataset.mediaId,url:item.dataset.mediaUrl,name:item.dataset.mediaName};selectedName.textContent=selected.name;confirm.disabled=false};
    document.querySelector('.settings-media-open')?.addEventListener('click',()=>{activeSeoSelect=null;settingsMediaModal.querySelector('header h2').textContent='Chọn favicon';confirm.textContent='Dùng làm favicon';open()});
    document.querySelectorAll('.seo-image-select').forEach(selectElement=>{
        selectElement.hidden=true;
        const actions=document.createElement('div');actions.className='settings-media-actions';
        const choose=document.createElement('button');choose.type='button';choose.className='btn secondary';choose.textContent=selectElement.value?'Thay ảnh đại diện':'Chọn ảnh đại diện';
        const remove=document.createElement('button');remove.type='button';remove.className='link-button';remove.textContent='Bỏ ảnh đã chọn';remove.hidden=!selectElement.value;
        actions.append(choose,remove);selectElement.after(actions);
        choose.addEventListener('click',()=>{activeSeoSelect=selectElement;const option=selectElement.options[selectElement.selectedIndex];selected={id:selectElement.value,url:option?.dataset.url||'',name:option?.textContent||'Chưa chọn ảnh'};settingsMediaModal.querySelectorAll('.settings-media-item').forEach(item=>item.classList.toggle('selected',item.dataset.mediaId===selected.id));selectedName.textContent=selected.name;confirm.disabled=!selected.id;settingsMediaModal.querySelector('header h2').textContent='Chọn ảnh đại diện SEO';confirm.textContent='Dùng làm ảnh SEO';open()});
        remove.addEventListener('click',()=>{selectElement.value='';selectElement.dispatchEvent(new Event('change'));choose.textContent='Chọn ảnh đại diện';remove.hidden=true});
        selectElement.addEventListener('change',()=>{choose.textContent=selectElement.value?'Thay ảnh đại diện':'Chọn ảnh đại diện';remove.hidden=!selectElement.value});
    });
    settingsMediaModal.querySelectorAll('[data-close-settings-media]').forEach(button=>button.addEventListener('click',close));
    settingsMediaModal.addEventListener('click',event=>{const item=event.target.closest('.settings-media-item');if(item)select(item)});
    settingsMediaModal.querySelectorAll('[data-settings-media-tab]').forEach(button=>button.addEventListener('click',()=>{settingsMediaModal.querySelectorAll('[data-settings-media-tab]').forEach(x=>x.classList.remove('active'));settingsMediaModal.querySelectorAll('[data-settings-media-pane]').forEach(x=>x.classList.remove('active'));button.classList.add('active');settingsMediaModal.querySelector(`[data-settings-media-pane="${button.dataset.settingsMediaTab}"]`)?.classList.add('active')}));
    confirm.addEventListener('click',()=>{if(activeSeoSelect){let option=[...activeSeoSelect.options].find(item=>item.value===String(selected.id));if(!option){option=new Option(selected.name,selected.id);option.dataset.url=selected.url;activeSeoSelect.add(option)}activeSeoSelect.value=selected.id;activeSeoSelect.dispatchEvent(new Event('change'));close();return}hidden.value=selected.id;preview.innerHTML=`<img src="${escape(selected.url)}" alt="Favicon">`;preview.classList.add('has-image');document.querySelector('#remove-favicon').hidden=false;close()});
    document.querySelector('#remove-favicon')?.addEventListener('click',event=>{hidden.value='';selected={id:'',url:'',name:'Chưa chọn ảnh'};preview.innerHTML='<span>Chưa chọn favicon</span>';preview.classList.remove('has-image');settingsMediaModal.querySelectorAll('.settings-media-item').forEach(x=>x.classList.remove('selected'));selectedName.textContent=selected.name;confirm.disabled=true;event.currentTarget.hidden=true});
    const uploadFile=async file=>{if(!file)return;progress.hidden=false;const data=new FormData();data.append('upload',file);try{const response=await fetch(settingsMediaModal.dataset.uploadUrl,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});const json=await response.json();if(!response.ok)throw new Error(json.message||'Tải ảnh thất bại');const item=document.createElement('button');item.type='button';item.className='modal-media-item settings-media-item';item.dataset.mediaId=json.media.id;item.dataset.mediaUrl=json.media.url;item.dataset.mediaName=json.media.name;item.innerHTML=`<img src="${escape(json.media.url)}" alt="${escape(json.media.alt_text||'')}" loading="lazy"><span>${escape(json.media.name)}</span>`;document.querySelector('#settings-media-grid').prepend(item);select(item);settingsMediaModal.querySelector('[data-settings-media-tab="library"]')?.click()}catch(error){alert(error.message)}finally{progress.hidden=true;upload.value=''}};
    upload.addEventListener('change',()=>uploadFile(upload.files[0]));
    const dropbox=settingsMediaModal.querySelector('.wp-upload-box');['dragenter','dragover'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.add('dragging')}));['dragleave','drop'].forEach(type=>dropbox.addEventListener(type,event=>{event.preventDefault();dropbox.classList.remove('dragging')}));dropbox.addEventListener('drop',event=>uploadFile(event.dataTransfer.files[0]));
}
const orderQuantity=document.querySelector('#order-quantity');
if(orderQuantity){const format=value=>new Intl.NumberFormat('vi-VN').format(value)+'đ';const update=()=>{const total=Math.max(1,Number(orderQuantity.value)||1)*Number(orderQuantity.dataset.price);document.querySelector('#order-subtotal').textContent=format(total);document.querySelector('#order-total').textContent=format(total)};orderQuantity.addEventListener('input',update);update()}
const bannerSlider=document.querySelector('[data-banner-slider]');
if(bannerSlider){const slides=[...bannerSlider.querySelectorAll('.banner-slide')],dots=[...bannerSlider.querySelectorAll('[data-banner-index]')];let current=0,timer;const show=index=>{current=(index+slides.length)%slides.length;slides.forEach((slide,i)=>slide.classList.toggle('active',i===current));dots.forEach((dot,i)=>dot.classList.toggle('active',i===current))};const autoplay=()=>{clearInterval(timer);if(slides.length>1)timer=setInterval(()=>show(current+1),5500)};bannerSlider.querySelector('.prev')?.addEventListener('click',()=>{show(current-1);autoplay()});bannerSlider.querySelector('.next')?.addEventListener('click',()=>{show(current+1);autoplay()});dots.forEach(dot=>dot.addEventListener('click',()=>{show(Number(dot.dataset.bannerIndex));autoplay()}));bannerSlider.addEventListener('mouseenter',()=>clearInterval(timer));bannerSlider.addEventListener('mouseleave',autoplay);autoplay()}
const bannerImageSelect=document.querySelector('#banner-image-select');
if(bannerImageSelect)bannerImageSelect.addEventListener('change',()=>{const preview=document.querySelector('#banner-image-preview'),url=bannerImageSelect.options[bannerImageSelect.selectedIndex]?.dataset.url;preview.innerHTML=url?`<img src="${url}" alt="Ảnh banner">`:'<span>Chưa chọn ảnh</span>'});
const bannerDisplayMode=document.querySelector('[data-banner-display-mode]');
if(bannerDisplayMode){const syncBannerFields=()=>{const fields=document.querySelector('[data-banner-text-fields]');const imageOnly=bannerDisplayMode.value==='image_only';fields.hidden=imageOnly;fields.querySelectorAll('input,textarea,select').forEach(field=>field.disabled=imageOnly)};bannerDisplayMode.addEventListener('change',syncBannerFields);syncBannerFields()}

const simpleBannerInput=document.querySelector('#banner-image-input');
if(simpleBannerInput)simpleBannerInput.addEventListener('change',()=>{
    const file=simpleBannerInput.files[0],preview=document.querySelector('#simple-banner-preview');
    if(file&&preview)preview.innerHTML=`<img src="${URL.createObjectURL(file)}" alt="Ảnh banner xem trước">`;
});

document.querySelectorAll('.banner-inline-replace input[type="file"]').forEach(input=>input.addEventListener('change',()=>{
    const label=input.closest('label').querySelector('span');
    if(input.files[0])label.innerHTML=`<i class="fa-solid fa-check"></i> ${input.files[0].name}`;
}));

const bannerQuickInput=document.querySelector('#banner-quick-input');
if(bannerQuickInput)bannerQuickInput.addEventListener('change',()=>{
    const file=bannerQuickInput.files[0],preview=document.querySelector('#banner-quick-preview');
    if(!file)return;
    const allowed=['image/jpeg','image/png','image/webp'],max=Number(bannerQuickInput.dataset.maxBytes);
    if(!allowed.includes(file.type)||file.size>max){
        const message=!allowed.includes(file.type)?'Chỉ hỗ trợ ảnh JPG, PNG hoặc WEBP.':'Ảnh quá lớn. Dung lượng tối đa là 50MB.';
        bannerQuickInput.value='';
        if(preview)preview.innerHTML='<i class="fa-regular fa-image"></i><span>Chưa chọn ảnh</span>';
        window.showAdminFlash?.(message,'error');
        return;
    }
    if(preview)preview.innerHTML=`<img src="${URL.createObjectURL(file)}" alt="Ảnh banner xem trước"><span>${file.name} · ${(file.size/1024/1024).toFixed(1)}MB</span>`;
});

document.querySelectorAll('[data-admin-flash]').forEach(flash=>{
    const close=()=>{flash.classList.add('leaving');setTimeout(()=>flash.remove(),180)};
    flash.querySelector('button')?.addEventListener('click',close);
    setTimeout(close,5000);
});

window.showAdminFlash=(message,type='error')=>{
    const flash=document.createElement('div');flash.className=`admin-flash ${type}`;flash.dataset.adminFlash='';
    flash.innerHTML=`<i class="fa-solid fa-circle-exclamation"></i><span>${message}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button>`;
    document.body.append(flash);const close=()=>{flash.classList.add('leaving');setTimeout(()=>flash.remove(),180)};flash.querySelector('button').addEventListener('click',close);setTimeout(close,6000);
};

document.querySelector('.banner-quick-add')?.addEventListener('submit',event=>{
    const form=event.currentTarget,button=form.querySelector('[data-upload-submit]'),input=form.querySelector('input[type="file"]');
    if(!input.files.length)return;
    button.disabled=true;
    button.querySelector('span').textContent='Đang tải ảnh...';
    button.querySelector('i').className='fa-solid fa-spinner fa-spin';
});

const adminNav = document.querySelector('.admin-nav');
if (adminNav) {
    const revealNavItem = item => {
        const navBounds = adminNav.getBoundingClientRect();
        const itemBounds = item.getBoundingClientRect();
        if (itemBounds.top < navBounds.top) {
            adminNav.scrollTop -= navBounds.top - itemBounds.top;
        } else if (itemBounds.bottom > navBounds.bottom) {
            adminNav.scrollTop += itemBounds.bottom - navBounds.bottom;
        }
    };

    const setNavGroupOpen = (group, open) => {
        group.classList.toggle('open', open);
        group.querySelector('.admin-nav-toggle').setAttribute('aria-expanded', String(open));
    };

    adminNav.querySelectorAll('.admin-nav-toggle').forEach(toggle => {
        toggle.addEventListener('click', () => {
            const group = toggle.closest('.admin-nav-group');
            const open = !group.classList.contains('open');
            adminNav.querySelectorAll('.admin-nav-group.open').forEach(other => {
                if (other !== group) setNavGroupOpen(other, false);
            });
            setNavGroupOpen(group, open);
            requestAnimationFrame(() => {
                const item = group.offsetHeight <= adminNav.clientHeight ? group : toggle;
                revealNavItem(item);
            });
        });
    });

    const activeItem = adminNav.querySelector('a.active');
    if (activeItem) requestAnimationFrame(() => revealNavItem(activeItem));
}

const adminSideCollapse=document.querySelector('.admin-side-collapse');
if(adminSideCollapse){
    const applyCollapsed=collapsed=>{
        document.body.classList.toggle('admin-side-collapsed',collapsed);
        adminSideCollapse.setAttribute('aria-label',collapsed?'Mở rộng menu':'Thu gọn menu');
        adminSideCollapse.title=collapsed?'Mở rộng menu':'Thu gọn menu';
    };
    applyCollapsed(localStorage.getItem('admin-side-collapsed')==='1');
    adminSideCollapse.addEventListener('click',()=>{
        const collapsed=!document.body.classList.contains('admin-side-collapsed');
        applyCollapsed(collapsed);
        localStorage.setItem('admin-side-collapsed',collapsed?'1':'0');
    });
}

document.querySelectorAll('[data-image-preview]').forEach(select=>select.addEventListener('change',()=>{
    const preview=document.getElementById(select.dataset.imagePreview);
    const url=select.options[select.selectedIndex]?.dataset.url;
    if(preview)preview.innerHTML=url?`<img src="${url}" alt="Ảnh xem trước">`:'<i class="fa-regular fa-image"></i>';
}));

const mediaUploadSection=document.querySelector('form.panel.upload');
if(mediaUploadSection)mediaUploadSection.id='upload-media';
const mediaLibrarySection=document.querySelector('.media-library');
if(mediaLibrarySection)mediaLibrarySection.id='media-library';

document.querySelectorAll('.media-asset-url').forEach(field => {
    const input = field.querySelector('input');
    const button = field.querySelector('button');
    const icon = button.querySelector('i');
    const status = field.querySelector('[role="status"]');
    let resetIcon;

    button.hidden = false;
    button.addEventListener('click', async () => {
        status.textContent = '';
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = 'Đã sao chép đường dẫn ảnh.';
            icon.className = 'fa-solid fa-check';
            clearTimeout(resetIcon);
            resetIcon = setTimeout(() => {
                icon.className = 'fa-regular fa-copy';
            }, 1500);
        } catch {
            input.focus();
            input.select();
            status.textContent = 'Đã chọn đường dẫn ảnh. Bạn có thể sao chép thủ công.';
        }
    });
});

document.querySelectorAll('.inline-image-upload').forEach(button=>{
    const field=button.closest('.compact-image-field');
    const input=field.querySelector('.inline-image-input');
    const select=field.querySelector('select');
    button.addEventListener('click',()=>input.click());
    input.addEventListener('change',async()=>{
        const file=input.files[0]; if(!file)return;
        const form=button.closest('[data-inline-image-upload]');
        const data=new FormData(); data.append('upload',file);
        button.disabled=true; button.querySelector('span').textContent='Đang tải...';
        try{
            const response=await fetch(form.dataset.inlineImageUpload,{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,'Accept':'application/json'},body:data});
            const json=await response.json(); if(!response.ok)throw new Error(json.message||'Không thể tải ảnh');
            const option=new Option(json.media.name,json.media.id,true,true); option.dataset.url=json.media.url; select.add(option); select.dispatchEvent(new Event('change'));
            button.querySelector('span').textContent='Thay ảnh';
        }catch(error){alert(error.message);button.querySelector('span').textContent=select.value?'Thay ảnh':'Thêm ảnh'}finally{button.disabled=false;input.value=''}
    });
});

const introMediaType=document.querySelector('[data-intro-media-type]');
if(introMediaType){
    const syncIntroMedia=()=>{const video=introMediaType.value==='video';document.querySelector('[data-intro-image-field]').hidden=video;document.querySelector('[data-intro-video-field]').hidden=!video};
    introMediaType.addEventListener('change',syncIntroMedia);syncIntroMedia();
}

document.querySelectorAll('.judge-login-page input[name="password"], [data-judge-password-edit] input[type="password"]').forEach(judgePasswordInput => {
    const wrapper=document.createElement('span');
    wrapper.className='judge-password-field';
    judgePasswordInput.parentNode.insertBefore(wrapper,judgePasswordInput);
    wrapper.appendChild(judgePasswordInput);
    const toggle=document.createElement('button');
    toggle.type='button';
    toggle.className='judge-password-toggle';
    const fieldName = judgePasswordInput.name === 'password_confirmation' ? 'mật khẩu xác nhận' : 'mật khẩu';
    toggle.setAttribute('aria-label', `Hiện ${fieldName}`);
    toggle.setAttribute('aria-pressed','false');
    toggle.innerHTML='<i class="fa-regular fa-eye" aria-hidden="true"></i>';
    toggle.addEventListener('click',()=>{
        const visible=judgePasswordInput.type==='text';
        judgePasswordInput.type=visible?'password':'text';
        toggle.setAttribute('aria-label', `${visible ? 'Hiện' : 'Ẩn'} ${fieldName}`);
        toggle.setAttribute('aria-pressed',String(!visible));
        toggle.innerHTML=`<i class="fa-regular ${visible?'fa-eye':'fa-eye-slash'}" aria-hidden="true"></i>`;
        judgePasswordInput.focus();
    });
    wrapper.appendChild(toggle);
});

document.querySelectorAll('.judge-score-panel form').forEach(form=>{
    const criteria=form.querySelector('.judge-criteria-inputs');
    const inputs=[...form.querySelectorAll('input[name^="criteria_scores"],select[name^="criteria_scores"]')];
    const maxOf=input=>Number(input.dataset.max??input.max);
    if(!criteria||!inputs.length)return;
    const total=document.createElement('div');
    total.className='judge-live-total';
    total.innerHTML='<span><small>TỔNG ĐIỂM</small><b data-live-score>0,00</b></span><em>trên <strong data-live-max>0,00</strong> điểm</em>';
    criteria.after(total);
    const format=value=>Number(value).toLocaleString('vi-VN',{minimumFractionDigits:2,maximumFractionDigits:2});
    const maximum=inputs.reduce((sum,input)=>sum+(maxOf(input)||0),0);
    total.querySelector('[data-live-max]').textContent=format(maximum);
    inputs.forEach(input=>{const error=document.createElement('small');error.className='judge-score-error';error.hidden=true;input.closest('label')?.appendChild(error)});
    const update=()=>{
        let invalid=false;
        inputs.forEach(input=>{const value=Number(input.value),limit=maxOf(input),over=input.value!==''&&value>limit;const error=input.closest('label')?.querySelector('.judge-score-error');input.classList.toggle('score-invalid',over);input.setCustomValidity(over?`Điểm không được vượt quá ${format(limit)}.`:'');if(error){error.textContent=over?`Điểm tối đa của tiêu chí này là ${format(limit)}.`:'';error.hidden=!over}invalid=invalid||over});
        const score=inputs.reduce((sum,input)=>sum+(Number(input.value)||0),0);
        total.querySelector('[data-live-score]').textContent=format(score);
        total.classList.toggle('score-invalid',invalid);
        const submit=form.querySelector(':scope>button');if(submit)submit.disabled=invalid||!inputs.length;
    };
    inputs.forEach(input=>{input.addEventListener('input',update);input.addEventListener('change',update)});
    update();
});
