<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{HomeController, AuthController, ContactController};
use App\Http\Controllers\{SubmissionController, SubmitterPortalController};
use App\Http\Controllers\Admin\{DashboardController, MediaController, PostController, ProfileController, RoleController, SettingController, UserController};
use App\Http\Controllers\Admin\SubmitterController as AdminSubmitterController;
use App\Http\Controllers\Admin\{CompetitionController, CompetitionCategoryController, CompetitionAudienceController};
use App\Http\Controllers\Admin\{JudgeAccountController, CompetitionJudgeController};
use App\Http\Controllers\Admin\EvaluationCriterionController;
use App\Http\Controllers\Admin\CompetitionScoringController;
use App\Http\Controllers\StaffLoginController;
use App\Http\Controllers\StaffPasswordResetController;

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
Route::post('/tro-ly/hoi', \App\Http\Controllers\SubmissionAssistantController::class)
    ->middleware('throttle:10,1')->name('submission-assistant.ask');
Route::post('/nop-bai/tai-file',[\App\Http\Controllers\TemporaryUploadController::class,'chunk'])->name('submissions.upload');
Route::post('/nop-bai/kiem-tra-can-bo',[SubmissionController::class,'checkOfficer'])->middleware('throttle:30,1')->name('submissions.check-officer');
Route::get('/nop-bai/{competition:slug}',[SubmissionController::class,'create'])->name('submissions.create');
Route::post('/nop-bai/{competition:slug}',[SubmissionController::class,'store'])->middleware('throttle:5,1')->name('submissions.store');
Route::middleware('guest:submitter')->group(function(){Route::get('/tai-khoan-du-thi/dang-nhap',[SubmitterPortalController::class,'login'])->name('portal.login');Route::post('/tai-khoan-du-thi/dang-nhap',[SubmitterPortalController::class,'authenticate']);});
Route::prefix('tai-khoan-du-thi')->name('portal.')->middleware('auth:submitter')->group(function(){Route::get('/',[SubmitterPortalController::class,'index'])->name('projects');Route::get('/{competition}/{project}',[SubmitterPortalController::class,'show'])->name('show');Route::put('/{competition}/{project}/cong-van',[\App\Http\Controllers\RegistrationLetterController::class,'updateForSubmitter'])->name('registration-letter.update');Route::post('/dang-xuat',[SubmitterPortalController::class,'logout'])->name('logout');});
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'store'])->middleware('throttle:8,1')->block(15, 15);
    Route::get('/quen-mat-khau', [StaffPasswordResetController::class, 'requestForm'])->name('staff.password.request');
    Route::post('/quen-mat-khau', [StaffPasswordResetController::class, 'send'])->middleware('throttle:5,1')->block(60, 15);
    Route::get('/dat-lai-mat-khau', [StaffPasswordResetController::class, 'resetForm'])->block(60, 15)->name('staff.password.reset');
    Route::post('/dat-lai-mat-khau', [StaffPasswordResetController::class, 'reset'])->middleware('throttle:10,1')->block(60, 15);
    Route::get('/xac-thuc-dang-nhap', [StaffLoginController::class, 'show'])->block(15, 15)->name('staff.otp');
    Route::post('/xac-thuc-dang-nhap', [StaffLoginController::class, 'verify'])->middleware('throttle:12,1')->block(15, 15);
});
Route::post('/dang-xuat',[AuthController::class,'destroy'])->middleware('auth')->name('logout');
Route::middleware('guest')->group(function () {
    Route::get('/cham-thi/dang-nhap', [\App\Http\Controllers\JudgeAuthController::class, 'create'])->name('judge.login');
    Route::post('/cham-thi/dang-nhap', [\App\Http\Controllers\JudgeAuthController::class, 'store'])->middleware('throttle:8,1')->block(15, 15);
});
Route::get('/cham-thi',[\App\Http\Controllers\JudgeAuthController::class,'entry'])->name('judge.entry');
Route::prefix('cham-thi')->name('judge.')->middleware(['auth','judge'])->group(function(){
    Route::get('/tai-khoan', [\App\Http\Controllers\JudgeProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/tai-khoan', [\App\Http\Controllers\JudgeProfileController::class, 'update'])
        ->middleware('throttle:8,1')->name('profile.update');
    Route::get('/du-an',[\App\Http\Controllers\JudgePortalController::class,'index'])->name('projects');
    Route::get('/{competition:slug}/du-an',[\App\Http\Controllers\JudgePortalController::class,'competitionIndex'])->name('competition.projects');
    Route::get('/{competition:slug}/{project}',[\App\Http\Controllers\JudgePortalController::class,'show'])->name('show');
    Route::post('/{competition:slug}/{project}/diem',[\App\Http\Controllers\JudgePortalController::class,'score'])->name('score');
    Route::post('/{competition:slug}/{project}/phan-tich', [\App\Http\Controllers\JudgePortalController::class, 'analyze'])
        ->middleware('throttle:8,1')->name('analyze');
    Route::post('/dang-xuat',[\App\Http\Controllers\JudgeAuthController::class,'destroy'])->name('logout');
});
Route::get('/cham-thi/{competition:slug}',[\App\Http\Controllers\JudgeAuthController::class,'competitionEntry'])->name('judge.competition.entry');
Route::prefix('admin')->name('admin.')->middleware(['auth','admin'])->group(function(){
    Route::get('/', DashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::resource('banners', \App\Http\Controllers\Admin\BannerController::class)->except('show')->middleware('permission:banners.manage,honors.manage');
    Route::get('gallery-categories', [\App\Http\Controllers\Admin\GalleryCategoryController::class, 'index'])->middleware('permission:gallery.view,gallery.manage,honors.manage')->name('gallery-categories.index');
    Route::resource('gallery-categories', \App\Http\Controllers\Admin\GalleryCategoryController::class)->except(['index','show'])->middleware('permission:gallery.manage,honors.manage');
    Route::get('gallery-categories/{galleryCategory}/items', [\App\Http\Controllers\Admin\GalleryItemController::class, 'index'])->name('gallery-categories.items.index')->middleware('permission:gallery.view,gallery.manage,honors.manage');
    Route::get('gallery-categories/{galleryCategory}/items/create', [\App\Http\Controllers\Admin\GalleryItemController::class, 'create'])->name('gallery-categories.items.create')->middleware('permission:gallery.manage,honors.manage');
    Route::post('gallery-categories/{galleryCategory}/items', [\App\Http\Controllers\Admin\GalleryItemController::class, 'store'])->name('gallery-categories.items.store')->middleware(['permission:gallery.manage,honors.manage', 'throttle:10,1']);
    Route::get('gallery-categories/{galleryCategory}/items/{item}/edit', [\App\Http\Controllers\Admin\GalleryItemController::class, 'edit'])->name('gallery-categories.items.edit')->middleware('permission:gallery.manage,honors.manage');
    Route::put('gallery-categories/{galleryCategory}/items/{item}', [\App\Http\Controllers\Admin\GalleryItemController::class, 'update'])->name('gallery-categories.items.update')->middleware('permission:gallery.manage,honors.manage');
    Route::delete('gallery-categories/{galleryCategory}/items/{item}', [\App\Http\Controllers\Admin\GalleryItemController::class, 'destroy'])->name('gallery-categories.items.destroy')->middleware('permission:gallery.manage,honors.manage');
    Route::post('gallery-categories/{galleryCategory}/items/{item}/photos', [\App\Http\Controllers\Admin\GalleryItemPhotoController::class, 'store'])->name('gallery-categories.items.photos.store')->middleware('permission:gallery.manage,honors.manage');
    Route::delete('gallery-categories/{galleryCategory}/items/{item}/photos/{photo}', [\App\Http\Controllers\Admin\GalleryItemPhotoController::class, 'destroy'])->name('gallery-categories.items.photos.destroy')->middleware('permission:gallery.manage,honors.manage');
    Route::resource('honors', \App\Http\Controllers\Admin\HonorController::class)->except('show')->middleware('permission:honors.content,honors.manage');
    Route::get('honors/{honor}/individuals', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'index'])->name('honors.individuals.index')->middleware('permission:honors.content,honors.manage');
    Route::get('honors/{honor}/individuals/create', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'create'])->name('honors.individuals.create')->middleware('permission:honors.content,honors.manage');
    Route::post('honors/{honor}/individuals', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'store'])->name('honors.individuals.store')->middleware('permission:honors.content,honors.manage');
    Route::get('honors/{honor}/individuals/{individual}/edit', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'edit'])->name('honors.individuals.edit')->middleware('permission:honors.content,honors.manage');
    Route::put('honors/{honor}/individuals/{individual}', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'update'])->name('honors.individuals.update')->middleware('permission:honors.content,honors.manage');
    Route::delete('honors/{honor}/individuals/{individual}', [\App\Http\Controllers\Admin\HonorIndividualController::class, 'destroy'])->name('honors.individuals.destroy')->middleware('permission:honors.content,honors.manage');
    Route::post('honor-types', [\App\Http\Controllers\Admin\HonorTypeController::class, 'store'])->name('honor-types.store')->middleware('permission:honors.content,honors.manage');
    Route::resource('business-categories', \App\Http\Controllers\Admin\BusinessCategoryController::class)->except('show')->middleware('permission:honors.content,honors.manage');
    Route::resource('news-categories', \App\Http\Controllers\Admin\NewsCategoryController::class)->except('show')->middleware('permission:news.create,news.edit');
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
    Route::get('users', [UserController::class, 'index'])->middleware('permission:accounts.users.manage,accounts.manage')->name('users.index');
    Route::resource('users', UserController::class)->except(['index','show'])->middleware('permission:accounts.manage');
    Route::resource('submitters', AdminSubmitterController::class)->only(['index','edit','update','destroy'])->middleware('permission:accounts.submitters.manage,accounts.manage');
    Route::resource('judge-accounts', JudgeAccountController::class)->except('show')->middleware('permission:accounts.judges.manage,accounts.manage');
    Route::resource('roles', RoleController::class)->except('show')->middleware('permission:accounts.permissions.manage,accounts.manage,news.permissions.manage');
    Route::get('competitions/{competition}/statistics', \App\Http\Controllers\Admin\CompetitionStatisticsController::class)->middleware('permission:competition.statistics,submissions.projects.view,submissions.rounds.manage,submissions.scores.view')->name('competitions.statistics');
    Route::get('competitions/{competition}/projects', [CompetitionController::class,'projects'])->middleware('permission:competition.projects,submissions.projects.view,submissions.rounds.manage,submissions.scores.view')->name('competitions.projects.index');
    Route::get('competitions/{competition}/projects/{project}', [CompetitionController::class,'showProject'])->middleware('permission:competition.projects,submissions.projects.view,submissions.rounds.manage,submissions.scores.view')->name('competitions.projects.show');
    Route::get('competitions', [CompetitionController::class,'index'])->middleware('permission:competitions.list')->name('competitions.index');
    Route::resource('competitions', CompetitionController::class)->only(['create','store'])->middleware('permission:competitions.create,submissions.rounds.manage');
    Route::get('competitions/{competition}', [CompetitionController::class,'show'])->middleware('permission:competition.configuration,submissions.projects.view,submissions.rounds.manage,submissions.scores.view')->name('competitions.show');
    Route::delete('competitions/{competition}', [CompetitionController::class, 'destroy'])->middleware('permission:submissions.rounds.manage')->name('competitions.destroy');
    Route::get('competitions/{competition}/projects-export', [CompetitionController::class,'exportProjects'])->middleware('permission:competition.projects,submissions.projects.export')->name('competitions.projects.export');
    // Keep the legacy rounds permission as a transition path for existing custom roles.
    Route::middleware('permission:competition.projects,submissions.projects.edit,submissions.rounds.manage')->group(function () {
        Route::get('competitions/{competition}/projects/{project}/edit', [CompetitionController::class,'editProject'])->name('competitions.projects.edit');
        Route::put('competitions/{competition}/projects/{project}', [CompetitionController::class,'updateProject'])->name('competitions.projects.update');
        Route::put('competitions/{competition}/projects/{project}/registration-letter', [\App\Http\Controllers\RegistrationLetterController::class,'updateForAdmin'])->name('competitions.projects.registration-letter.update');
        Route::delete('competitions/{competition}/projects/{project}/registration-letter', [\App\Http\Controllers\RegistrationLetterController::class,'destroy'])->name('competitions.projects.registration-letter.destroy');
        Route::patch('competitions/{competition}/projects/{project}/status', [CompetitionController::class,'updateProjectStatus'])->name('competitions.projects.status');
        Route::patch('competitions/{competition}/projects/{project}/round', [CompetitionController::class,'updateProjectRound'])->name('competitions.projects.round');
        Route::delete('competitions/{competition}/projects/{project}', [CompetitionController::class,'destroyProject'])->name('competitions.projects.destroy');
    });
    Route::middleware('permission:competition.configuration,submissions.rounds.manage')->group(function () {
        Route::resource('competitions', CompetitionController::class)->only(['edit','update']);
        Route::post('competitions/{competition}/categories', [CompetitionCategoryController::class,'store'])->name('competitions.categories.store');
        Route::delete('competitions/{competition}/categories/{category}', [CompetitionCategoryController::class,'destroy'])->name('competitions.categories.destroy');
        Route::post('competitions/{competition}/audiences', [CompetitionAudienceController::class,'store'])->name('competitions.audiences.store');
        Route::patch('competitions/{competition}/audiences/{audience}/quota', [CompetitionAudienceController::class,'updateQuota'])->name('competitions.audiences.quota');
        Route::delete('competitions/{competition}/audiences/{audience}', [CompetitionAudienceController::class,'destroy'])->name('competitions.audiences.destroy');
        Route::post('competitions/{competition}/institutions', [\App\Http\Controllers\Admin\CompetitionInstitutionController::class,'store'])->name('competitions.institutions.store');
        Route::get('competitions/{competition}/institutions/template', [\App\Http\Controllers\Admin\CompetitionInstitutionController::class,'template'])->name('competitions.institutions.template');
        Route::post('competitions/{competition}/institutions/import', [\App\Http\Controllers\Admin\CompetitionInstitutionController::class,'import'])->name('competitions.institutions.import');
        Route::patch('competitions/{competition}/institutions/{institution}', [\App\Http\Controllers\Admin\CompetitionInstitutionController::class,'update'])->name('competitions.institutions.update');
        Route::delete('competitions/{competition}/institutions/{institution}', [\App\Http\Controllers\Admin\CompetitionInstitutionController::class,'destroy'])->name('competitions.institutions.destroy');
        Route::post('competitions/{competition}/rounds', [CompetitionController::class,'storeRound'])->name('competitions.rounds.store');
        Route::delete('competitions/{competition}/rounds/{round}', [CompetitionController::class,'destroyRound'])->name('competitions.rounds.destroy');
    });
    Route::middleware('permission:competition.criteria,submissions.rounds.manage')->group(function () {
        Route::get('competitions/{competition}/criteria', [EvaluationCriterionController::class,'index'])->name('competitions.criteria.index');
        Route::post('competitions/{competition}/criteria', [EvaluationCriterionController::class,'store'])->name('competitions.criteria.store');
        Route::put('competitions/{competition}/criteria/{criterion}', [EvaluationCriterionController::class,'update'])->name('competitions.criteria.update');
        Route::delete('competitions/{competition}/criteria/{criterion}', [EvaluationCriterionController::class,'destroy'])->name('competitions.criteria.destroy');
    });
    Route::middleware('permission:competition.scoring,submissions.scores.view')->group(function () {
        Route::get('competitions/{competition}/scoring', [CompetitionScoringController::class,'index'])->name('competitions.scoring.index');
        Route::get('competitions/{competition}/scoring/export', [CompetitionScoringController::class, 'index'])
            ->defaults('download', true)->name('competitions.scoring.export');
        Route::get('competitions/{competition}/scoring/{project}', [CompetitionScoringController::class,'show'])->name('competitions.scoring.show');
    });
    Route::put('competitions/{competition}/scoring/{project}/judges/{judge}', [CompetitionScoringController::class,'updateScore'])->middleware('permission:submissions.scores.edit')->name('competitions.scoring.update-score');
    Route::middleware('permission:competition.judges,submissions.judges.assign')->group(function () {
        Route::get('competitions/{competition}/judges', [CompetitionJudgeController::class,'index'])->name('competitions.judges.index');
        Route::post('competitions/{competition}/judges', [CompetitionJudgeController::class,'store'])->name('competitions.judges.store');
        Route::post('competitions/{competition}/judges/assignments', [CompetitionJudgeController::class,'bulkAssign'])->name('competitions.judges.bulk-assign');
        Route::put('competitions/{competition}/judges/{judge}/assignments', [CompetitionJudgeController::class,'assign'])->name('competitions.judges.assign');
        Route::delete('competitions/{competition}/judges/{judge}', [CompetitionJudgeController::class,'destroy'])->name('competitions.judges.destroy');
    });
    Route::middleware('permission:system.settings.manage')->group(function () {
        Route::get('settings',[SettingController::class,'edit'])->name('settings.edit');
        Route::put('settings',[SettingController::class,'update'])->name('settings.update');
        Route::post('settings/test-mail',[SettingController::class,'testMail'])->name('settings.test-mail');
    });
    Route::middleware('permission:media.manage,news.create,news.edit,honors.manage,videos.manage')->group(function () {
        Route::post('media/upload', [MediaController::class,'upload'])->name('media.upload');
        Route::resource('media', MediaController::class)->only(['index','store','update','destroy'])->parameters(['media'=>'medium']);
    });
});
Route::get('/tai-khoan-du-thi/{competition}/{project}/cong-van', [\App\Http\Controllers\RegistrationLetterController::class, 'showForSubmitter'])
    ->middleware('auth:submitter')->name('portal.registration-letter.show');

Route::prefix('tai-khoan-du-thi')->name('portal.')->middleware('auth:submitter')->group(function () {
    Route::get('/{competition}/{project}/anh-doi-thi', [SubmitterPortalController::class, 'teamImage'])->name('team-image');
    Route::get('/{competition}/{project}/sua', [SubmitterPortalController::class, 'edit'])->name('edit');
    Route::put('/{competition}/{project}/sua', [SubmitterPortalController::class, 'update'])->name('update');
});
