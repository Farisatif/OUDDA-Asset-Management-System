<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = SystemNotification::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $unreadCount = SystemNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(Request $request, SystemNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return back()->with('success', 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllRead(Request $request)
    {
        SystemNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'تم تحديد جميع إشعاراتك كمقروءة.');
    }
}
