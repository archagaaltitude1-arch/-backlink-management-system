<?php

namespace App\Providers;

use App\Support\MailSettings;
use App\View\Composers\SiteSettingsComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(MailSettings $mailSettings): void
    {
        $mailSettings->applyIfConfigured();

        View::composer([
            'layouts.public',
            'layouts.admin',
            'layouts.customer',
            'layouts.seo',
            'components.public-footer',
            'components.public-navbar',
            'components.site-branding-head',
        ], SiteSettingsComposer::class);
    }
}
