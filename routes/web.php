<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{HomeController, AuthController, ContactController};
use App\Http\Controllers\{SubmissionController, SubmitterPortalController};
use App\Http\Controllers\Admin\{DashboardController, MediaController, PostController, ProfileController, RoleController, SettingController, UserController};
use App\Http\Controllers\Admin\{CompetitionController, CompetitionCategoryController, CompetitionAudienceController};

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/gioi-thieu', [HomeController::class, 'about'])->name('about');
Route::get('/vinh-danh', [HomeController::class, 'honors'])->name('honors');
Route::get('/vinh-danh/nam-{year}/{type}', [HomeController::class, 'honorDetail'])->name('honors.detail');
Route::view('/chinh-sach', 'policy')->name('policy');
Route::get('/tin-tuc-su-kien', [HomeController::class,'news'])->name('news.index');
Route::get('/tin-tuc-su-kien/{post:slug}', [HomeController::class,'post'])->name('news.show');
Route::get('/hinh-anh', [HomeController::class,'gallery'])->name('gallery');
Route::get('/hinh-anh/{galleryCategory}', [HomeController::class,'galleryCategory'])->name('gallery.category');
Route::get('/hinh-anh/{galleryCategory}/{item}', [HomeController::class,'galleryItem'])->name('gallery.item');
Route::get('/lien-he', [ContactController::class, 'index'])->name('contact');
Route::post('/lien-he', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/tai-khoan', fn () => auth('submitter')->check() ? redirect()->route('portal.projects') : redirect()->route('portal.login'))->name('account');
Route::get('/nop-bai',[SubmissionController::class,'index'])->name('submissions.index');
Route::post('/nop-bai/tai-file',[\App\Http\Controllers\TemporaryUploadController::class,'chunk'])->name('submissions.upload');
Route::get('/nop-bai/{competition:slug}',[SubmissionController::class,'create'])->name('submissions.create');
Route::post('/nop-bai/{competition:slug}',[SubmissionController::class,'store'])->middleware('throttle:5,1')->name('submissions.store');
Route::middleware('guest:submitter')->group(function(){Route::get('/tai-khoan-du-thi/dang-nhap',[SubmitterPortalController::class,'login'])->name('portal.login');Route::post('/tai-khoan-du-thi/dang-nhap',[SubmitterPortalController::class,'authenticate']);});
Route::prefix('tai-khoan-du-thi')->name('portal.')->middleware('auth:submitter')->group(function(){Route::get('/',[SubmitterPortalController::class,'index'])->name('projects');Route::get('/{competition}/{project}',[SubmitterPortalController::class,'show'])->name('show');Route::post('/dang-xuat',[SubmitterPortalController::class,'logout'])->name('logout');});
Route::middleware('guest')->group(function(){ Route::get('/dang-nhap',[AuthController::class,'create'])->name('login'); Route::post('/dang-nhap',[AuthController::class,'store']); });
Route::post('/dang-xuat',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::prefix('admin')->name('admin.')->middleware(['auth','admin'])->group(function(){
    Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class)->except('show')->middleware('permission:honors.manage');
    Route::resource('news-categories', \App\Http\Controllers\Admin\NewsCategoryController::class)->except('show')->middleware('permission:news.create,news.edit');
    Route::resource('tags', \App\Http\Controllers\Admin\TagController::class)->except('show')->middleware('permission:news.create,news.edit');
    Route::resource('gallery-categories', \App\Http\Controllers\Admin\GalleryCategoryController::class)->except('show')->middleware('permission:honors.manage');
    Route::get('gallery-categories/{galleryCategory}/items', [\App\Http\Controllers\Admin\GalleryItemController::class, 'index'])->name('gallery-categories.items.index')->middleware('permission:honors.manage');
    Route::get('gallery-categories/{galleryCategory}/items/create', [\App\Http\Controllers\Admin\GalleryItemController::class, 'create'])->name('gallery-categories.items.create')->middleware('permission:honors.manage');
    Route::post('gallery-categories/{galleryCategory}/items', [\App\Http\Controllers\Admin\GalleryItemController::class, 'store'])->name('gallery-categories.items.store')->middleware(['permission:honors.manage', 'throttle:10,1']);
    Route::get('gallery-categories/{galleryCategory}/items/{item}/edit', [\App\Http\Controllers\Admin\GalleryItemController::class, 'edit'])->name('gallery-categories.items.edit')->middleware('permission:honors.manage');
    Route::put('gallery-categories/{galleryCategory}/items/{item}', [\App\Http\Controllers\Admin\GalleryItemController::class, 'update'])->name('gallery-categories.items.update')->middleware('permission:honors.manage');
    Route::delete('gallery-categories/{galleryCategory}/items/{item}', [\App\Http\Controllers\Admin\GalleryItemController::class, 'destroy'])->name('gallery-categories.items.destroy')->middleware('permission:honors.manage');
    Route::post('gallery-categories/{galleryCategory}/items/{item}/photos', [\App\Http\Controllers\Admin\GalleryItemPhotoController::class, 'store'])->name('gallery-categories.items.photos.store')->middleware('permission:honors.manage');
    Route::delete('gallery-categories/{galleryCategory}/items/{item}/photos/{photo}', [\App\Http\Controllers\Admin\GalleryItemPhotoController::class, 'destroy'])->name('gallery-categories.items.photos.destroy')->middleware('permission:honors.manage');
    Route::resource('honors', \App\Http\Controllers\Admin\HonorController::class)->except('show')->middleware('permission:honors.manage');
    Route::get('honors/{honor}/individuals', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'index'])->name('honors.individuals.index')->middleware('permission:honors.manage');
    Route::get('honors/{honor}/individuals/create', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'create'])->name('honors.individuals.create')->middleware('permission:honors.manage');
    Route::post('honors/{honor}/individuals', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'store'])->name('honors.individuals.store')->middleware('permission:honors.manage');
    Route::get('honors/{honor}/individuals/{individual}/edit', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'edit'])->name('honors.individuals.edit')->middleware('permission:honors.manage');
    Route::put('honors/{honor}/individuals/{individual}', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'update'])->name('honors.individuals.update')->middleware('permission:honors.manage');
    Route::delete('honors/{honor}/individuals/{individual}', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'destroy'])->name('honors.individuals.destroy')->middleware('permission:honors.manage');
    Route::post('honor-types', [\App\Http\Controllers\Admin\HonorTypeController::class, 'store'])->name('honor-types.store')->middleware('permission:honors.manage');
    Route::resource('business-categories', \App\Http\Controllers\Admin\BusinessCategoryController::class)->except('show')->middleware('permission:honors.manage');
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
        Route::delete('contact-messages/{contactMessage}', [\App\Http\Controllers\Admin\ContactMessageController::class, 'destroy'])->name('contact-messages.destroy');
    });
    Route::resource('users', UserController::class)->except('show')->middleware('permission:accounts.manage');
    Route::resource('roles', RoleController::class)->except('show')->middleware('permission:accounts.manage,news.permissions.manage');
    Route::middleware('permission:submissions.rounds.manage')->group(function () {
        Route::resource('competitions', CompetitionController::class);
        Route::post('competitions/{competition}/categories', [CompetitionCategoryController::class,'store'])->name('competitions.categories.store');
        Route::delete('competitions/{competition}/categories/{category}', [CompetitionCategoryController::class,'destroy'])->name('competitions.categories.destroy');
        Route::post('competitions/{competition}/audiences', [CompetitionAudienceController::class,'store'])->name('competitions.audiences.store');
        Route::delete('competitions/{competition}/audiences/{audience}', [CompetitionAudienceController::class,'destroy'])->name('competitions.audiences.destroy');
    });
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
