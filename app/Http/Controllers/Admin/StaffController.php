<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StaffUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Abilities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.staff.index', [
            'staff' => User::role(User::STAFF_ROLES)->with(['roles', 'permissions'])->orderByDesc('is_active')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.staff.form', ['user' => new User, 'role' => User::ROLE_SCHEDULER, 'direct' => []]);
    }

    public function store(StaffUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
            ]);
            // Accounts created by an administrator are treated as verified.
            $user->forceFill(['email_verified_at' => now(), 'is_active' => $data['is_active']])->save();
            $user->assignRole($data['role']);
            $user->syncPermissions($this->extraPermissions($data));

            return $user;
        });

        $this->audit->log('staff.created', $user, [
            'role' => $data['role'],
            'extra_permissions' => $this->extraPermissions($data),
        ]);

        return redirect()->route('admin.staff.index')->with('success', "Staff account for {$user->name} created. Share the initial password with them securely and ask them to change it.");
    }

    public function edit(User $user): View
    {
        abort_unless($user->isStaff(), 404);

        return view('admin.staff.form', [
            'user' => $user,
            'role' => $user->getRoleNames()->first(),
            'direct' => $user->getDirectPermissions()->pluck('name')->all(),
        ]);
    }

    public function update(StaffUserRequest $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);
        $data = $request->validated();

        $before = [
            'role' => $user->getRoleNames()->first(),
            'permissions' => $user->getDirectPermissions()->pluck('name')->sort()->values()->all(),
            'is_active' => $user->is_active,
        ];

        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->is_active = $data['is_active'];
            $user->save();

            $user->syncRoles([$data['role']]);
            $user->syncPermissions($this->extraPermissions($data));
        });

        $after = [
            'role' => $data['role'],
            'permissions' => collect($this->extraPermissions($data))->sort()->values()->all(),
            'is_active' => $data['is_active'],
        ];

        if ($before['role'] !== $after['role'] || $before['permissions'] !== $after['permissions']) {
            $this->audit->log('staff.access_changed', $user, ['from' => $before, 'to' => $after]);
        }
        if ($before['is_active'] !== $after['is_active']) {
            $this->audit->log($after['is_active'] ? 'account.activated' : 'account.deactivated', $user);
        }
        if (! empty($data['password'])) {
            $this->audit->log('staff.password_reset_by_admin', $user);
        }

        return redirect()->route('admin.staff.index')->with('success', "Changes to {$user->name}'s account saved.");
    }

    /** Permissions granted on top of the role; ones the role already includes are not stored. */
    private function extraPermissions(array $data): array
    {
        return array_values(array_diff($data['permissions'] ?? [], Abilities::ROLE_DEFAULTS[$data['role']]));
    }
}
