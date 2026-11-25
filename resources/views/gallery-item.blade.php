@extends('layouts.app')
@section('title', $item->title . ' - ' . $galleryCategory->title)
@section('content')

<section class="page-breadcrumb">
    <div class="container">
        <a href="{{ route('home') }}">Trang nhất</a>
        <span>//</span>
        <a href="{{ route('gallery') }}">Hình ảnh</a>
        <span>//</span>
        <a href="{{ route('gallery.category', $galleryCategory) }}">{{ $galleryCategory->title }}</a>
        <span>//</span>
        <span>{{ $item->title }}</span>
    </div>
</section>

<section style="padding: 48px 0;">
    <div class="container">
        <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 32px; text-align: center; text-transform: uppercase; letter-spacing: 0.5px;">{{ $item->title }}</h1>

        @php
            $photos = $item->photos->filter(fn($p) => $p->media);
            $allPhotos = collect();
            if ($item->image) $allPhotos->push(['url' => $item->image->url, 'title' => $item->title]);
            foreach ($photos as $p) $allPhotos->push(['url' => $p->media->url, 'title' => $item->title]);
        @endphp

        @if($allPhotos->isEmpty())
            <p style="color: #666;">Chưa có ảnh nào.</p>
        @else
            <div class="gi-grid">
                @foreach($allPhotos as $index => $photo)
                <div class="gi-card" onclick="openLightbox({{ $index }})">
                    <div class="gi-img">
                        <img src="{{ $photo['url'] }}" alt="{{ $photo['title'] }}">
                    </div>
                    <div class="gi-overlay">
                        <div class="gi-rw">
                            <span class="gi-rv gi-r1"></span>
                            <span class="gi-rv gi-r2"></span>
                            <span class="gi-rv gi-r3"></span>
                            <div class="gi-icon">
                                <i class="fa-regular fa-image"></i>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<style>
.gi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
}
@media (max-width: 900px) {
    .gi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 560px) {
    .gi-grid {
        grid-template-columns: 1fr;
    }
}
.gi-card {
    position: relative;
    aspect-ratio: 4/3;
    cursor: pointer;
    border-radius: 12px;
    overflow: hidden;
    background: #111;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    transition: box-shadow .35s ease;
}
.gi-card:hover {
    box-shadow: 0 8px 24px rgba(0,0,0,0.18);
}
.gi-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}
.gi-img img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .4s cubic-bezier(0.25, 1, 0.5, 1);
}
.gi-card:hover .gi-img img {
    transform: scale(1.06);
}
.gi-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity .35s ease;
    z-index: 2;
    cursor: pointer;
}
.gi-card:hover .gi-overlay {
    opacity: 1;
}
.gi-rw {
    position: relative;
    width: 68px;
    height: 68px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: translateY(35px) scale(0.88);
    transition: transform .4s cubic-bezier(0.16, 1, 0.3, 1), opacity .35s ease;
    pointer-events: none;
}
.gi-card:hover .gi-rw {
    opacity: 1;
    transform: translateY(0) scale(1);
}
.gi-rv {
    position: absolute;
    top: 0;
    left: 0;
    width: 68px;
    height: 68px;
    border-radius: 50% !important;
    border: 2px solid rgba(255, 255, 255, 0.85);
    background: rgba(255, 255, 255, 0.08);
    box-sizing: border-box;
    pointer-events: none;
    opacity: 0;
}
.gi-card:hover .gi-rv {
    animation: gi-wave 2.2s cubic-bezier(0.1, 0.45, 0.25, 1) infinite;
}
.gi-card:hover .gi-r1 {
    animation-delay: 0s;
}
.gi-card:hover .gi-r2 {
    animation-delay: 0.65s;
}
.gi-card:hover .gi-r3 {
    animation-delay: 1.3s;
}
@keyframes gi-wave {
    0% {
        transform: scale(1);
        opacity: 0.85;
    }
    45% {
        opacity: 0.5;
    }
    100% {
        transform: scale(2.2);
        opacity: 0;
    }
}
.gi-icon {
    position: relative;
    z-index: 2;
    width: 68px;
    height: 68px;
    border-radius: 50% !important;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
    flex-shrink: 0;
}
.gi-icon i {
    font-size: 26px;
    color: #ff6f00;
    line-height: 1;
}
</style>

{{-- Lightbox --}}
<div id="lightbox" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;width:100vw;height:100vh;background:rgba(0,0,0,0.93);z-index:9999;align-items:center;justify-content:center;">
    <button onclick="closeLightbox()" style="position:absolute;top:16px;right:20px;background:none;border:none;color:#fff;font-size:36px;cursor:pointer;line-height:1;z-index:1;">&times;</button>

    <button onclick="prevPhoto()" id="lb-prev"
        style="position:absolute;left:16px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,0.15);border:none;color:#fff;width:48px;height:48px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
        <i class="fa-solid fa-chevron-left"></i>
    </button>

    <div style="display:flex;flex-direction:column;align-items:center;gap:14px;max-width:92vw;max-height:92vh;">
        <img id="lb-img" src="" alt=""
            style="max-width:92vw;max-height:85vh;width:auto;height:auto;object-fit:contain;border-radius:8px;display:block;">
        <p id="lb-counter" style="margin:0;color:rgba(255,255,255,0.5);font-size:13px;"></p>
    </div>

    <button onclick="nextPhoto()" id="lb-next"
        style="position:absolute;right:16px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,0.15);border:none;color:#fff;width:48px;height:48px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;">
        <i class="fa-solid fa-chevron-right"></i>
    </button>
</div>

<script>
const lbPhotos = @json($allPhotos->values());
let lbIndex = 0;

function openLightbox(index) {
    lbIndex = index;
    render();
    document.getElementById('lightbox').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').style.display = 'none';
    document.body.style.overflow = '';
}

function render() {
    const p = lbPhotos[lbIndex];
    document.getElementById('lb-img').src = p.url;
    document.getElementById('lb-img').alt = p.title;
    document.getElementById('lb-counter').textContent = (lbIndex + 1) + ' / ' + lbPhotos.length;
    document.getElementById('lb-prev').style.display = lbIndex === 0 ? 'none' : 'flex';
    document.getElementById('lb-next').style.display = lbIndex === lbPhotos.length - 1 ? 'none' : 'flex';
}

function prevPhoto() { if (lbIndex > 0) { lbIndex--; render(); } }
function nextPhoto() { if (lbIndex < lbPhotos.length - 1) { lbIndex++; render(); } }

document.getElementById('lightbox').addEventListener('click', function(e) {
    if (e.target === this) closeLightbox();
});

document.addEventListener('keydown', function(e) {
    if (document.getElementById('lightbox').style.display === 'none') return;
    if (e.key === 'ArrowLeft') prevPhoto();
    if (e.key === 'ArrowRight') nextPhoto();
    if (e.key === 'Escape') closeLightbox();
});
</script>

@endsection
