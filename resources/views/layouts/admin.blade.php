<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title') · Quản trị</title>@vite(['resources/css/app.css','resources/js/app.js'])@stack('styles')</head>
<body class="admin-body">
<aside class="admin-side admin-menu-site">
    <button class="admin-side-collapse" type="button" aria-label="Thu gọn menu" title="Thu gọn menu"><i class="fa-regular fa-square-caret-left"></i></button>
    <a class="admin-logo admin-text-logo" href="{{ route(auth()->user()->adminHomeRoute()) }}"><span class="logo-full">Dean1665</span><span class="logo-short">D</span></a>
    <nav class="admin-nav">
        @if(auth()->user()->hasPermission('dashboard.view'))<a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-table-cells-large"></i><span>Tổng quan</span></a>@endif

        @if(auth()->user()->hasPermission('honors.manage'))<a class="admin-nav-link {{ request()->routeIs('admin.honors.*') ? 'active' : '' }}" href="{{ route('admin.honors.index') }}"><i class="fa-solid fa-award"></i><span>Vinh danh</span></a>@endif

        <section class="admin-nav-group {{ request()->routeIs('admin.banners.*') ? 'open' : '' }}">
            <button class="admin-nav-toggle" type="button" aria-expanded="{{ request()->routeIs('admin.banners.*') ? 'true' : 'false' }}"><i class="fa-regular fa-clipboard"></i><span>Nội dung website</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                @if(auth()->user()->hasPermission('honors.manage'))<a class="{{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">Banner</a>@endif
            </div>
        </section>

        @if(auth()->user()->hasPermission('news.view'))
            <section class="admin-nav-group {{ request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'open' : '' }}">
                <button class="admin-nav-toggle" type="button" aria-expanded="{{ request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'true' : 'false' }}"><i class="fa-regular fa-newspaper"></i><span>Tin tức & Sự kiện</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
                <div class="admin-submenu">
                    <a class="{{ request()->routeIs('admin.posts.*') ? 'active' : '' }}" href="{{ route('admin.posts.index') }}">Danh sách bài viết</a>
                    @if(auth()->user()->hasPermission('news.create','news.edit'))<a class="{{ request()->routeIs('admin.news-categories.*') ? 'active' : '' }}" href="{{ route('admin.news-categories.index') }}">Danh mục tin tức</a>@endif
                </div>
            </section>
        @endif

        @if(auth()->user()->hasPermission('honors.manage'))<a class="admin-nav-link {{ request()->routeIs('admin.gallery-categories.*') ? 'active' : '' }}" href="{{ route('admin.gallery-categories.index') }}"><i class="fa-regular fa-images"></i><span>Danh mục ảnh</span></a>@endif

        @if(auth()->user()->hasPermission('contacts.manage'))
            @php
                $newContactsCount = \App\Models\ContactMessage::where('status', 'new')->count();
            @endphp
            <a class="admin-nav-link {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}">
                <i class="fa-regular fa-envelope"></i>
                <span>Liên hệ khách hàng</span>
                @if($newContactsCount > 0)
                    <span class="nav-badge">{{ $newContactsCount }}</span>
                @endif
            </a>
        @endif

        @if(auth()->user()->hasPermission('accounts.manage') || auth()->user()->hasPermission('news.permissions.manage'))<section class="admin-nav-group {{ request()->routeIs('admin.users.*','admin.roles.*') ? 'open' : '' }}"><button class="admin-nav-toggle" type="button" aria-expanded="{{ request()->routeIs('admin.users.*','admin.roles.*') ? 'true' : 'false' }}"><i class="fa-solid fa-user-shield"></i><span>Tài khoản &amp; quyền</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button><div class="admin-submenu">@if(auth()->user()->hasPermission('accounts.manage'))<a class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Tài khoản</a>@endif<a class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">Vai trò &amp; phân quyền</a></div></section>@endif

        <a class="admin-nav-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}" href="{{ route('admin.profile.edit') }}"><i class="fa-regular fa-user"></i><span>Thông tin cá nhân</span></a>

        <section class="admin-nav-group {{ request()->routeIs('admin.media.*','admin.settings.*') ? 'open' : '' }}">
            <button class="admin-nav-toggle" type="button" aria-expanded="{{ request()->routeIs('admin.media.*','admin.settings.*') ? 'true' : 'false' }}"><i class="fa-solid fa-database"></i><span>Hệ thống</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                @if(collect(['news.create','news.edit','honors.manage','videos.manage'])->contains(fn($p)=>auth()->user()->hasPermission($p)))<a class="{{ request()->routeIs('admin.media.*') ? 'active' : '' }}" href="{{ route('admin.media.index') }}">Thư viện ảnh</a>@endif
                @if(auth()->user()->hasPermission('accounts.manage'))<a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">Cấu hình website</a>@endif
            </div>
        </section>

        <a class="admin-nav-link" href="{{ route('home') }}" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Xem website</span></a>
    </nav>
    <form class="admin-logout" method="post" action="{{ route('logout') }}">@csrf<button><i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span></button></form>
</aside>
<main class="admin-main"><header><div class="admin-header-title"><button class="admin-toggle"><i class="fa-solid fa-bars"></i></button><h1>@yield('title')</h1></div><a class="admin-header-user" href="{{ route('admin.profile.edit') }}"><i class="fa-regular fa-circle-user"></i><b>{{ auth()->user()->name }}</b></a></header><div class="admin-content">@if(session('success'))<div class="admin-flash success" data-admin-flash><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>@endif @if($errors->any())<div class="admin-flash error" data-admin-flash><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>@endif @yield('content')</div></main>
@stack('scripts')
</body></html>
