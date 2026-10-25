<?php

namespace App\Support;

use App\Models\User;

/** Permission names and their default assignment to roles. */
final class Abilities
{
    public const APPOINTMENTS_VIEW_ALL = 'appointments.view-all';

    public const APPOINTMENTS_MANAGE = 'appointments.manage';

    public const REPORTS_VIEW = 'reports.view';

    public const REPORTS_EXPORT = 'reports.export';

    public const SERVICES_MANAGE = 'services.manage';

    public const AVAILABILITY_MANAGE = 'availability.manage';

    public const SETTINGS_MANAGE = 'settings.manage';

    public const USERS_MANAGE = 'users.manage';

    public const AUDIT_VIEW = 'audit.view';

    public const DESCRIPTIONS = [
        self::APPOINTMENTS_VIEW_ALL => 'View all appointments and schedules',
        self::APPOINTMENTS_MANAGE => 'Confirm, decline, reschedule and cancel appointments; record attendance',
        self::REPORTS_VIEW => 'View reports',
        self::REPORTS_EXPORT => 'Export reports to CSV',
        self::SERVICES_MANAGE => 'Manage services',
        self::AVAILABILITY_MANAGE => 'Manage opening hours and closures',
        self::SETTINGS_MANAGE => 'Change booking rules',
        self::USERS_MANAGE => 'Manage staff and patient accounts',
        self::AUDIT_VIEW => 'View the audit log',
    ];

    public const ROLE_DEFAULTS = [
        User::ROLE_PATIENT => [],
        User::ROLE_SCHEDULER => [
            self::APPOINTMENTS_VIEW_ALL,
            self::APPOINTMENTS_MANAGE,
            self::REPORTS_VIEW,
        ],
        User::ROLE_ADMIN => [
            self::APPOINTMENTS_VIEW_ALL,
            self::APPOINTMENTS_MANAGE,
            self::REPORTS_VIEW,
            self::REPORTS_EXPORT,
            self::SERVICES_MANAGE,
            self::AVAILABILITY_MANAGE,
            self::SETTINGS_MANAGE,
            self::USERS_MANAGE,
            self::AUDIT_VIEW,
        ],
    ];
}
