@extends('layouts.app')
@section('title','Hình ảnh')
@section('content')

<section class="page-breadcrumb">
    <div class="container">
        <a href="{{ route('home') }}">Trang nhất</a>
        <span>//</span>
        <span>Hình ảnh</span>
    </div>
</section>

<section style="padding: 48px 0;">
    <div class="container">
        <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 32px;">Hình ảnh</h1>

        @if($categories->isEmpty())
            <p style="color: #666;">Chưa có danh mục hình ảnh nào.</p>
        @else
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
            @foreach($categories as $category)
            <a href="{{ route('gallery.category', $category) }}" style="text-decoration:none;color:inherit;display:block;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 2px 12px rgba(0,0,0,0.08);transition:transform .25s,box-shadow .25s;"
                onmouseover="this.style.transform='translateY(-4px)';this.style.boxShadow='0 8px 24px rgba(0,0,0,0.13)'"
                onmouseout="this.style.transform='';this.style.boxShadow='0 2px 12px rgba(0,0,0,0.08)'">
                <div style="aspect-ratio: 4/3; overflow: hidden; background: #f1f4f8;">
                    @if($category->image)
                        <img src="{{ $category->image->url }}" alt="{{ $category->title }}"
                            style="width: 100%; height: 100%; object-fit: cover; display: block;">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                            <i class="fa-regular fa-image" style="font-size: 48px; color: #ccc;"></i>
                        </div>
                    @endif
                </div>
                <div style="padding: 14px 16px;">
                    <p style="margin: 0; font-weight: 600; font-size: 15px; color: #1d2a22;">{{ $category->title }}</p>
                </div>
            </a>
            @endforeach
        </div>
        @endif
    </div>
</section>

@endsection
