@extends('layouts.app')
@section('title','Dự án của tôi')
@section('content')
<section class="portal-page portal-project-list"><div class="container">
<header><div><h1>Dự án của tôi</h1><p>Xin chào, {{ auth('submitter')->user()->name }}</p></div><form method="post" action="{{ route('portal.logout') }}">@csrf<button>Đăng xuất</button></form></header>
<div class="portal-projects">@forelse($projects as $p)
 <article class="portal-project-card">
 <a href="{{ route('portal.show',[$p->competition,$p->id]) }}">
  @if(filled($p->data['team_image']??null))<img class="portal-project-image" src="{{ \App\Support\ProjectAttachment::url($p->data['team_image']) }}" alt="Ảnh đội thi {{ $p->title }}">@else<div class="portal-project-image empty"><i class="fa-regular fa-image"></i><span>Chưa có ảnh đội thi</span></div>@endif
  <div class="portal-project-body"><small>{{ $p->competition->name }}</small><h2>{{ $p->title }}</h2><p>Mã: {{ $p->code }} @if($p->submitted_at)· Nộp lúc {{ date('d/m/Y H:i',strtotime($p->submitted_at)) }}@endif</p><span>{{ ['draft'=>'Nháp','submitted'=>'Nộp chính thức','reviewed'=>'Thẩm định'][$p->status]??'Đã lưu' }}</span></div>
 </a>
 @if($p->competition->acceptsProjectEdits() && $p->status!=='reviewed')
  <a class="portal-project-edit-link" href="{{ route('portal.edit', [$p->competition, $p->id]) }}"><i class="fa-solid fa-pen" aria-hidden="true"></i> Sửa dự án</a>
 @endif
 </article>
@empty<p>Chưa có dự án nào.</p>@endforelse</div>
</div></section>
@endsection
