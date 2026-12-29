<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\CmsPage;
use App\Models\ContactMessage;
use App\Models\HomeSection;
use App\Models\Inquiry;
use App\Models\PageBanner;
use App\Models\Place;
use App\Models\Property;
use App\Models\PropertyReport;
use App\Models\Review;
use App\Models\ReviewReport;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VisitRequest;
use App\Services\Routing\OsrmRouter;
use App\Services\Routing\RouteProvider;
use App\Services\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Settings::class);
        $this->app->bind(RouteProvider::class, OsrmRouter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureMorphMap();
        $this->configureTrustedProxies();
    }

    private function configureTrustedProxies(): void
    {
        $proxies = config('varatiya.trusted_proxies');

        if (! is_string($proxies) || $proxies === '') {
            return;
        }

        TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
    }

    /**
     * Store stable aliases instead of class names in polymorphic columns
     * (activity_logs.subject_type, notifications.notifiable_type).
     */
    protected function configureMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'property' => Property::class,
            'inquiry' => Inquiry::class,
            'property_report' => PropertyReport::class,
            'visit_request' => VisitRequest::class,
            'activity_log' => ActivityLog::class,
            'contact_message' => ContactMessage::class,
            'support_ticket' => SupportTicket::class,
            'cms_page' => CmsPage::class,
            'home_section' => HomeSection::class,
            'page_banner' => PageBanner::class,
            'review' => Review::class,
            'review_report' => ReviewReport::class,
            'place' => Place::class,
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
