<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class NotificationBell extends Component
{
    public function markAllRead(NotificationService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return;
        }

        $user->unreadNotifications->markAsRead();
        $service->clearUnreadCache($user->id);
    }

    public function markAsRead(string $notificationId, NotificationService $service): mixed
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null) {
            return null;
        }

        $notification = $user->notifications()->where('id', $notificationId)->first();
        if ($notification !== null) {
            $notification->markAsRead();
            $service->clearUnreadCache($user->id);

            $url = (string) ($notification->data['url'] ?? '');
            if ($url !== '') {
                return redirect()->to($url);
            }
        }

        return null;
    }

    public function render(NotificationService $service): View
    {
        /** @var User|null $user */
        $user = Auth::user();

        return view('livewire.notifications.notification-bell', [
            'unreadCount' => $user !== null ? $service->unreadCount($user) : 0,
            'recent' => $user !== null ? $user->notifications()->latest()->limit(10)->get() : collect(),
        ]);
    }
}
