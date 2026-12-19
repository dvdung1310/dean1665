@extends('layouts.app')

@section('title', 'Vinh danh - Dean1665')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/honors.css') }}">
@endpush

@section('content')

<section class="honors-breadcrumb">
    <div class="container">
        <a href="{{ route('home') }}">Trang chủ</a> // <span>Vinh danh</span>
    </div>
</section>
<section class="honors-hero" aria-labelledby="honors-hero-title">
    <div class="honors-hero-grid">
        <div class="honors-hero-copy">
            <span class="honors-hero-label">Đề án 1665 · Dấu ấn khởi nghiệp</span>
            <h1 id="honors-hero-title">Vinh danh <em>những dấu ấn khởi nghiệp</em></h1>
            <p>Ghi nhận các dự án, đơn vị và cá nhân tiêu biểu đã góp phần lan tỏa tinh thần sáng tạo và khát vọng lập nghiệp của học sinh, sinh viên Việt Nam.</p>
            @if($years->isNotEmpty())
            <nav class="honors-hero-years" aria-label="Chọn năm vinh danh">@foreach($years as $year)<a href="#nam-{{ $year }}">Năm {{ $year }}</a>@endforeach</nav>
            @endif
        </div>
        <img class="honors-hero-trophy" src="{{ asset('images/brand/vinh-danh-trophy.webp') }}" width="220" height="188" alt="" aria-hidden="true">
    </div>
</section>
@push('styles')
<style>
.honors-hero{position:relative;overflow:hidden;padding:56px 0;color:#fff;background:linear-gradient(180deg,rgba(255,255,255,.035),rgba(0,0,0,.09)),linear-gradient(90deg,#051c45 0%,#082863 24%,#0b3277 50%,#0d3a87 88%,#0b3d91 100%)}
.honors-hero-grid{width:min(1160px,calc(100% - 40px));margin:auto;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:40px}
.honors-hero-label{display:inline-flex;align-items:center;gap:14px;color:#f0c27f;font:700 14px/1.4 'Be Vietnam Pro',sans-serif;letter-spacing:.08em;text-transform:uppercase}
.honors-hero-label::before{content:"";width:26px;height:2px;background:currentColor}
.honors-hero h1{margin:16px 0 18px;color:#fff;font:700 clamp(30px,3.4vw,48px)/1.22 'Be Vietnam Pro',sans-serif;letter-spacing:-.035em;text-wrap:balance}
/* Ghi đè quy tắc toàn trang (một font, góc vuông) riêng cho khối này */
#honors-hero-title em{display:block;color:#f2c98a;font-family:Lora,Georgia,serif!important;font-style:italic;font-weight:600;font-size:1.02em;letter-spacing:-.01em}
.honors-hero-copy p{max-width:680px;margin:0;color:rgba(255,255,255,.86);font:400 clamp(15px,1.1vw,17px)/1.85 'Be Vietnam Pro',sans-serif}
.honors-hero-years{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.honors-hero-years a{padding:10px 18px;border:1px solid rgba(243,198,139,.55);border-radius:10px!important;color:#f3c68b;font:700 14px/1.2 'Be Vietnam Pro',sans-serif;text-decoration:none;transition:background .2s,color .2s}
.honors-hero-years a:first-child,.honors-hero-years a:hover{background:#f3c68b;border-color:#f3c68b;color:#0b3d91}
.honors-hero-trophy{display:block;width:clamp(170px,17vw,240px);height:auto;-webkit-mask-image:radial-gradient(ellipse 50% 50% at 50% 50%,#000 62%,transparent 100%);mask-image:radial-gradient(ellipse 50% 50% at 50% 50%,#000 62%,transparent 100%)}
.honors-year-title{scroll-margin-top:110px}
@media(max-width:768px){.honors-hero{padding:40px 0}.honors-hero-grid{grid-template-columns:1fr;gap:20px}.honors-hero-trophy{display:none}.honors-hero-label{font-size:12px;gap:10px}.honors-hero-label::before{width:18px}}
</style>
@endpush
<section class="honors-onor">
    <div class="container">
        @forelse($years as $year)
        <div class="honors-year-title" id="nam-{{ $year }}">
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
