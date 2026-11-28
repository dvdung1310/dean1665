@extends('layouts.app')
@section('title',$post->title)
@section('content')
<style>
    .post-toc{margin:0 0 35px;padding:22px 25px;border:1px solid #f0ded2;border-left:4px solid #F37322;background:#fff8f3}
    .post-toc h2{margin:0 0 12px;color:#F37322;font:700 20px 'Be Vietnam Pro',sans-serif}
    .post-toc ol{margin:0;padding-left:22px}.post-toc li{margin:8px 0;color:#F37322;font-size:13px;line-height:1.5}
    .post-toc li.toc-level-3{margin-left:20px;font-size:12px}.post-toc a:hover{text-decoration:underline}
    .post-content h2,.post-content h3{scroll-margin-top:110px}
    
    /* Attachments styling */
    .post-attachments-images a:hover{transform:translateY(-4px);box-shadow:0 8px 20px rgba(0,0,0,.15)}
    .post-attachments-pdfs a:hover{background:#d85f1a}
    
    /* Responsive 2-column layout */
    @media(max-width:1024px){
        .container[style*="grid-template-columns"]{grid-template-columns:1fr!important;}
        aside[style*="position:sticky"]{position:static!important;margin-top:30px;}
    }
    
    @media(max-width:768px){
        .post-detail[style]{padding:24px!important;}
        .post-attachments-images div{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))!important;gap:12px!important}
        .post-attachments-images a img{height:150px!important}
        .post-attachments-videos div{grid-template-columns:1fr!important}
        .post-attachments-pdfs iframe{height:400px!important}
    }
    @media(max-width:560px){.post-toc{padding:18px 16px}.post-toc li.toc-level-3{margin-left:10px}}
</style>
<div class="container breadcrumb"><a href="{{ route('home') }}">Trang chủ</a> / <a href="{{ route('news.index') }}">Kiến thức &amp; Tin tức</a> / {{ Str::limit($post->title,55) }}</div>

<div class="container" style="display:grid;grid-template-columns:1fr 380px;gap:30px;margin:30px auto;align-items:start;">
    
    {{-- Cột trái: Nội dung bài viết --}}
    <article class="post-detail" style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:40px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
        <header><span class="eyebrow">Kiến thức &amp; Tin tức</span><h1>{{ $post->title }}</h1><p class="post-lead">{{ $post->excerpt }}</p><div class="post-meta"><span>{{ $post->published_at->format('d/m/Y') }}</span><span>Người đăng: {{ $post->author?->name ?: 'Dean1665' }}</span></div></header>
        @if($post->featuredImage)<figure><img src="{{ $post->featuredImage->url }}" alt="{{ $post->featuredImage->alt_text ?: $post->title }}"></figure>@endif
        <nav class="post-toc" id="post-toc" aria-label="Mục lục bài viết" hidden><h2>Mục lục bài viết</h2><ol></ol></nav>
        <div class="post-content ck-content" id="post-content-detail">{!! $post->content !!}</div>
        
        {{-- Video nhúng từ link --}}
        @if($post->video_embed_url)
        <section class="post-embed-video" style="margin:40px 0;">
            <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;">🎥 Video liên quan</h2>
            <div style="position:relative;width:100%;padding-bottom:56.25%;background:#000;border-radius:8px;overflow:hidden;">
                <iframe src="{{ $post->video_embed_url }}" 
                        style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" 
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                        allowfullscreen></iframe>
            </div>
        </section>
        @endif
        
        {{-- File đính kèm section --}}
        @if($post->attachments && $post->attachments->count())
            @php
                $images = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'image/'));
                $videos = $post->attachments->filter(fn($a) => str_starts_with($a->mime_type, 'video/'));
                $pdfs = $post->attachments->filter(fn($a) => $a->mime_type === 'application/pdf');
            @endphp
            
            {{-- Ảnh đính kèm --}}
            @if($images->count())
            <section class="post-attachments-images" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;">📷 Hình ảnh đính kèm</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;">
                    @foreach($images as $image)
                    <a href="{{ $image->url }}" target="_blank" style="display:block;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;transition:transform .2s,box-shadow .2s;">
                        <img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->name }}" 
                             style="width:100%;height:200px;object-fit:cover;display:block;">
                    </a>
                    @endforeach
                </div>
            </section>
            @endif
            
            {{-- Video đính kèm --}}
            @if($videos->count())
            <section class="post-attachments-videos" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;">🎬 Video đính kèm</h2>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(400px,1fr));gap:20px;">
                    @foreach($videos as $video)
                    <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;background:#000;">
                        <video controls style="width:100%;max-height:400px;display:block;" preload="metadata">
                            <source src="{{ $video->url }}" type="{{ $video->mime_type }}">
                            Trình duyệt không hỗ trợ video.
                        </video>
                        @if($video->name)
                        <div style="padding:10px 12px;background:#fff;font-size:13px;color:#666;">
                            {{ $video->name }}
                        </div>
                        @endif
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
            
            {{-- PDF đính kèm --}}
            @if($pdfs->count())
            <section class="post-attachments-pdfs" style="margin:40px 0;">
                <h2 style="font-size:20px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:3px solid #F37322;">📄 Tài liệu đính kèm</h2>
                <div style="display:grid;gap:16px;">
                    @foreach($pdfs as $pdf)
                    <div style="border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;background:#fff;">
                        <iframe src="{{ $pdf->url }}" style="width:100%;height:600px;border:0;display:block;"></iframe>
                        <div style="padding:12px 16px;background:#f9fafb;border-top:1px solid #e5e7eb;display:flex;align-items:center;justify-content:space-between;">
                            <span style="font-size:14px;font-weight:600;color:#1a1a1a;">{{ $pdf->name }}</span>
                            <a href="{{ $pdf->url }}" download target="_blank" 
                               style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#F37322;color:#fff;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;transition:background .2s;">
                                <i class="fa-solid fa-download"></i> Tải về
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </section>
            @endif
        @endif
    </article>

    {{-- Cột phải: Sidebar bài viết liên quan --}}
    <aside style="position:sticky;top:100px;">
        <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:24px;box-shadow:0 4px 12px rgba(0,0,0,0.08);">
            <h2 style="font-size:18px;font-weight:700;color:#1a1a1a;margin:0 0 20px;padding-bottom:12px;border-bottom:2px solid #F37322;">📰 Tin tức liên quan</h2>
            @if($related->count())
                <div style="display:flex;flex-direction:column;gap:16px;">
                    @foreach($related as $item)
                    <article style="display:flex;gap:12px;padding-bottom:16px;border-bottom:1px solid #f0f0f0;">
                        <a href="{{ route('news.show',$item->slug) }}" style="flex-shrink:0;width:90px;height:70px;border-radius:6px;overflow:hidden;background:#f5f5f5;display:flex;align-items:center;justify-content:center;">
                            @if($item->featuredImage)
                                <img src="{{ $item->featuredImage->url }}" alt="{{ $item->title }}" style="width:100%;height:100%;object-fit:cover;">
                            @else
                                <span style="font-size:28px;">📰</span>
                            @endif
                        </a>
                        <div style="flex:1;min-width:0;">
                            <h3 style="margin:0 0 6px;font-size:14px;line-height:1.4;"><a href="{{ route('news.show',$item->slug) }}" style="color:#1a1a1a;text-decoration:none;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">{{ $item->title }}</a></h3>
                            <div style="display:flex;align-items:center;gap:10px;font-size:12px;color:#999;">
                                <span><i class="fa-regular fa-calendar"></i> {{ $item->published_at->format('d/m/Y') }}</span>
                                <span><i class="fa-regular fa-eye"></i> {{ $item->views }}</span>
                            </div>
                        </div>
                    </article>
                    @endforeach
                </div>
                <a href="{{ route('news.index', ['category' => $post->newsCategory?->slug]) }}" 
                   style="display:block;margin-top:16px;text-align:center;padding:10px;background:#f9fafb;color:#F37322;border-radius:6px;font-size:13px;font-weight:600;text-decoration:none;transition:background .2s;">
                    Xem tất cả <i class="fa-solid fa-arrow-right"></i>
                </a>
            @else
                <p style="color:#999;font-size:14px;text-align:center;margin:20px 0;">Chưa có bài viết liên quan</p>
            @endif
        </div>
    </aside>

</div>
@if($related->count())<section class="section cream"><div class="container"><div class="section-head"><div><span class="eyebrow">Có thể bạn quan tâm</span><h2>Bài viết mới</h2></div></div><div class="article-grid">@foreach($related as $item)<article class="article-card"><a class="article-image" href="{{ route('news.show',$item->slug) }}">@if($item->featuredImage)<img src="{{ $item->featuredImage->url }}">@else<span>🌱</span>@endif</a><div><small>{{ $item->published_at->format('d.m.Y') }}</small><h3><a href="{{ route('news.show',$item->slug) }}">{{ $item->title }}</a></h3><a class="read-more" href="{{ route('news.show',$item->slug) }}">Xem chi tiết →</a></div></article>@endforeach</div></div></section>@endif
<script>
document.addEventListener('DOMContentLoaded', function () {
    const content = document.getElementById('post-content-detail');
    const toc = document.getElementById('post-toc');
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
