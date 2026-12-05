@extends('layouts.admin')
@section('title', 'Cấu hình website')
@section('content')
@if($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
<form class="settings-form" method="post" action="{{ route('admin.settings.update') }}" data-inline-image-upload="{{ route('admin.media.upload') }}">@csrf @method('put')
    @php($introImageId=old('intro.image_id',$settings['home.intro.image_id']??'')) @php($introImage=$media->firstWhere('id',(int)$introImageId))
    <section class="panel home-intro-settings"><h2>Giới thiệu trang chủ</h2><div class="settings-grid">
        <label class="setting-field span-2">Tiêu đề<input name="intro[title]" maxlength="180" value="{{ old('intro.title',$settings['home.intro.title']??'Kết nối giá trị Việt, hướng đến phát triển bền vững') }}"></label>
        <label class="setting-field span-2">Nội dung<textarea name="intro[content]" maxlength="3000" rows="7">{{ old('intro.content',$settings['home.intro.content']??'Dean1665 xây dựng một không gian chia sẻ thông tin, câu chuyện và những giá trị tích cực.') }}</textarea></label>
        <label class="setting-field">Hiển thị bên phải<select name="intro[media_type]" data-intro-media-type><option value="image" @selected(old('intro.media_type',$settings['home.intro.media_type']??'image')==='image')>Ảnh</option><option value="video" @selected(old('intro.media_type',$settings['home.intro.media_type']??'image')==='video')>Video</option></select></label>
        <label class="setting-field span-2" data-intro-image-field>Ảnh giới thiệu<div class="compact-image-field"><select name="intro[image_id]" data-image-preview="intro-image-preview"><option value="" data-url="">Chưa chọn ảnh</option>@foreach($media as $image)<option value="{{ $image->id }}" data-url="{{ $image->url }}" @selected($introImageId==$image->id)>{{ $image->name }}</option>@endforeach</select><span id="intro-image-preview" class="compact-image-preview logo-preview">@if($introImage)<img src="{{ $introImage->url }}" alt="Ảnh giới thiệu">@else<i class="fa-regular fa-image"></i>@endif</span><button class="inline-image-upload" type="button"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>{{ $introImage?'Thay ảnh':'Thêm ảnh' }}</span></button><input class="inline-image-input" type="file" accept="image/*" hidden></div></label>
        <label class="setting-field span-2" data-intro-video-field>Link video<input type="url" name="intro[video_url]" value="{{ old('intro.video_url',$settings['home.intro.video_url']??'') }}" placeholder="https://www.youtube.com/watch?v=..."></label>
        <label class="setting-field">Text nút<input name="intro[button_text]" maxlength="80" value="{{ old('intro.button_text',$settings['home.intro.button_text']??'Xem thêm') }}"></label>
        <label class="setting-field">Link nút<input name="intro[button_url]" maxlength="500" value="{{ old('intro.button_url',$settings['home.intro.button_url']??route('about')) }}" placeholder="https://... hoặc /gioi-thieu"></label>
    </div></section>
    <section class="panel"><h2>Thông tin chung</h2><div class="settings-grid">
        <label class="setting-field span-2">Tên website<input name="site_name" value="{{ old('site_name', $settings['site.name'] ?? 'Dean1665') }}" required></label>
        @php($faviconId=old('favicon_image_id',$settings['site.favicon_image_id']??'')) @php($faviconImage=$media->firstWhere('id',(int)$faviconId))
        <label class="setting-field">Favicon<div class="compact-image-field"><select name="favicon_image_id" data-image-preview="favicon-preview"><option value="" data-url="">Không sử dụng</option>@foreach($media as $image)<option value="{{ $image->id }}" data-url="{{ $image->url }}" @selected($faviconId==$image->id)>{{ $image->name }}</option>@endforeach</select><span id="favicon-preview" class="compact-image-preview">@if($faviconImage)<img src="{{ $faviconImage->url }}" alt="Favicon">@else<i class="fa-regular fa-image"></i>@endif</span><button class="inline-image-upload" type="button"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>{{ $faviconImage?'Thay ảnh':'Thêm ảnh' }}</span></button><input class="inline-image-input" type="file" accept="image/*" hidden></div></label>
        @foreach(['left'=>'Logo bên trái','right'=>'Logo bên phải'] as $side=>$logoLabel)@php($logoId=old("header_{$side}_logo_image_id",$settings["header.$side".'_logo_image_id']??'')) @php($logoImage=$media->firstWhere('id',(int)$logoId))
        <label class="setting-field span-2">{{ $logoLabel }}<div class="compact-image-field"><select name="header_{{ $side }}_logo_image_id" data-image-preview="header-logo-preview-{{ $side }}"><option value="" data-url="">Chưa chọn logo</option>@foreach($media as $image)<option value="{{ $image->id }}" data-url="{{ $image->url }}" @selected($logoId==$image->id)>{{ $image->name }}</option>@endforeach</select><span id="header-logo-preview-{{ $side }}" class="compact-image-preview logo-preview">@if($logoImage)<img src="{{ $logoImage->url }}" alt="{{ $logoLabel }}">@else<i class="fa-regular fa-image"></i>@endif</span><button class="inline-image-upload" type="button"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>{{ $logoImage?'Thay logo':'Thêm logo' }}</span></button><input class="inline-image-input" type="file" accept="image/*" hidden></div></label>@endforeach
    </div></section>
    <section class="panel"><h2>SEO từng trang</h2>@foreach(['home'=>'Trang chủ','news'=>'Tin tức','contact'=>'Liên hệ'] as $key=>$label)@php($seoImageId=old("seo.$key.image_id",$settings["seo.$key.image_id"]??'')) @php($seoImage=$media->firstWhere('id',(int)$seoImageId))<div class="settings-grid seo-page-card"><h3 class="span-2">{{ $label }}</h3><label class="setting-field span-2">Tiêu đề SEO<input maxlength="180" name="seo[{{ $key }}][title]" value="{{ old("seo.$key.title",$settings["seo.$key.title"]??'') }}" placeholder="{{ $label }} | Dean1665"></label><label class="setting-field span-2">Mô tả SEO<textarea maxlength="320" rows="3" name="seo[{{ $key }}][description]">{{ old("seo.$key.description",$settings["seo.$key.description"]??'') }}</textarea></label><label class="setting-field span-2">Ảnh SEO<div class="compact-image-field"><select name="seo[{{ $key }}][image_id]" data-image-preview="seo-preview-{{ $key }}"><option value="" data-url="">Mặc định</option>@foreach($media as $image)<option value="{{ $image->id }}" data-url="{{ $image->url }}" @selected($seoImageId==$image->id)>{{ $image->name }}</option>@endforeach</select><span id="seo-preview-{{ $key }}" class="compact-image-preview">@if($seoImage)<img src="{{ $seoImage->url }}" alt="Ảnh SEO {{ $label }}">@else<i class="fa-regular fa-image"></i>@endif</span><button class="inline-image-upload" type="button"><i class="fa-solid fa-arrow-up-from-bracket"></i><span>{{ $seoImage?'Thay ảnh':'Thêm ảnh' }}</span></button><input class="inline-image-input" type="file" accept="image/*" hidden></div></label></div>@endforeach</section>
    <section class="panel"><h2>Cấu hình SMTP</h2><div class="settings-grid"><label class="setting-field">Host<input name="smtp[host]" value="{{ old('smtp.host',$settings['smtp.host']??'') }}"></label><label class="setting-field">Cổng<input type="number" name="smtp[port]" value="{{ old('smtp.port',$settings['smtp.port']??587) }}"></label><label class="setting-field">Tài khoản<input name="smtp[username]" value="{{ old('smtp.username',$settings['smtp.username']??'') }}"></label><label class="setting-field">Mật khẩu<input type="password" name="smtp[password]" placeholder="Để trống nếu không đổi"></label><label class="setting-field">Bảo mật<select name="smtp[encryption]"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">Không mã hóa</option></select></label><label class="setting-field">Email gửi<input type="email" name="smtp[from_address]" value="{{ old('smtp.from_address',$settings['smtp.from_address']??'') }}"></label><label class="setting-field span-2">Tên người gửi<input name="smtp[from_name]" value="{{ old('smtp.from_name',$settings['smtp.from_name']??'') }}" placeholder="Dean1665"></label></div></section>
    <section class="panel menu-builder" data-menu-builder>
        <div class="menu-builder-head"><div><h2>Menu chính</h2><p>Thêm, sửa, xóa và tạo menu con. Để trống đường link nếu mục chỉ dùng để mở menu con.</p></div><button type="button" class="btn" data-menu-add><i class="fa-solid fa-plus"></i> Thêm menu</button></div>
        <div class="menu-builder-columns"><span>Hiện</span><span>Tên menu</span><span>Đường link</span><span>Menu cha</span><span>Thứ tự</span></div>
        <div class="menu-settings-list" data-menu-list>
            @foreach(old('menu_items',$menuItems) as $index=>$item)
            <div class="menu-setting-row" data-menu-row data-menu-id="{{ $item['id'] }}">
                <input type="hidden" name="menu_items[{{ $index }}][id]" value="{{ $item['id'] }}" data-menu-field="id">
                <label class="switch"><input type="hidden" name="menu_items[{{ $index }}][enabled]" value="0"><input type="checkbox" name="menu_items[{{ $index }}][enabled]" value="1" data-menu-field="enabled" @checked((bool)($item['enabled']??false))><i></i></label>
                <input name="menu_items[{{ $index }}][label]" value="{{ $item['label'] }}" maxlength="80" placeholder="Tên menu" required data-menu-field="label">
                <input name="menu_items[{{ $index }}][url]" value="{{ $item['url']??'' }}" maxlength="500" placeholder="/duong-dan hoặc https://..." data-menu-field="url">
                <select name="menu_items[{{ $index }}][parent_id]" data-menu-field="parent"><option value="">— Menu cấp một —</option></select>
                <div class="menu-row-actions"><b data-menu-position>{{ $loop->iteration }}</b><button type="button" title="Đưa lên" data-menu-up><i class="fa-solid fa-chevron-up"></i></button><button type="button" title="Đưa xuống" data-menu-down><i class="fa-solid fa-chevron-down"></i></button><button class="menu-row-delete" type="button" title="Xóa menu" data-menu-delete><i class="fa-regular fa-trash-can"></i></button></div>
            </div>
            @endforeach
        </div>
        <p class="menu-builder-empty" data-menu-empty>Chưa có mục menu. Hãy bấm “Thêm menu”.</p>
    </section>
    <section class="panel"><h2>Thông tin liên hệ</h2><div class="settings-grid">
        <label class="setting-field span-2">Địa chỉ<input name="contact[address]" maxlength="255" value="{{ old('contact.address', $settings['contact.address'] ?? 'Số 10 Đại Cồ Việt, Hà Nội') }}" placeholder="Số 10 Đại Cồ Việt, Hà Nội"></label>
        <label class="setting-field">Số điện thoại<input name="contact[phone]" maxlength="50" value="{{ old('contact.phone', $settings['contact.phone'] ?? '024-38691944') }}" placeholder="024-38691944"></label>
        <label class="setting-field">Email<input type="email" name="contact[email]" maxlength="150" value="{{ old('contact.email', $settings['contact.email'] ?? 'info@dean1665.vn') }}" placeholder="info@dean1665.vn"></label>
        <label class="setting-field span-2">Google Maps Embed<textarea name="contact[map_embed]" rows="4" maxlength="2000" placeholder="<iframe src=&quot;https://www.google.com/maps/embed?pb=...&quot; ...></iframe>">{{ old('contact.map_embed', $settings['contact.map_embed'] ?? '') }}</textarea><small style="display:block;margin-top:4px;color:#666;font-size:12px;">Dán code embed từ Google Maps (Share → Embed a map → Copy HTML)</small></label>
        <label class="setting-field span-2">Mô tả liên hệ<textarea name="contact[description]" rows="3" maxlength="1000" placeholder="Với kinh nghiệm hoạt động trong lĩnh vực...">{{ old('contact.description', $settings['contact.description'] ?? 'Với kinh nghiệm hoạt động trong lĩnh vực nông sản, chúng tôi cam kết mang đến sản phẩm chất lượng cao, phục vụ nhu cầu khách hàng. Hãy liên hệ với chúng tôi ngay hôm nay!') }}</textarea></label>
    </div></section>
    <div class="settings-savebar"><button class="btn">Lưu cấu hình</button></div>
</form>
<template id="menu-row-template"><div class="menu-setting-row" data-menu-row data-menu-id=""><input type="hidden" data-menu-field="id"><label class="switch"><input type="hidden" value="0"><input type="checkbox" value="1" checked data-menu-field="enabled"><i></i></label><input maxlength="80" placeholder="Tên menu" required data-menu-field="label"><input maxlength="500" placeholder="/duong-dan hoặc https://..." data-menu-field="url"><select data-menu-field="parent"><option value="">— Menu cấp một —</option></select><div class="menu-row-actions"><b data-menu-position></b><button type="button" title="Đưa lên" data-menu-up><i class="fa-solid fa-chevron-up"></i></button><button type="button" title="Đưa xuống" data-menu-down><i class="fa-solid fa-chevron-down"></i></button><button class="menu-row-delete" type="button" title="Xóa menu" data-menu-delete><i class="fa-regular fa-trash-can"></i></button></div></div></template>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    const builder=document.querySelector('[data-menu-builder]'); if(!builder)return;
    const list=builder.querySelector('[data-menu-list]'),template=document.getElementById('menu-row-template'),empty=builder.querySelector('[data-menu-empty]');
    const rows=()=>[...list.querySelectorAll('[data-menu-row]')];
    function refresh(){
        const items=rows().map(row=>({id:row.dataset.menuId,label:row.querySelector('[data-menu-field="label"]').value||'Menu mới'}));
        rows().forEach((row,index)=>{
            const id=row.dataset.menuId,parent=row.querySelector('[data-menu-field="parent"]'),selected=parent.dataset.selected??parent.value;
            row.querySelectorAll('input,select').forEach(input=>{const field=input.dataset.menuField;if(field)input.name=`menu_items[${index}][${field==='parent'?'parent_id':field}]`;});
            const hiddenEnabled=row.querySelector('.switch input[type="hidden"]'); if(hiddenEnabled)hiddenEnabled.name=`menu_items[${index}][enabled]`;
            parent.innerHTML='<option value="">— Menu cấp một —</option>'+items.filter(item=>item.id!==id).map(item=>`<option value="${item.id}">${item.label.replace(/[&<>"']/g,s=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]))}</option>`).join('');
            parent.value=items.some(item=>item.id===selected&&item.id!==id)?selected:''; delete parent.dataset.selected;
            row.querySelector('[data-menu-position]').textContent=index+1;
            row.querySelector('[data-menu-up]').disabled=index===0;
            row.querySelector('[data-menu-down]').disabled=index===rows().length-1;
        });
        empty.hidden=rows().length>0;
    }
    rows().forEach(row=>{const parent=row.querySelector('[data-menu-field="parent"]');parent.dataset.selected=@json(old('menu_items',$menuItems)).find(item=>item.id===row.dataset.menuId)?.parent_id||'';});
    builder.addEventListener('input',event=>{if(event.target.matches('[data-menu-field="label"]'))refresh();});
    builder.addEventListener('click',event=>{
        if(event.target.closest('[data-menu-add]')){const row=template.content.firstElementChild.cloneNode(true),id=`menu_${Date.now()}_${Math.random().toString(36).slice(2,7)}`;row.dataset.menuId=id;row.querySelector('[data-menu-field="id"]').value=id;list.appendChild(row);refresh();row.querySelector('[data-menu-field="label"]').focus();}
        const remove=event.target.closest('[data-menu-delete]');if(remove&&confirm('Xóa mục menu này?')){remove.closest('[data-menu-row]').remove();refresh();}
        const up=event.target.closest('[data-menu-up]');if(up){const row=up.closest('[data-menu-row]'),previous=row.previousElementSibling;if(previous){list.insertBefore(row,previous);refresh();}}
        const down=event.target.closest('[data-menu-down]');if(down){const row=down.closest('[data-menu-row]'),next=row.nextElementSibling;if(next){list.insertBefore(next,row);refresh();}}
    });
    refresh();
});
</script>
@endsection
