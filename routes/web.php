<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{HomeController, AuthController, ContactController};
use App\Http\Controllers\Admin\{DashboardController, MediaController, PostController, ProfileController, RoleController, SettingController, UserController};

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/gioi-thieu', [HomeController::class, 'about'])->name('about');
Route::view('/chinh-sach', 'policy')->name('policy');
Route::get('/tin-tuc-su-kien', [HomeController::class,'news'])->name('news.index');
Route::get('/tin-tuc-su-kien/{post:slug}', [HomeController::class,'post'])->name('news.show');
Route::view('/lien-he', 'contact')->name('contact');
Route::post('/lien-he', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::middleware('guest')->group(function(){ Route::get('/dang-nhap',[AuthController::class,'create'])->name('login'); Route::post('/dang-nhap',[AuthController::class,'store']); });
Route::post('/dang-xuat',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::prefix('admin')->name('admin.')->middleware(['auth','admin'])->group(function(){
    Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class)->except('show')->middleware('permission:honors.manage');
    Route::get('posts', [PostController::class, 'index'])->middleware('permission:news.view')->name('posts.index');
    Route::get('posts/create', [PostController::class, 'create'])->middleware('permission:news.create')->name('posts.create');
    Route::post('posts', [PostController::class, 'store'])->middleware('permission:news.create')->name('posts.store');
    Route::get('posts/{post}/edit', [PostController::class, 'edit'])->middleware('permission:news.edit')->name('posts.edit');
    Route::put('posts/{post}', [PostController::class, 'update'])->middleware('permission:news.edit')->name('posts.update');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->middleware('permission:news.edit')->name('posts.destroy');
    Route::middleware('permission:contacts.manage')->group(function () {
        Route::get('contact-messages', [\App\Http\Controllers\Admin\ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::get('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'show'])->name('contact-messages.show');
        Route::put('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'update'])->name('contact-messages.update');
    });
    Route::resource('users', UserController::class)->except('show')->middleware('permission:accounts.manage');
    Route::resource('roles', RoleController::class)->except('show')->middleware('permission:accounts.manage,news.permissions.manage');
    Route::middleware('permission:accounts.manage')->group(function () {
        Route::get('settings',[SettingController::class,'edit'])->name('settings.edit');
        Route::put('settings',[SettingController::class,'update'])->name('settings.update');
        Route::post('settings/test-mail',[SettingController::class,'testMail'])->name('settings.test-mail');
    });
    Route::middleware('permission:news.create,news.edit,honors.manage,videos.manage')->group(function () {
        Route::post('media/upload', [MediaController::class,'upload'])->name('media.upload');
        Route::resource('media', MediaController::class)->only(['index','store','update','destroy'])->parameters(['media'=>'medium']);
    });
});
