<?php

namespace App\Providers;

use App\Models\{Competition,Media,Setting};
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\{Schema,View};

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load helper functions
        require_once app_path('helpers.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $settings=[];
        try {
            if(Schema::hasTable('settings')){
                $settings=Setting::all()->mapWithKeys(fn($item)=>[$item->key=>$item->readableValue()])->all();
                $imageIds=collect(['home','news','contact'])->map(fn($page)=>$settings["seo.$page.image_id"]??null)->push($settings['site.favicon_image_id']??null)->push($settings['header.left_logo_image_id']??null)->push($settings['header.right_logo_image_id']??null)->push($settings['home.intro.image_id']??null)->filter()->unique();
                $images=Media::whereIn('id',$imageIds)->get()->keyBy('id');
                foreach(['home','news','contact'] as $page){$id=$settings["seo.$page.image_id"]??null;if($id && isset($images[$id]))$settings["seo.$page.image_url"]=$images[$id]->url;}
                $faviconId=$settings['site.favicon_image_id']??null;if($faviconId && isset($images[$faviconId]))$settings['site.favicon_url']=$images[$faviconId]->url;
                foreach(['left','right'] as $side){$id=$settings["header.$side".'_logo_image_id']??null;if($id && isset($images[$id]))$settings["header.$side".'_logo_url']=$images[$id]->url;}
                $introImageId=$settings['home.intro.image_id']??null;if($introImageId && isset($images[$introImageId]))$settings['home.intro.image_url']=$images[$introImageId]->url;
                if(filled($settings['smtp.host']??null)){
                    config([
                        'mail.default'=>'smtp','mail.mailers.smtp.host'=>$settings['smtp.host'],'mail.mailers.smtp.port'=>(int)($settings['smtp.port']??587),
                        'mail.mailers.smtp.username'=>$settings['smtp.username']??null,'mail.mailers.smtp.password'=>$settings['smtp.password']??null,
                        'mail.mailers.smtp.scheme'=>($settings['smtp.encryption']??'tls')==='ssl'?'smtps':'smtp',
                        'mail.from.address'=>$settings['smtp.from_address']??config('mail.from.address'),'mail.from.name'=>$settings['smtp.from_name']??config('mail.from.name'),
                    ]);
                }
            }
        } catch(\Throwable) {}
        View::share('siteSettings',$settings);
        View::composer('layouts.admin', function ($view): void {
            $competitions = collect();
            try {
                if (($user = auth()->user()) && Schema::hasTable('competitions')) {
                    $competitions = Competition::visibleTo($user)->orderByDesc('is_active')->latest()->get(['id', 'name', 'is_active']);
                }
            } catch (\Throwable) {}
            $view->with('adminCompetitions', $competitions);
        });

        // Share recent posts with the public navigation.
        View::composer('layouts.app', function($view) {
                try {
                    if (!Schema::hasTable('news_categories')) {
                        $view->with('headerNewsCategories', collect());
                        $view->with('headerRecentPosts', collect());
                        return;
                    }
                    $newsCategories = \App\Models\NewsCategory::where('is_active', true)
                        ->whereNull('parent_id')
                        ->orderBy('sort_order')
                        ->get();

                    $recentPosts = \App\Models\Post::with('featuredImage')
                        ->where('status', 'published')
                        ->where('published_at', '<=', now())
                        ->orderBy('published_at', 'desc')
                        ->limit(4)
                        ->get();

                    $view->with('headerNewsCategories', $newsCategories);
                    $view->with('headerRecentPosts', $recentPosts);
                } catch(\Throwable) {
                    $view->with('headerNewsCategories', []);
                    $view->with('headerRecentPosts', []);
                }
        });
    }
}
