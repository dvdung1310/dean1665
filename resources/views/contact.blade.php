@extends('layouts.app')
@section('title', 'Liên hệ')
@section('content')

@php
$contactAddress = setting('contact.address', 'Số 10 Đại Cồ Việt, Hà Nội');
$contactPhone = setting('contact.phone', '024-38691944');
$contactEmail = setting('contact.email', 'info@dean1665.vn');
$contactMapEmbed = setting('contact.map_embed', '');
$contactDescription = setting('contact.description', 'Với kinh nghiệm hoạt động trong lĩnh vực nông sản, chúng tôi cam kết mang đến sản phẩm chất lượng cao, phục vụ nhu cầu khách hàng. Hãy liên hệ với chúng tôi ngay hôm nay!');

// Default map if no embed set
if (empty($contactMapEmbed)) {
$contactMapEmbed = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3724.4868890234!2d105.8253844!3d21.0122287!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135ab8c600bfc3d%3A0x68130c2a66c1aa4c!2zVHLGsOG7nW5nIMSQ4bqhaSBo4buNYyBOZ29haSBUaMawxqFuZw!5e0!3m2!1svi!2s!4v1234567890123" frameborder="0" allowfullscreen loading="lazy"></iframe>';
}
@endphp

<style>
.contact-page{padding:40px 0 64px;background:#f5f7fb}
.contact-head{margin:0 0 24px}
.contact-head span{color:#ef7424;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.contact-head h1{margin:6px 0 8px;color:#0f2148;font-size:34px;font-weight:800;line-height:1.25}
.contact-head p{max-width:760px;margin:0;color:#5b6577;font-size:15px;line-height:1.7}
.contact-cards{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:0 0 24px}
.contact-card{display:flex;align-items:center;gap:14px;min-width:0;padding:18px 20px;border:1px solid #e1e7f0!important;border-radius:12px!important;background:#fff;color:inherit;text-decoration:none;transition:border-color .2s,box-shadow .2s}
a.contact-card:hover,a.contact-card:focus-visible{border-color:#ef7424!important;box-shadow:0 8px 22px #0f21481a}
.contact-card>i{flex:none;display:grid;place-items:center;width:46px;height:46px;border-radius:12px!important;background:#fff1e8;color:#ef7424;font-size:19px}
.contact-card span{display:grid;gap:3px;min-width:0}
.contact-card small{color:#7a8496;font-size:12.5px;font-weight:600}
.contact-card b{color:#0f2148;font-size:15px;line-height:1.45;overflow-wrap:anywhere}
.contact-grid{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:24px;align-items:start}
.contact-main{display:grid;gap:24px;min-width:0}
.contact-box{padding:24px;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#fff}
.contact-box>h2{display:flex;align-items:center;gap:12px;margin:0 0 18px;color:#0f2148;font-size:20px;font-weight:800}
.contact-box>h2>i{flex:none;display:grid;place-items:center;width:38px;height:38px;border-radius:10px!important;background:#eaf0fb;color:#0b3d91;font-size:16px}
.contact-box>h2>i.is-hot{background:linear-gradient(135deg,#ff9a3d,#ef4f24);color:#fff}
.contact-map{height:300px;overflow:hidden;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#e9eef5}
.contact-map iframe{display:block;width:100%;height:100%;border:0}
.contact-form .field{margin-bottom:16px}
.contact-form .field-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.contact-form label{display:block;margin-bottom:6px;color:#344054;font-size:13.5px;font-weight:600}
.contact-form label em{color:#d92d20;font-style:normal}
.contact-form .field :is(input,select,textarea){box-sizing:border-box;width:100%;height:46px;padding:0 14px;border:1px solid #cfd8e5!important;border-radius:8px!important;background:#fff!important;color:#101828!important;font:inherit;font-size:14.5px;transition:border-color .2s,box-shadow .2s}
.contact-form .field textarea{height:auto;min-height:140px;padding:12px 14px;line-height:1.6;resize:vertical}
.contact-form .field :is(input,select,textarea):focus{outline:0;border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7}
.contact-form .field [aria-invalid=true]{border-color:#f04438!important}
.contact-form .field-error{display:block;margin-top:5px;color:#b42318;font-size:12.5px}
.contact-notice{display:flex;align-items:center;gap:10px;margin:0 0 18px;padding:13px 16px;border:1px solid #abefc6!important;border-radius:10px!important;background:#ecfdf3;color:#067647;font-size:14.5px;font-weight:600}
.contact-notice.is-error{border-color:#fecdca!important;background:#fef3f2;color:#b42318}
.contact-form__foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;margin-top:4px}
.contact-form .btn-submit{display:inline-flex;align-items:center;justify-content:center;gap:10px;min-width:180px;height:48px;margin-left:auto;padding:0 28px;border:0;border-radius:8px!important;background:#ef7424;color:#fff;font:inherit;font-size:15px;font-weight:700;cursor:pointer;transition:background .2s}
.contact-form .btn-submit:hover:not(:disabled){background:#d95c12}
.contact-form .btn-submit:disabled{opacity:.7;cursor:not-allowed}
.contact-form .spinner{display:none;width:16px;height:16px;border:2px solid #ffffff55!important;border-top-color:#fff!important;border-radius:50%!important;animation:contact-spin .6s linear infinite}
.contact-form .btn-submit.loading .spinner{display:inline-block}.contact-form .btn-submit.loading .fa-paper-plane{display:none}
@keyframes contact-spin{to{transform:rotate(360deg)}}
.related-posts{position:sticky;top:24px;min-width:0}
.related-post{display:flex;gap:12px;padding:12px 0;border-top:1px solid #edf1f6!important}
.related-post:first-of-type{padding-top:0;border-top:0!important}
.related-post:last-child{padding-bottom:0}
.related-post__thumb{position:relative;flex:none;width:96px;height:70px;overflow:hidden;border-radius:8px!important;background:#eaf0fb;color:#0b3d91;text-decoration:none}
.related-post__thumb img{display:block;width:100%;height:100%;object-fit:cover}
.related-post__thumb>i{display:grid;place-items:center;width:100%;height:100%;font-size:24px;opacity:.6}
.related-post__rank{position:absolute;top:0;left:0;min-width:22px;padding:0 5px;border-radius:0 0 8px 0!important;background:#0b3d91;color:#fff;font-size:11.5px;font-weight:800;line-height:20px;text-align:center}
.related-post:nth-of-type(-n+3) .related-post__rank{background:#ef7424}
.related-post h3{margin:0 0 6px;font-size:14px;font-weight:700;line-height:1.45}
.related-post h3 a{display:-webkit-box;overflow:hidden;color:#17233d;text-decoration:none;-webkit-line-clamp:2;-webkit-box-orient:vertical}
.related-post h3 a:hover{color:#ef7424}
.related-post time{color:#7a8496;font-size:12px}
.related-empty{display:grid;justify-items:center;gap:10px;margin:0;padding:22px 0;color:#7a8496;font-size:14px}
.related-empty i{color:#b9c5d8;font-size:30px}
@media(max-width:1024px){.contact-grid{grid-template-columns:minmax(0,1fr)}.related-posts{position:static}}
@media(max-width:768px){.contact-page{padding:26px 0 44px}.contact-head h1{font-size:27px}.contact-cards{grid-template-columns:minmax(0,1fr);gap:10px}.contact-card{padding:14px 16px}.contact-box{padding:18px 16px}.contact-map{height:240px}}
@media(max-width:560px){.contact-form .field-row{grid-template-columns:minmax(0,1fr);gap:0}.contact-form .btn-submit{width:100%}}
</style>

<section class="contact-page">
<div class="container">
    <header class="contact-head">
        <span>Liên hệ</span>
        <h1>Kết nối với chúng tôi</h1>
        <p>{{ $contactDescription }}</p>
    </header>

    <div class="contact-cards">
        <div class="contact-card"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><small>Địa chỉ</small><b>{{ $contactAddress }}</b></span></div>
        <a class="contact-card" href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}"><i class="fa-solid fa-phone" aria-hidden="true"></i><span><small>Điện thoại</small><b>{{ $contactPhone }}</b></span></a>
        <a class="contact-card" href="mailto:{{ $contactEmail }}"><i class="fa-solid fa-envelope" aria-hidden="true"></i><span><small>Email</small><b>{{ $contactEmail }}</b></span></a>
    </div>

    <div class="contact-grid">
        <div class="contact-main">
            <section class="contact-box">
                <h2><i class="fa-regular fa-comment-dots" aria-hidden="true"></i> Gửi phản hồi</h2>

                @if(session('contact_success'))
                <div class="contact-notice success-msg" role="status"><i class="fa-solid fa-circle-check"></i><span>{{ session('contact_success') }}</span></div>
                @endif
                @if($errors->any())
                <div class="contact-notice is-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
                @endif

                <form class="contact-form" method="POST" action="{{ route('contact.store') }}">
                    @csrf
                    <div class="field-row">
                        <div class="field">
                            <label for="contact-name">Họ và tên <em>*</em></label>
                            <input id="contact-name" type="text" name="name" value="{{ old('name') }}" placeholder="Nhập họ và tên" autocomplete="name" required @error('name') aria-invalid="true" @enderror>
                            @error('name')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="contact-phone">Điện thoại <em>*</em></label>
                            <input id="contact-phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="Nhập số điện thoại" autocomplete="tel" inputmode="tel" required @error('phone') aria-invalid="true" @enderror>
                            @error('phone')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="contact-email">Email</label>
                            <input id="contact-email" type="email" name="email" value="{{ old('email') }}" placeholder="Nhập email" autocomplete="email" @error('email') aria-invalid="true" @enderror>
                            @error('email')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="contact-address">Địa chỉ</label>
                            <input id="contact-address" type="text" name="address" value="{{ old('address') }}" placeholder="Nhập địa chỉ">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="contact-subject">Chủ đề</label>
                            <select id="contact-subject" name="subject">
                                <option value="">Chủ đề bạn quan tâm</option>
                                @foreach(['Hỏi về sản phẩm', 'Hợp tác kinh doanh', 'Khiếu nại', 'Khác'] as $subject)
                                <option value="{{ $subject }}" @selected(old('subject') === $subject)>{{ $subject }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="contact-title">Tiêu đề</label>
                            <input id="contact-title" type="text" name="title" value="{{ old('title') }}" placeholder="Nhập tiêu đề">
                        </div>
                    </div>
                    <div class="field">
                        <label for="contact-message">Nội dung <em>*</em></label>
                        <textarea id="contact-message" name="message" rows="6" placeholder="Nội dung bạn muốn gửi" required @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                        @error('message')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="contact-form__foot">
                        <div>
                            <div class="g-recaptcha" data-sitekey="{{ env('RECAPTCHA_SITE_KEY') }}"></div>
                            @error('g-recaptcha-response')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn-submit"><span class="spinner"></span><i class="fa-solid fa-paper-plane" aria-hidden="true"></i><span class="btn-text">Gửi đi</span></button>
                    </div>
                </form>
            </section>

            <div class="contact-map">{!! $contactMapEmbed !!}</div>
        </div>

        <aside class="related-posts">
            <section class="contact-box">
                <h2><i class="fa-solid fa-fire is-hot" aria-hidden="true"></i> Tin xem nhiều</h2>
                @php($popularPosts = \App\Models\Post::with('featuredImage')->published()->orderBy('views', 'desc')->take(10)->get())
                @forelse($popularPosts as $item)
                <article class="related-post">
                    <a class="related-post__thumb" href="{{ route('news.show', $item->slug) }}" tabindex="-1" aria-hidden="true">
                        @if($item->featuredImage)<img src="{{ $item->featuredImage->url }}" alt="" loading="lazy">@else<i class="fa-regular fa-newspaper"></i>@endif
                        <span class="related-post__rank">{{ $loop->iteration }}</span>
                    </a>
                    <div>
                        <h3><a href="{{ route('news.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <time datetime="{{ $item->published_at->toDateString() }}"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $item->published_at->format('d/m/Y') }}</time>
                    </div>
                </article>
                @empty
                <p class="related-empty"><i class="fa-regular fa-newspaper" aria-hidden="true"></i> Chưa có bài viết</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>
</section>

@endsection

@push('scripts')
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.contact-form');
        const submitBtn = form?.querySelector('.btn-submit');

        if (form && submitBtn) {
            form.addEventListener('submit', function(e) {
                // Add loading state
                submitBtn.disabled = true;
                submitBtn.classList.add('loading');

                const btnText = submitBtn.querySelector('.btn-text');
                if (btnText) {
                    btnText.textContent = 'Đang gửi...';
                }
            });
        }

        // Show success message if exists
        const successMsg = document.querySelector('.success-msg');
        if (successMsg) {
            // Scroll to message
            successMsg.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            // Auto hide after 8 seconds
            setTimeout(() => {
                successMsg.style.opacity = '0';
                successMsg.style.transition = 'opacity 0.5s';
                setTimeout(() => successMsg.remove(), 500);
            }, 8000);
        }
    });
</script>
@endpush