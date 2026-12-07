<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && in_array($user->role, ['admin', 'employer'], true),
            403
        );

        $record = $user->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $record->markAsRead();

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && in_array($user->role, ['admin', 'employer'], true),
            403
        );

        $user->unreadNotifications()->update([
            'read_at' => now(),
        ]);

        return back();
    }
}
