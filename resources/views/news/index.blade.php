@extends('layouts.app')
@section('title','Tin tức & Sự kiện')
@push('styles')
<style>
.news-page{padding:40px 0 64px;background:#f5f7fb}
.news-head{margin:0 0 22px}
.news-head span{color:#ef7424;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.news-head h1{margin:6px 0 8px;color:#0f2148;font-size:34px;font-weight:800;line-height:1.25}
.news-head p{max-width:760px;margin:0;color:#5b6577;font-size:15px;line-height:1.7}
.news-tools{display:flex;align-items:flex-start;justify-content:space-between;gap:14px 24px;margin:0 0 26px}
.news-chips{display:flex;flex-wrap:wrap;gap:8px;min-width:0}
.news-search{flex:0 0 340px;display:flex;height:44px;margin-left:auto;overflow:hidden;border:1px solid #d5deeb!important;border-radius:10px!important;background:#fff}
.news-search:focus-within{border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.news-search input{flex:1;min-width:0;height:100%;padding:0 14px;border:0!important;outline:0;background:transparent!important;box-shadow:none!important;color:#101828;font:inherit;font-size:14.5px}
.news-search button{flex:none;display:inline-flex;align-items:center;gap:8px;padding:0 18px;border:0;background:#ef7424;color:#fff;font:inherit;font-size:14px;font-weight:700;white-space:nowrap;cursor:pointer}
.news-search button:hover{background:#d95c12}
.news-result{display:flex;flex-wrap:wrap;gap:4px 14px;margin:0 0 18px;color:#5b6577;font-size:15px}
.news-result b{color:#0f2148;overflow-wrap:anywhere}
.news-result a{color:#0b3d91;font-weight:700}
.news-chips a{padding:9px 18px;border:1px solid #d5deeb!important;border-radius:999px!important;background:#fff;color:#344054;font-size:14px;font-weight:600;line-height:1.4;text-decoration:none;transition:border-color .15s,color .15s}
.news-chips a:hover{border-color:#0b3d91!important;color:#0b3d91}
.news-chips a.active{border-color:#0b3d91!important;background:#0b3d91;color:#fff}
.news-top{display:grid;grid-template-columns:minmax(0,1.9fr) minmax(0,1fr);gap:22px;margin-bottom:22px}
.news-top__side{display:grid;gap:22px;min-width:0}
.news-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
.news-card{display:flex;flex-direction:column;min-width:0;overflow:hidden;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#fff;transition:border-color .2s,box-shadow .2s}
.news-card:hover{border-color:#ef7424!important;box-shadow:0 12px 28px #0f21481a}
.news-card__image{position:relative;display:block;overflow:hidden;aspect-ratio:16/9;background:#eaf0fb;color:#0b3d91}
.news-card__image img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .35s}
.news-card:hover .news-card__image img{transform:scale(1.04)}
.news-card__image>i{display:grid;place-items:center;width:100%;height:100%;font-size:38px;opacity:.5}
.news-card__body{display:flex;flex:1;flex-direction:column;padding:18px 20px 20px}
.news-card__tag{margin-bottom:8px;color:#c2500c;font-size:12.5px;font-weight:700}
.news-card h2{margin:0 0 8px;font-size:17px;font-weight:700;line-height:1.45}
.news-card h2 a{display:-webkit-box;overflow:hidden;color:#0f2148;text-decoration:none;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.news-card h2 a:hover{color:#ef7424}
.news-card p{display:-webkit-box;overflow:hidden;margin:0 0 14px;color:#5b6577;font-size:14px;line-height:1.65;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.news-card__meta{display:flex;flex-wrap:wrap;gap:4px 16px;margin-top:auto;color:#667085;font-size:12.5px}
.news-card__meta i{margin-right:4px;color:#8d99ad}
.news-card.is-lead .news-card__image{flex:1;min-height:300px}
.news-card.is-lead .news-card__image img{position:absolute;inset:0}
.news-card.is-lead .news-card__body{flex:none;padding:22px 26px 24px}
.news-card.is-lead h2{font-size:25px;font-weight:800;line-height:1.35}
.news-card.is-lead p{font-size:15px}
.news-top__side p{display:none}
.news-top__side .news-card__body{padding:14px 18px 16px}
.news-top__side h2{font-size:16px}
.news-empty{display:grid;justify-items:center;gap:12px;padding:60px 20px;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#fff;color:#5b6577;font-size:15px}
.news-empty i{color:#b9c5d8;font-size:36px}
.news-pages{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:34px}
.news-pages :is(a,span){display:grid;place-items:center;min-width:42px;height:42px;padding:0 12px;border:1px solid #d5deeb!important;border-radius:8px!important;background:#fff;color:#344054;font-size:14px;font-weight:700;text-decoration:none}
.news-pages a:hover{border-color:#0b3d91!important;color:#0b3d91}
.news-pages [aria-current]{border-color:#0b3d91!important;background:#0b3d91;color:#fff}
.news-pages .is-off{opacity:.45}
@media(max-width:1000px){.news-tools{flex-direction:column-reverse;align-items:stretch}.news-search{flex:none;margin-left:0}.news-top{grid-template-columns:minmax(0,1fr)}.news-top__side{grid-template-columns:repeat(2,minmax(0,1fr))}.news-card.is-lead .news-card__image{flex:none;min-height:0}.news-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:640px){
    .news-page{padding:26px 0 44px}.news-head h1{font-size:27px}
    .news-chips{flex-wrap:nowrap;margin-right:-12px;padding-bottom:4px;overflow-x:auto;scrollbar-width:none}.news-chips a{flex:none}
    .news-top,.news-top__side,.news-grid{gap:14px}.news-top{margin-bottom:14px}
    .news-top__side,.news-grid{grid-template-columns:minmax(0,1fr)}
    .news-card.is-lead .news-card__body{padding:16px 18px 18px}.news-card.is-lead h2{font-size:20px}
    /* Bài thường thành hàng ngang cho gọn. */
    .news-card:not(.is-lead){display:grid;grid-template-columns:118px minmax(0,1fr)}
    .news-card:not(.is-lead) .news-card__image{height:100%;min-height:112px;aspect-ratio:auto}
    .news-card:not(.is-lead) .news-card__image img{position:absolute;inset:0}
    .news-card:not(.is-lead) .news-card__body{padding:12px 14px}
    .news-card:not(.is-lead) p{display:none}.news-card:not(.is-lead) h2{font-size:15px}.news-card__tag{margin-bottom:4px;font-size:12px}
}
@media(prefers-reduced-motion:reduce){.news-card,.news-card__image img{transition:none}.news-card:hover .news-card__image img{transform:none}}
</style>
@endpush
@section('content')
@php
    // Trang đầu: một bài lớn và hai bài bên cạnh, còn lại xếp lưới 3 cột.
    $items = $posts->getCollection();
    $hasLead = $search === '' && $posts->onFirstPage() && $items->count() >= 3;
    $rest = $hasLead ? $items->slice(3) : $items;
@endphp
<section class="news-page">
<div class="container">
    <header class="news-head">
        <span>{{ $category ? 'Tin tức & Sự kiện' : 'Cập nhật cùng Dean1665' }}</span>
        @if($category)
        <h1 class="news-category-title">{{ $category->name }}</h1>
        @else
        <h1>Tin tức &amp; Sự kiện</h1>
        <p>Thông tin cuộc thi, hướng dẫn dự thi và kiến thức khởi nghiệp dành cho học sinh, sinh viên.</p>
        @endif
    </header>
    <div class="news-tools">
    @if($categories->isNotEmpty())
    <nav class="news-chips" aria-label="Danh mục tin tức">
        <a href="{{ route('news.index', array_filter(['q' => $search], 'strlen')) }}" @class(['active' => !$category])>Tất cả</a>
        @foreach($categories as $item)
            <a href="{{ route('news.index', array_filter(['category' => $item->slug, 'q' => $search], 'strlen')) }}" @class(['active' => $category && ($category->id === $item->id || $category->parent_id === $item->id)])>{{ $item->name }}</a>
        @endforeach
    </nav>
    @endif
    <form class="news-search" method="get" action="{{ route('news.index') }}" role="search">
        @if($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
        <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ $category ? 'Tìm trong danh mục này…' : 'Tìm tin tức…' }}" aria-label="Từ khóa tìm kiếm">
        <button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Tìm kiếm</button>
    </form>
    </div>
    @if($search !== '')
    <p class="news-result" role="status"><span>Tìm thấy {{ $posts->total() }} bài viết cho <b>“{{ $search }}”</b></span> <a href="{{ route('news.index', $category ? ['category' => $category->slug] : []) }}">Xóa tìm kiếm</a></p>
    @endif
    @if($items->isNotEmpty())
        @if($hasLead)
        <div class="news-top">
            @include('news.card', ['post' => $items[0], 'lead' => true])
            <div class="news-top__side">
                @include('news.card', ['post' => $items[1]])
                @include('news.card', ['post' => $items[2]])
            </div>
        </div>
        @endif
        @if($rest->isNotEmpty())
        <div class="news-grid">@foreach($rest as $post)@include('news.card', ['post' => $post])@endforeach</div>
        @endif
        @if($posts->hasPages())
        <nav class="news-pages" aria-label="Phân trang">
            @if($posts->onFirstPage())<span class="is-off" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>@else<a href="{{ $posts->previousPageUrl() }}" rel="prev" aria-label="Trang trước"><i class="fa-solid fa-chevron-left"></i></a>@endif
            @foreach($posts->linkCollection()->slice(1, -1) as $link)
                @if($link['active'])<span aria-current="page">{{ $link['label'] }}</span>@elseif($link['url'])<a href="{{ $link['url'] }}" aria-label="Trang {{ $link['label'] }}">{{ $link['label'] }}</a>@else<span class="is-off">{{ $link['label'] }}</span>@endif
            @endforeach
            @if($posts->hasMorePages())<a href="{{ $posts->nextPageUrl() }}" rel="next" aria-label="Trang sau"><i class="fa-solid fa-chevron-right"></i></a>@else<span class="is-off" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>@endif
        </nav>
        @endif
    @else
        <div class="news-empty"><i class="fa-regular fa-newspaper" aria-hidden="true"></i>{{ $search !== '' ? 'Không có bài viết phù hợp. Hãy thử từ khóa khác.' : ($category ? 'Danh mục này chưa có bài viết.' : 'Tin tức đang được cập nhật.') }}</div>
    @endif
</div>
</section>
@endsection
