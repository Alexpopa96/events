<?php

namespace App\Providers;

use App\Support\Assistant\ClaudeModel;
use App\Support\Assistant\Model;
use App\Http\Controllers\Seo\Sitemap;
use App\Models\Article;
use App\Models\Category;
use App\Models\InvitationDesign;
use App\Models\Listing;
use App\Models\ProviderProfile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Model::class, ClaudeModel::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Anything that appears in the sitemap drops the cached copy when it changes,
        // so new listings and providers are discoverable right away.
        // The listeners return nothing on purpose: a `false` would stop the model's other listeners.
        $forget = function (): void {
            Cache::forget(Sitemap::CACHE_KEY);
        };

        foreach ([Article::class, Listing::class, ProviderProfile::class, Category::class, InvitationDesign::class] as $model) {
            $model::saved($forget);
            $model::deleted($forget);
        }
    }
}
