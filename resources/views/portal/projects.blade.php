@extends('layouts.app')
@section('title','Dự án đã nộp')
@section('content')
<section class="portal-page portal-project-list"><div class="container">
<header><div><h1>Dự án đã nộp</h1><p>Xin chào, {{ auth('submitter')->user()->name }}</p></div><form method="post" action="{{ route('portal.logout') }}">@csrf<button>Đăng xuất</button></form></header>
<div class="portal-projects">@forelse($projects as $p)
 <a href="{{ route('portal.show',[$p->competition,$p->id]) }}">
  @if(filled($p->data['team_image']??null))<img class="portal-project-image" src="/storage/{{ ltrim($p->data['team_image'],'/') }}" alt="Ảnh đội thi {{ $p->title }}">@else<div class="portal-project-image empty"><i class="fa-regular fa-image"></i><span>Chưa có ảnh đội thi</span></div>@endif
  <div class="portal-project-body"><small>{{ $p->competition->name }}</small><h2>{{ $p->title }}</h2><p>Mã: {{ $p->code }} · Nộp lúc {{ date('d/m/Y H:i',strtotime($p->submitted_at)) }}</p><span>{{ $p->status==='submitted'?'Đã nộp':$p->status }}</span></div>
 </a>
@empty<p>Chưa có dự án nào.</p>@endforelse</div>
</div></section>
@endsection
