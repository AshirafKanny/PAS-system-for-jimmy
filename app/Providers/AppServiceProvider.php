<?php

namespace App\Providers;

use App\Enums\AppointmentStatus;
use App\Listeners\RecordAuthenticationActivity;
use App\Models\Appointment;
use App\Support\Abilities;
use App\Support\BookingRules;
use App\Support\Facility;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BookingRules::class);
        $this->app->scoped(Facility::class);
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        Paginator::useBootstrapFive();

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(8)->letters()->numbers()->uncompromised()
            : Password::min(8)->letters()->numbers());

        Event::subscribe(RecordAuthenticationActivity::class);

        // Framework emails (verification, password reset) use app.name for their header and sender.
        $this->app->booted(function () {
            if ($name = $this->app->make(Facility::class)->get('facility_name')) {
                config(['app.name' => $name, 'mail.from.name' => $name]);
            }
        });

        View::composer('*', function ($view) {
            $view->with('facility', $this->app->make(Facility::class));
        });

        View::composer('components.layouts.app', function ($view) {
            $user = auth()->user();

            $view->with([
                'unreadCount' => $user->unreadNotifications()->count(),
                'pendingCount' => $user->can(Abilities::APPOINTMENTS_VIEW_ALL)
                    ? Appointment::query()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count()
                    : 0,
            ]);
        });
    }
}
