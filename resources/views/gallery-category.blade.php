@extends('layouts.app')
@section('title', $galleryCategory->title)
@section('content')

<section class="page-breadcrumb">
    <div class="container">
        <a href="{{ route('home') }}">Trang nhất</a>
        <span>//</span>
        <a href="{{ route('gallery') }}">Hình ảnh</a>
        <span>//</span>
        <span>{{ $galleryCategory->title }}</span>
    </div>
</section>

<section style="padding: 48px 0;">
    <div class="container">
        <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 32px; text-align: center; text-transform: uppercase; letter-spacing: 0.5px;">{{ $galleryCategory->title }}</h1>
        @if($items->isEmpty())
            <p style="color: #666;">Chưa có ảnh nào trong danh mục này.</p>
        @else
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
            @foreach($items as $index => $item)
            <a href="{{ route('gallery.item', [$galleryCategory, $item]) }}"
                style="text-decoration:none;border-radius: 12px; overflow: hidden; background: #000; box-shadow: 0 2px 12px rgba(0,0,0,0.08); position: relative; display:block;">
                <div style="aspect-ratio: 4/3; overflow: hidden; position: relative;">
                    @if($item->image)
                        <img src="{{ $item->image->url }}" alt="{{ $item->title }}"
                            style="width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s;"
                            onmouseover="this.style.transform='scale(1.05)'"
                            onmouseout="this.style.transform='scale(1)'">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#f1f4f8;">
                            <i class="fa-regular fa-image" style="font-size: 48px; color: #ccc;"></i>
                        </div>
                    @endif
                    <div style="position:absolute;bottom:0;left:0;right:0;padding:28px 16px 14px;background:linear-gradient(to top, rgba(0,0,0,0.75) 0%, rgba(0,0,0,0) 100%);">
                        <p style="margin:0;font-weight:700;font-size:14px;color:#fff;line-height:1.4;text-transform:uppercase;letter-spacing:0.3px;text-align:center;">{{ $item->title }}</p>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
        @endif
    </div>
</section>

@endsection
