@extends('layouts.app')
@section('title',$post->title)
@section('content')
<style>
    .post-page{padding:24px 0 64px;background:#f5f7fb}
    .post-page .breadcrumb{margin-bottom:18px;padding-top:0;padding-bottom:0;color:#667085;font-size:13px}
    .post-page .breadcrumb a{color:#0b3d91;font-weight:600}
    .post-box{padding:24px;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#fff}
    .post-layout .post-detail{max-width:none;margin:0;padding:38px 42px}
    .post-layout .post-detail>header{max-width:none;margin:0 0 24px;padding:0 0 20px;border-bottom:1px solid #e8edf4!important;text-align:left}
    .post-tag{display:inline-block;color:#c2500c;font-size:13.5px;font-weight:700;text-decoration:none}
    a.post-tag:hover{text-decoration:underline}
    .post-layout .post-detail h1{margin:8px 0 12px;color:#0f2148;font-family:inherit;font-size:clamp(24px,2.5vw,32px);font-weight:800;line-height:1.35;text-align:left}
    .post-layout .post-lead{margin:0 0 14px;color:#5b6577;font-size:16px;line-height:1.7;text-align:left}
    .post-layout .post-meta{display:flex;flex-direction:row;flex-wrap:wrap;justify-content:flex-start;gap:6px 20px;margin:0;color:#667085;font-size:13px}
    .post-meta i{margin-right:5px;color:#8d99ad}
    .post-layout .post-detail>figure{margin:0 0 28px}
    .post-layout .post-detail>figure img{width:100%;max-height:460px;border-radius:12px!important;object-fit:cover}
    .post-toc{margin:0 0 30px;padding:18px 22px;border:1px solid #dbe5f5!important;border-radius:12px!important;background:#f3f7fd}
    .post-toc h2{margin:0 0 8px;color:#0f2148;font-size:16px;font-weight:800}
    .post-toc ol{margin:0;padding-left:20px}
    .post-toc li{margin:6px 0;color:#0b3d91;font-size:14px;line-height:1.5}
    .post-toc li.toc-level-3{margin-left:20px;font-size:13px}
    .post-toc a{color:#0b3d91}.post-toc a:hover{color:#ef7424;text-decoration:underline}
    .post-layout .post-content{max-width:none;margin:0;color:#2b3648;font-size:16px;line-height:1.8}
    .post-content h2,.post-content h3{scroll-margin-top:24px}
    .post-layout .post-content>p{margin:0 0 16px}
    .post-layout .post-content>:last-child{margin-bottom:0}
    .post-layout .post-content h2{margin:32px 0 12px;color:#0f2148;font-family:inherit;font-size:22px;font-weight:800;line-height:1.4}
    .post-layout .post-content h3{margin:24px 0 10px;color:#0f2148;font-family:inherit;font-size:18px;font-weight:700;line-height:1.45}
    .post-layout .post-content h4{margin:20px 0 8px;font-size:16px}
    .post-layout .post-content a{color:#0b3d91;text-decoration:underline}
    .post-layout .post-content blockquote{margin:24px 0;padding:16px 22px;border:0!important;border-radius:12px!important;background:#fff4ec;color:#7a3a10;font-size:16px;line-height:1.7}
    .post-layout .post-content blockquote p{margin:0}
    .post-extra{margin-top:36px;padding-top:26px;border-top:1px solid #e8edf4!important}
    .post-box-title{display:flex;align-items:center;gap:12px;margin:0 0 18px;color:#0f2148;font-size:19px;font-weight:800;line-height:1.35}
    .post-box-title>i{flex:none;display:grid;place-items:center;width:38px;height:38px;border-radius:10px!important;background:#eaf0fb;color:#0b3d91;font-size:16px}
    .post-embed{position:relative;aspect-ratio:16/9;overflow:hidden;border-radius:12px!important;background:#000}
    .post-embed iframe{position:absolute;inset:0;width:100%;height:100%;border:0}
    .post-images{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px}
    .post-images a{overflow:hidden;border-radius:10px!important}
    .post-images img{display:block;width:100%;height:170px;object-fit:cover;transition:transform .3s}
    .post-images a:hover img{transform:scale(1.04)}
    .post-files{display:grid;gap:16px}
    .post-file{overflow:hidden;border:1px solid #e1e7f0!important;border-radius:12px!important;background:#fff}
    .post-file video{display:block;width:100%;max-height:460px;background:#000}
    .post-file iframe{display:block;width:100%;height:600px;border:0}
    .post-file>div{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;color:#344054;font-size:14px;font-weight:600;overflow-wrap:anywhere}
    .post-download{flex:none;display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:8px!important;background:#ef7424;color:#fff;font-size:13.5px;font-weight:700;text-decoration:none}
    .post-download:hover{background:#d95c12;color:#fff}
    .post-side{position:sticky;top:24px;min-width:0}
    .post-side article{display:flex;gap:12px;padding:13px 0;border-top:1px solid #edf1f6!important}
    .post-side article:first-of-type{padding-top:0;border-top:0!important}
    .post-side__thumb{flex:none;display:grid;place-items:center;width:100px;height:70px;overflow:hidden;border-radius:8px!important;background:#eaf0fb;color:#0b3d91;font-size:22px}
    .post-side__thumb img{display:block;width:100%;height:100%;object-fit:cover}
    .post-side h3{margin:0 0 6px;font-size:14px;font-weight:700;line-height:1.45}
    .post-side h3 a{display:-webkit-box;overflow:hidden;color:#17233d;text-decoration:none;-webkit-line-clamp:2;-webkit-box-orient:vertical}
    .post-side h3 a:hover{color:#ef7424}
    .post-side time{color:#667085;font-size:12.5px}
    .post-side__all{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:8px;padding:11px;border:1px solid #0b3d91!important;border-radius:8px!important;color:#0b3d91;font-size:14px;font-weight:700;text-decoration:none}
    .post-side__all:hover{background:#0b3d91;color:#fff}
    .post-side__empty{margin:0;color:#667085;font-size:14px}

    /* Bố cục 2 cột: cột nội dung được phép co lại (minmax(0,1fr)), nội dung dài không đẩy tràn khung */
    .post-layout{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:24px;margin:0 auto;align-items:start}
    .post-layout>.post-detail{min-width:0;overflow-wrap:anywhere}
    .post-detail h1{overflow-wrap:anywhere}

    /* Nội dung soạn từ trình soạn thảo / dán từ Word: không vượt quá bề rộng bài viết */
    .post-content{min-width:0;overflow-wrap:anywhere}
    .post-content :is(img,video,iframe,embed,object,svg,canvas){max-width:100%!important}
    .post-content :is(img,video,svg){height:auto!important}
    .post-content :is(figure,div,p,span,section,blockquote,ul,ol)[style*="width"]{max-width:100%!important}
    .post-content figure{max-width:100%!important;margin-left:0;margin-right:0}
    .post-content figure.image img{display:block;margin:0 auto}
    .post-content pre{max-width:100%;overflow-x:auto;white-space:pre-wrap}
    .post-content :is(figure.table,.post-table-scroll){width:auto!important;max-width:100%;overflow-x:auto;margin:20px 0}
    .post-content table{width:100%!important;max-width:none}
    .post-content :is(td,th){overflow-wrap:break-word;word-break:normal}

    @media(max-width:1024px){.post-layout{grid-template-columns:minmax(0,1fr)}.post-side{position:static}}
    @media(max-width:768px){
        .post-page{padding:16px 0 44px}
        .post-layout .post-detail{padding:22px 18px}
        .post-box{padding:18px}
        .post-layout .post-content{font-size:15.5px}
        .post-images{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.post-images img{height:120px}
        .post-file iframe{height:400px}
        .post-toc{padding:16px 18px}.post-toc li.toc-level-3{margin-left:10px}
    }
</style>
<div class="post-page">
<nav class="container breadcrumb" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('news.index') }}">Tin tức &amp; Sự kiện</a> / {{ Str::limit($post->title,55) }}</nav>

<div class="container post-layout">

    {{-- Cột trái: Nội dung bài viết --}}
    <article class="post-detail post-box">
        <header>
            @if($post->newsCategory?->is_active)<a class="post-tag" href="{{ route('news.index', ['category' => $post->newsCategory->slug]) }}">{{ $post->newsCategory->name }}</a>@else<span class="post-tag">Tin tức &amp; Sự kiện</span>@endif
            <h1>{{ $post->title }}</h1>
            @if(filled($post->excerpt))<p class="post-lead">{{ $post->excerpt }}</p>@endif
            <div class="post-meta">
                <span><i class="fa-regular fa-calendar" aria-hidden="true"></i>{{ $post->published_at->format('d/m/Y') }}</span>
                <span><i class="fa-regular fa-user" aria-hidden="true"></i>{{ $post->author?->name ?: 'Dean1665' }}</span>
                <span><i class="fa-regular fa-eye" aria-hidden="true"></i>{{ number_format($post->views ?? 0) }} lượt xem</span>
            </div>
        </header>
        @if($post->featuredImage)<figure><img src="{{ $post->featuredImage->url }}" alt="{{ $post->featuredImage->alt_text ?: $post->title }}"></figure>@endif
        <nav class="post-toc" id="post-toc" aria-label="Mục lục bài viết" hidden><h2>Mục lục bài viết</h2><ol></ol></nav>
        <div class="post-content ck-content" id="post-content-detail">{!! $post->content !!}</div>
        
        {{-- Video nhúng từ link --}}
        @if($post->video_embed_url)
        <section class="post-extra">
            <h2 class="post-box-title"><i class="fa-solid fa-play" aria-hidden="true"></i> Video liên quan</h2>
            <div class="post-embed"><iframe src="{{ $post->video_embed_url }}" title="Video: {{ $post->title }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>
        </section>
        @endif

        {{-- Tệp đính kèm --}}
        @if($post->attachments && $post->attachments->count())
            @php
                $images = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'image/'));
                $videos = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'video/'));
                $pdfs = $post->attachments->filter(fn($a) => $a->mime_type === 'application/pdf');
            @endphp
            @if($images->count())
            <section class="post-extra">
                <h2 class="post-box-title"><i class="fa-regular fa-images" aria-hidden="true"></i> Hình ảnh đính kèm</h2>
                <div class="post-images">@foreach($images as $image)<a href="{{ $image->url }}" target="_blank" rel="noopener"><img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->name }}" loading="lazy"></a>@endforeach</div>
            </section>
            @endif
            @if($videos->count())
            <section class="post-extra">
                <h2 class="post-box-title"><i class="fa-solid fa-film" aria-hidden="true"></i> Video đính kèm</h2>
                <div class="post-files">
                    @foreach($videos as $video)
                    <div class="post-file">
                        <video controls preload="metadata"><source src="{{ $video->url }}" type="{{ $video->mime_type }}">Trình duyệt không hỗ trợ video.</video>
                        @if($video->name)<div>{{ $video->name }}</div>@endif
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
            @if($pdfs->count())
            <section class="post-extra">
                <h2 class="post-box-title"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i> Tài liệu đính kèm</h2>
                <div class="post-files">
                    @foreach($pdfs as $pdf)
                    <div class="post-file">
                        <iframe src="{{ $pdf->url }}" title="{{ $pdf->name }}" loading="lazy"></iframe>
                        <div><span>{{ $pdf->name }}</span><a class="post-download" href="{{ $pdf->url }}" download target="_blank"><i class="fa-solid fa-download" aria-hidden="true"></i> Tải về</a></div>
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
        @endif
    </article>

    {{-- Cột phải: bài viết liên quan --}}
    <aside class="post-side post-box">
        <h2 class="post-box-title"><i class="fa-regular fa-newspaper" aria-hidden="true"></i> Tin tức liên quan</h2>
        @forelse($related as $item)
        <article>
            <a class="post-side__thumb" href="{{ route('news.show',$item->slug) }}" tabindex="-1" aria-hidden="true">@if($item->featuredImage)<img src="{{ $item->featuredImage->url }}" alt="" loading="lazy">@else<i class="fa-regular fa-newspaper"></i>@endif</a>
            <div><h3><a href="{{ route('news.show',$item->slug) }}">{{ $item->title }}</a></h3><time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->format('d/m/Y') }}</time></div>
        </article>
        @empty
        <p class="post-side__empty">Chưa có bài viết liên quan.</p>
        @endforelse
        <a class="post-side__all" href="{{ route('news.index') }}">Xem tất cả tin tức <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </aside>

</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const content = document.getElementById('post-content-detail');
    const toc = document.getElementById('post-toc');
    // Bảng rộng: bọc trong khung cuộn ngang thay vì tràn ra ngoài bài viết.
    content?.querySelectorAll('table').forEach(table => {
        if (table.closest('figure.table, .post-table-scroll')) return;
        const wrapper = document.createElement('div');
        wrapper.className = 'post-table-scroll';
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
    });
    if (!content || !toc) return;
    const headings = [...content.querySelectorAll('h2, h3')];
    if (!headings.length) return;
    const usedIds = new Set();
    headings.forEach((heading, index) => {
        let id = heading.textContent.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || `muc-${index + 1}`;
        const baseId = id;
        let suffix = 2;
        while (usedIds.has(id) || document.getElementById(id)) id = `${baseId}-${suffix++}`;
        usedIds.add(id);
        heading.id = id;
        const item = document.createElement('li');
        item.className = `toc-level-${heading.tagName.slice(1)}`;
        const link = document.createElement('a');
        link.href = `#${id}`;
        link.textContent = heading.textContent;
        item.appendChild(link);
        toc.querySelector('ol').appendChild(item);
    });
    toc.hidden = false;
});
</script>
@endsection
