<?php

namespace App\Providers;

use App\Models\Invoice;
use App\Models\Quote;
use App\Models\Job;
use App\Models\Lead;
use App\Models\Post;
use App\Observers\InvoiceObserver;
use App\Observers\QuoteObserver;
use App\Observers\JobObserver;
use App\Observers\ContactFormObserver;
use App\Observers\PostObserver;
use Illuminate\Support\ServiceProvider;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\Services\Discovery\CrmGateway::class, \App\Services\Discovery\LuminiiCrm::class);
    }

    public function boot(): void
    {
        // Backstop for trustProxies: if the proxy does not forward
        // X-Forwarded-Proto at all, generated URLs would still come out as
        // http:// on an https:// site. Anchor the scheme to APP_URL so local
        // http development is untouched.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // Register the crm:: Blade component namespace
        Blade::componentNamespace('App\\View\\Components\\Crm', 'crm');
        // Anonymous components in resources/views/components/crm/
        // are accessible via <x-crm.xyz> but we also want <x-crm::xyz>
        // So we load them from the view directory using a custom path
        Blade::anonymousComponentNamespace('components.crm', 'crm');

        // who may see discovery answers and reports
        Gate::define('discovery', fn (User $u) => $u->is_active && in_array($u->role, config('discovery.roles'), true));

        // business and bank details: they tell clients where to pay
        Gate::define('settings', fn (User $u) => $u->is_active && $u->isAdmin());

        // the Users page shows when each person last signed in
        Event::listen(function (Login $e) {
            if ($e->user instanceof User) {
                $e->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });

        Invoice::observe(InvoiceObserver::class);
        Quote::observe(QuoteObserver::class);
        Job::observe(JobObserver::class);
        Lead::observe(ContactFormObserver::class);
        Post::observe(PostObserver::class);
    }
}
