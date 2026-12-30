<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title') · Quản trị</title>@vite(['resources/css/app.css','resources/js/app.js'])@stack('styles')</head>
<body class="admin-body">
<aside class="admin-side admin-menu-site">
    <button class="admin-side-collapse" type="button" aria-label="Thu gọn menu" title="Thu gọn menu"><i class="fa-regular fa-square-caret-left"></i></button>
    <a class="admin-logo admin-text-logo" href="{{ route(auth()->user()->adminHomeRoute()) }}"><span class="logo-full">Dean1665</span><span class="logo-short">D</span></a>
    <nav class="admin-nav" aria-label="Menu quản trị" tabindex="0">
        @php
            $menuUser = auth()->user();
        @endphp
        @if(auth()->user()->hasPermission('dashboard.view'))<a class="admin-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i class="fa-solid fa-table-cells-large"></i><span>Tổng quan</span></a>@endif

        @if($menuUser->hasPermission('honors.content') || $menuUser->hasPermission('honors.manage'))<a class="admin-nav-link {{ request()->routeIs('admin.honors.*') ? 'active' : '' }}" href="{{ route('admin.honors.index') }}"><i class="fa-solid fa-award"></i><span>Vinh danh</span></a>@endif
        @if($menuUser->hasPermission('gallery.view') || $menuUser->hasPermission('gallery.manage') || $menuUser->hasPermission('honors.manage'))<a class="admin-nav-link {{ request()->routeIs('admin.gallery-categories.*') ? 'active' : '' }}" href="{{ route('admin.gallery-categories.index') }}"><i class="fa-regular fa-images"></i><span>Danh mục hình ảnh</span></a>@endif

        @if($menuUser->hasPermission('news.view') || $menuUser->hasPermission('news.create') || $menuUser->hasPermission('news.edit'))
            <section class="admin-nav-group {{ request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'open' : '' }}">
                <button class="admin-nav-toggle" type="button" aria-expanded="{{ request()->routeIs('admin.posts.*','admin.news-categories.*') ? 'true' : 'false' }}"><i class="fa-regular fa-newspaper"></i><span>Tin tức &amp; Sự kiện</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
                <div class="admin-submenu">
                    @if($menuUser->hasPermission('news.view'))<a class="{{ request()->routeIs('admin.posts.*') ? 'active' : '' }}" href="{{ route('admin.posts.index') }}">Danh sách bài viết</a>@endif
                    @if($menuUser->hasPermission('news.create') || $menuUser->hasPermission('news.edit'))<a class="{{ request()->routeIs('admin.news-categories.*') ? 'active' : '' }}" href="{{ route('admin.news-categories.index') }}">Danh mục tin tức</a>@endif
                </div>
            </section>
        @endif

        @if($menuUser->canListCompetitions())
        <a class="admin-nav-link {{ request()->routeIs('admin.competitions.index','admin.competitions.create') ? 'active' : '' }}" href="{{ route('admin.competitions.index') }}"><i class="fa-solid fa-trophy"></i><span>Cuộc thi</span></a>
        @foreach($adminCompetitions as $sidebarCompetition)
        @php
            $competitionMenuOpen = request()->routeIs('admin.competitions.*') && request()->route('competition')?->is($sidebarCompetition);
        @endphp
        <section class="admin-nav-group competition-nav-group {{ $competitionMenuOpen ? 'open' : '' }}">
            <button class="admin-nav-toggle" type="button" aria-expanded="{{ $competitionMenuOpen ? 'true' : 'false' }}"><i class="fa-solid fa-award"></i><span>{{ Str::limit($sidebarCompetition->name,26) }}</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                @foreach(config('permissions.competition_menu') as $feature => [$label, $route])
                    @if($menuUser->canOpenCompetitionSection($sidebarCompetition, $feature))
                        @php
                            $activePattern = match ($feature) {
                                'configuration' => ['admin.competitions.show', 'admin.competitions.edit'],
                                'statistics' => ['admin.competitions.statistics'],
                                default => ['admin.competitions.'.str($route)->before('.').'.*'],
                            };
                        @endphp
                        <a class="{{ $competitionMenuOpen && request()->routeIs(...$activePattern) ? 'active' : '' }}" href="{{ route('admin.competitions.'.$route, $sidebarCompetition) }}">{{ $label }}</a>
                    @endif
                @endforeach
            </div>
        </section>
        @endforeach
        @endif

        @if($menuUser->hasPermission('contacts.manage'))
            @php
                $newContactsCount = \App\Models\ContactMessage::where('status', 'new')->count();
            @endphp
            <a class="admin-nav-link {{ request()->routeIs('admin.contact-messages.*') ? 'active' : '' }}" href="{{ route('admin.contact-messages.index') }}"><i class="fa-regular fa-envelope"></i><span>Liên hệ</span>@if($newContactsCount > 0)<span class="nav-badge">{{ $newContactsCount }}</span>@endif</a>
        @endif

        @php
            $accountMenus = [
                ['admin.users.*', 'admin.users.index', 'Tài khoản đăng nhập admin', 'accounts.users.manage'],
                ['admin.submitters.*', 'admin.submitters.index', 'Tài khoản cán bộ nộp bài', 'accounts.submitters.manage'],
                ['admin.judge-accounts.*', 'admin.judge-accounts.index', 'Tài khoản cán bộ chấm thi', 'accounts.judges.manage'],
                ['admin.roles.*', 'admin.roles.index', 'Phân quyền tính năng', 'accounts.permissions.manage'],
            ];
            $accountMenus = array_filter($accountMenus, fn ($item) => $menuUser->hasPermission('accounts.manage')
                || $menuUser->hasPermission($item[3])
                || ($item[3] === 'accounts.permissions.manage' && $menuUser->hasPermission('news.permissions.manage')));
            $accountsOpen = request()->routeIs(...array_column($accountMenus, 0));
        @endphp
        @if($accountMenus)
            <section class="admin-nav-group {{ $accountsOpen ? 'open' : '' }}">
                <button class="admin-nav-toggle" type="button" aria-expanded="{{ $accountsOpen ? 'true' : 'false' }}"><i class="fa-solid fa-user-shield"></i><span>Quản lý tài khoản</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
                <div class="admin-submenu">
                    @foreach($accountMenus as [$pattern, $route, $label])
                        <a class="{{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </section>
        @endif

        @php
            $canManageBanner = $menuUser->hasPermission('banners.manage') || $menuUser->hasPermission('honors.manage');
            $canManageMedia = collect(['media.manage', 'news.create', 'news.edit', 'honors.manage', 'videos.manage'])->contains(fn ($permission) => $menuUser->hasPermission($permission));
            $canManageSettings = $menuUser->hasPermission('system.settings.manage');
            $canViewLogs = $menuUser->hasPermission('system.audit.view');
            $systemMenuOpen = request()->routeIs('admin.banners.*', 'admin.media.*', 'admin.settings.*', 'admin.system-logs.*');
        @endphp
        @if($canManageBanner || $canManageMedia || $canManageSettings || $canViewLogs)
        <section class="admin-nav-group {{ $systemMenuOpen ? 'open' : '' }}">
            <button class="admin-nav-toggle" type="button" aria-expanded="{{ $systemMenuOpen ? 'true' : 'false' }}"><i class="fa-solid fa-database"></i><span>Hệ thống</span><i class="fa-solid fa-chevron-down nav-chevron"></i></button>
            <div class="admin-submenu">
                @if($canManageBanner)
                    <a class="{{ request()->routeIs('admin.banners.*') ? 'active' : '' }}" href="{{ route('admin.banners.index') }}">Banner</a>
                @endif
                @if($canManageMedia)<a class="{{ request()->routeIs('admin.media.*') ? 'active' : '' }}" href="{{ route('admin.media.index') }}">Thư viện ảnh</a>@endif
                @if($canManageSettings)<a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">Cấu hình website</a>@endif
                @if($canViewLogs)<a class="{{ request()->routeIs('admin.system-logs.*') ? 'active' : '' }}" href="{{ route('admin.system-logs.index') }}">Nhật ký hệ thống</a>@endif
            </div>
        </section>
        @endif

        <a class="admin-nav-link {{ request()->routeIs('admin.profile.*') ? 'active' : '' }}" href="{{ route('admin.profile.edit') }}"><i class="fa-regular fa-user"></i><span>Thông tin cá nhân</span></a>

        <a class="admin-nav-link" href="{{ route('home') }}" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>Xem website</span></a>
    </nav>
    <form class="admin-logout" method="post" action="{{ route('logout') }}">@csrf<button><i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span></button></form>
</aside>
<main class="admin-main"><header><div class="admin-header-title"><button class="admin-toggle"><i class="fa-solid fa-bars"></i></button><h1>@yield('title')</h1></div><a class="admin-header-user" href="{{ route('admin.profile.edit') }}"><i class="fa-regular fa-circle-user"></i><b>{{ auth()->user()->name }}</b></a></header><div class="admin-content">@if(session('success'))<div class="admin-flash success" data-admin-flash><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>@endif @if($errors->any())<div class="admin-flash error" data-admin-flash><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span><button type="button" aria-label="Đóng"><i class="fa-solid fa-xmark"></i></button></div>@endif @yield('content')</div></main>
@stack('scripts')
</body></html>
