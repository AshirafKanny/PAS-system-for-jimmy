<?php

namespace App\Http\Controllers\Patient;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $upcoming = $user->appointments()->upcoming()->with('service')->get();

        return view('patient.dashboard', [
            'upcoming' => $upcoming,
            'pendingCount' => $upcoming->where('status', AppointmentStatus::Pending)->count(),
            'attendedCount' => $user->appointments()->where('status', AppointmentStatus::Completed)->count(),
            'notifications' => $user->unreadNotifications()->limit(3)->get(),
        ]);
    }
}
