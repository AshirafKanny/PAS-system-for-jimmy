<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\BookingRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(BookingRules $rules): View
    {
        return view('admin.settings', ['rules' => $rules->all()]);
    }

    public function update(Request $request, BookingRules $rules, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'approval_mode' => ['required', Rule::in([BookingRules::APPROVAL_MANUAL, BookingRules::APPROVAL_AUTO])],
            'min_notice_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'max_advance_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cancellation_cutoff_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'reschedule_cutoff_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'max_active_per_patient' => ['required', 'integer', 'min:1', 'max:20'],
            'reminder_hours_before' => ['required', 'integer', 'min:1', 'max:168'],
        ]);

        $before = $rules->all();
        $rules->update($data);

        $changes = [];
        foreach ($rules->all() as $key => $value) {
            if ($before[$key] !== $value) {
                $changes[$key] = ['from' => $before[$key], 'to' => $value];
            }
        }

        if ($changes) {
            $audit->log('settings.updated', null, $changes);
        }

        return back()->with('success', $changes
            ? 'Booking rules saved. They apply to new bookings and changes from now on; existing appointments are not altered.'
            : 'No changes were made.');
    }
}
