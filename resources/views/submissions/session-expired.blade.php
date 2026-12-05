@extends('layouts.app')

@section('title', 'Phiên nộp bài đã hết hạn')

@section('content')
    <main style="max-width: 640px; margin: 48px auto; padding: 0 16px">
        <h1>Phiên nộp bài đã hết hạn</h1>
        <p>{{ $message }}</p>
        <a href="{{ $reloadUrl }}">Tải lại trang nộp bài</a>
    </main>
@endsection
