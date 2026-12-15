<?php

namespace App\Http\Controllers;

use App\Notifications\PlatformNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    public function preferences(Request $request): RedirectResponse
    {
        $events = PlatformNotification::OPTIONAL;
        $data = $request->validate([
            'events' => ['sometimes', 'array', 'max:3'],
            'events.*' => ['string', Rule::in($events)],
        ]);
        $user = $request->user();
        $user->muted_events = array_values(array_diff($events, $data['events'] ?? []));
        $user->mention_alerts = $request->boolean('mention_alerts');
        $user->topic_alerts = $request->boolean('topic_alerts');
        $user->save();

        return back()->with('success', __('messages.settings_saved'));
    }

    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification->id);
        $notification->markAsRead();

        return redirect(PlatformNotification::destination($notification->data));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('messages.notifications_marked_read'));
    }
}
