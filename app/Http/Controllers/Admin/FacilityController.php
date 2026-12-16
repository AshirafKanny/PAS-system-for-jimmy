<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Facility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FacilityController extends Controller
{
    public function edit(Facility $facility): View
    {
        return view('admin.facility', ['details' => $facility->all()]);
    }

    public function update(Request $request, Facility $facility, AuditLogger $audit): RedirectResponse
    {
        $phone = ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()\-]+$/'];

        $data = $request->validate([
            'facility_name' => ['required', 'string', 'max:120'],
            'facility_short_name' => ['nullable', 'string', 'max:40'],
            'facility_phone' => $phone,
            'facility_email' => ['nullable', 'email', 'max:120'],
            'facility_address' => ['nullable', 'string', 'max:255'],
            'facility_reception_hours' => ['nullable', 'string', 'max:255'],
            'facility_emergency_phone' => $phone,
            'facility_about' => ['nullable', 'string', 'max:255'],
            'request_alert_email' => ['nullable', 'email', 'max:120'],
        ], [
            'facility_phone.regex' => 'Use digits, spaces, +, - and brackets only.',
            'facility_emergency_phone.regex' => 'Use digits, spaces, +, - and brackets only.',
        ]);

        $before = $facility->all();
        $facility->update($data);

        $changes = [];
        foreach ($facility->all() as $key => $value) {
            if ($before[$key] !== $value) {
                $changes[$key] = ['from' => $before[$key], 'to' => $value];
            }
        }

        if ($changes) {
            $audit->log('facility.updated', null, $changes);
        }

        return back()->with('success', $changes ? 'Facility details saved.' : 'No changes were made.');
    }
}
