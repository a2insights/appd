<?php

namespace App\Providers;

use App\Http\Connectors\ViaCepConnector;
use App\Models\Associado;
use App\Models\User;
use BezhanSalleh\FilamentExceptions\Models\Exception;
use Croustibat\FilamentJobsMonitor\Models\QueueMonitor;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use HusamTariq\FilamentDatabaseSchedule\Models\Schedule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Marjose123\FilamentWebhookServer\Models\FilamentWebhookServer;
use SolutionForest\FilamentFirewall\Models\Ip;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ViaCepConnector::class);

        if (class_exists(\Barryvdh\Debugbar\ServiceProvider::class)) {
            $this->app->register(\Barryvdh\Debugbar\ServiceProvider::class);
        }

        Relation::morphMap([
            'associado' => Associado::class,
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised();
        });

        // Filament Activity
        Gate::policy(Activity::class, \App\Policies\ActivityPolicy::class);

        // Filament Shield
        Gate::policy(Role::class, \App\Policies\RolePolicy::class);

        // Filament Saas
        Gate::policy(User::class, \App\Policies\UserPolicy::class);

        // Filament Database Schedule
        Gate::policy(FilamentWebhookServer::class, \App\Policies\WebhookPolicy::class);

        // Filament Exception
        Gate::policy(Exception::class, \App\Policies\ExceptionPolicy::class);

        // Filament Firewall
        Gate::policy(Ip::class, \App\Policies\IpPolicy::class);

        // Filament Jobs Monitor
        Gate::policy(QueueMonitor::class, \App\Policies\QueueMonitorPolicy::class);

        // Filament Database Schedule
        Gate::policy(Schedule::class, \App\Policies\SchedulePolicy::class);

        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        try {
            FilamentAsset::register([
                Js::make('chart-js-plugins', Vite::asset('resources/js/filament-chart-js-plugins.js'))->module(),
            ]);
        } catch (\Exception $e) {
            // No manifest found, likely during build
        }
    }
}
