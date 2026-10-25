<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = $validated['q'] ?? null;

        $patients = User::role(User::ROLE_PATIENT)
            ->withCount('appointments')
            ->when($term, function ($query, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.patients.index', compact('patients', 'term'));
    }

    public function updateStatus(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($user->isPatient(), 404);

        $active = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $user->forceFill(['is_active' => (bool) $active])->save();

        $audit->log($user->is_active ? 'account.activated' : 'account.deactivated', $user);

        return back()->with('success', $user->is_active
            ? "{$user->name}'s account has been reactivated."
            : "{$user->name}'s account has been deactivated. They can no longer sign in; their appointment history is kept.");
    }
}
