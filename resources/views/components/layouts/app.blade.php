@props(['title' => null])
@use('App\Support\Abilities')
@php($user = auth()->user())
<x-layouts.base :title="$title">
    <x-slot:nav>
        <nav class="navbar navbar-expand-lg navbar-app" aria-label="Main">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('dashboard') }}">
                    <span class="brand-mark" aria-hidden="true"><i class="bi bi-calendar2-check"></i></span>
                    {{ config('app.name') }}
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#app-nav" aria-controls="app-nav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="app-nav">
                    <ul class="navbar-nav me-auto">
                        @if ($user->isPatient())
                            <x-nav-link route="patient.dashboard">Overview</x-nav-link>
                            <x-nav-link route="patient.book" active="patient.book*">Book appointment</x-nav-link>
                            <x-nav-link route="patient.appointments.index" active="patient.appointments.*">My appointments</x-nav-link>
                        @endif

                        @if ($user->isAdmin())
                            <x-nav-link route="admin.dashboard">Overview</x-nav-link>
                        @endif

                        @can(Abilities::APPOINTMENTS_VIEW_ALL)
                            <x-nav-link route="staff.dashboard">Today</x-nav-link>
                            <x-nav-link route="staff.schedule">Schedule</x-nav-link>
                            <x-nav-link route="staff.appointments.index" active="staff.appointments.*">
                                Appointments
                                @if ($pendingCount > 0)
                                    <span class="badge rounded-pill text-bg-warning ms-1">{{ $pendingCount }}<span class="visually-hidden"> pending</span></span>
                                @endif
                            </x-nav-link>
                        @endcan

                        @can(Abilities::REPORTS_VIEW)
                            <x-nav-link route="staff.reports.index" active="staff.reports.*">Reports</x-nav-link>
                        @endcan

                        @canany([Abilities::SERVICES_MANAGE, Abilities::AVAILABILITY_MANAGE, Abilities::SETTINGS_MANAGE, Abilities::USERS_MANAGE, Abilities::AUDIT_VIEW])
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.*') && ! request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Administration</a>
                                <ul class="dropdown-menu">
                                    @can(Abilities::SERVICES_MANAGE)
                                        <li><a class="dropdown-item" href="{{ route('admin.services.index') }}">Services &amp; opening hours</a></li>
                                    @endcan
                                    @can(Abilities::AVAILABILITY_MANAGE)
                                        <li><a class="dropdown-item" href="{{ route('admin.closures.index') }}">Closures &amp; holidays</a></li>
                                    @endcan
                                    @can(Abilities::SETTINGS_MANAGE)
                                        <li><a class="dropdown-item" href="{{ route('admin.settings.edit') }}">Booking rules</a></li>
                                    @endcan
                                    @can(Abilities::USERS_MANAGE)
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.staff.index') }}">Staff accounts</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.patients.index') }}">Patient accounts</a></li>
                                    @endcan
                                    @can(Abilities::AUDIT_VIEW)
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.audit.index') }}">Audit log</a></li>
                                    @endcan
                                </ul>
                            </li>
                        @endcanany
                    </ul>

                    <ul class="navbar-nav align-items-lg-center">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                                <i class="bi bi-bell" aria-hidden="true"></i>
                                <span class="d-lg-none">Notifications</span>
                                <span class="visually-hidden d-none d-lg-inline">Notifications</span>
                                @if ($unreadCount > 0)
                                    <span class="badge rounded-pill text-bg-primary">{{ $unreadCount }}<span class="visually-hidden"> unread</span></span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle" aria-hidden="true"></i> {{ $user->name }}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text small text-muted">{{ $user->email }}</span></li>
                                <li><a class="dropdown-item" href="{{ route('account') }}">Account settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">Sign out</button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </x-slot:nav>

    <div class="container">
        {{ $slot }}
    </div>
</x-layouts.base>
