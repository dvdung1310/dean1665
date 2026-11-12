@extends('layouts.admin')
@section('title', 'Tổng quan')
@section('content')
<div class="admin-title"><div><h1>Tổng quan</h1><p>Tình hình website hôm nay.</p></div></div>
<div class="stats dashboard-stats">
    @if(auth()->user()->hasPermission('news.view'))<a href="{{ route('admin.posts.index') }}"><article><span><i class="fa-regular fa-newspaper"></i></span><div><b>{{ $posts }}</b><small>Bài viết</small></div><i class="fa-solid fa-arrow-right stat-arrow"></i></article></a>@endif
    @if(collect(['news.create','news.edit','honors.manage','videos.manage'])->contains(fn($p)=>auth()->user()->hasPermission($p)))<a href="{{ route('admin.media.index') }}"><article><span><i class="fa-regular fa-image"></i></span><div><b>{{ $media }}</b><small>Ảnh trong thư viện</small></div><i class="fa-solid fa-arrow-right stat-arrow"></i></article></a>@endif
</div>
@endsection
