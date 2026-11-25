@extends('layouts.app')

@section('title', 'Vinh danh - Dean1665')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/honors.css') }}">
@endpush

@section('content')
<section class="honors-header">
    <div class="container">
        <div class="honors-header-content">
            <div class="honors-header-left">
                <img src="{{ asset('images/brand/logo-dean.png') }}" alt="Logo" class="honors-logo">
            </div>
            <div class="honors-header-right">
                <div class="honors-partner-logo">
                    <img src="{{ asset('images/brand/logo-main-3.png') }}" alt="Logo đối tác">
                </div>
            </div>
        </div>
    </div>
</section>

<section class="honors-breadcrumb">
    <div class="container">
        <a href="{{ route('home') }}">Trang chủ</a> // <span>Vinh danh</span>
    </div>
</section>
<section class="honors-img">
    <div class="honors-img-bg" style="--honors-bg: url('http://127.0.0.1:8000/images/brand/vinhdanhbg-dung.png');height: 200px;background-repeat: no-repeat;width: 100%;">
        <div class="title-honors-img">
            <p>VINH DANH</p>
        </div>
    </div>
</section>
<section class="honors-onor">
    <div class="container">
        @forelse($years as $year)
        <div class="honors-year-title">
            <h2>NĂM <span class="year-highlight">{{ $year }}</span></h2>
        </div>
        
        <div class="honors-cards-container">
            @foreach($honorTypes as $type)
                @php($honors = $honorsByYear[$year][$type->slug] ?? collect())
                @forelse($honors as $honor)
                <div class="honor-card-box card-{{ $type->slug }}">
                    <a href="{{ route('honors.detail', ['year' => $year, 'type' => $type->slug]) }}" style="text-decoration: none; color: inherit; display: block;">
                        <div class="honor-card-inner">
                            <div class="honor-hexagon-wrapper">
                                <div class="honor-hexagon">
                                    @if($honor->image)
                                    <img src="{{ $honor->image->url }}" alt="{{ $honor->title }}">
                                    @else
                                    <img src="{{ asset('images/brand/artboard-73_1.png') }}" alt="{{ $honor->title }}">
                                    @endif
                                </div>
                                <div class="honor-dots">
                                    <span class="dot dot-1"></span>
                                    <span class="dot dot-2"></span>
                                    <span class="dot dot-3"></span>
                                </div>
                            </div>
                            <div class="honor-card-info">
                                <p class="honor-label">Vinh danh</p>
                                <h3 class="honor-title">{{ strtoupper($honor->title) }}</h3>
                                <p class="honor-desc">{{ $honor->description ?: 'Vinh danh những đóng góp nổi bật' }}</p>
                                <span class="honor-btn">
                                    Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
                @empty
                @if($loop->parent->first)
                <!-- Fallback card nếu loại này chưa có data trong năm này -->
                <div class="honor-card-box card-{{ $type->slug }}">
                    <a href="{{ route('honors.detail', ['year' => $year, 'type' => $type->slug]) }}" style="text-decoration: none; color: inherit; display: block;">
                        <div class="honor-card-inner">
                            <div class="honor-hexagon-wrapper">
                                <div class="honor-hexagon">
                                    <img src="{{ asset('images/brand/artboard-73_1.png') }}" alt="{{ $type->name }}">
                                </div>
                                <div class="honor-dots">
                                    <span class="dot dot-1"></span>
                                    <span class="dot dot-2"></span>
                                    <span class="dot dot-3"></span>
                                </div>
                            </div>
                            <div class="honor-card-info">
                                <p class="honor-label">Vinh danh</p>
                                <h3 class="honor-title">{{ strtoupper($type->name) }}</h3>
                                <p class="honor-desc">Vinh danh các {{ $type->name }} có đóng góp nổi bật</p>
                                <span class="honor-btn">
                                    Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
                @endif
                @endforelse
            @endforeach
        </div>
        @empty
        <!-- Hiển thị mặc định nếu chưa có data năm nào -->
        <div class="honors-year-title">
            <h2>NĂM <span class="year-highlight">{{ date('Y') }}</span></h2>
        </div>
        
        <div class="honors-cards-container">
            @foreach($honorTypes as $type)
            <div class="honor-card-box card-{{ $type->slug }}">
                <a href="{{ route('honors.detail', ['year' => date('Y'), 'type' => $type->slug]) }}" style="text-decoration: none; color: inherit; display: block;">
                    <div class="honor-card-inner">
                        <div class="honor-hexagon-wrapper">
                            <div class="honor-hexagon">
                                <img src="{{ asset('images/brand/artboard-73_1.png') }}" alt="{{ $type->name }}">
                            </div>
                            <div class="honor-dots">
                                <span class="dot dot-1"></span>
                                <span class="dot dot-2"></span>
                                <span class="dot dot-3"></span>
                            </div>
                        </div>
                        <div class="honor-card-info">
                            <p class="honor-label">Vinh danh</p>
                            <h3 class="honor-title">{{ strtoupper($type->name) }}</h3>
                            <p class="honor-desc">Vinh danh các {{ $type->name }} có đóng góp nổi bật</p>
                            <span class="honor-btn">
                                Chi tiết <i class="fa-solid fa-circle-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
        @endforelse
    </div>
</section>
@endsection
