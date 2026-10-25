<?php

namespace App\Providers;

use App\Enums\AppointmentStatus;
use App\Listeners\RecordAuthenticationActivity;
use App\Models\Appointment;
use App\Support\Abilities;
use App\Support\BookingRules;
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
