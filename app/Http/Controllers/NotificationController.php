<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->paginate(15);

        // Rendered with their unread state, then marked as read.
        $unreadIds = $notifications->getCollection()->whereNull('read_at')->pluck('id');
        $request->user()->notifications()->whereIn('id', $unreadIds)->update(['read_at' => now()]);

        return view('notifications.index', compact('notifications', 'unreadIds'));
    }
}
