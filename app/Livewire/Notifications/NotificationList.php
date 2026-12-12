<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class NotificationList extends Component
{
    use WithPagination;

    public string $filter = 'all';

    /** @var array<string, bool> */
    public array $preferences = [];

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $saved = $user->notification_preferences ?? [];

        foreach ($this->preferenceKeys() as $key => $label) {
            $this->preferences[$key] = array_key_exists($key, $saved) ? (bool) $saved[$key] : true;
        }
    }

    public function savePreferences(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $user->update(['notification_preferences' => $this->preferences]);
        session()->flash('status', 'Email notification preferences saved.');
    }

    public function markRead(string $notificationId, NotificationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $n = $user->notifications()->where('id', $notificationId)->first();
        if ($n !== null) {
            $n->markAsRead();
            $service->clearUnreadCache($user->id);
        }
    }

    public function markAllRead(NotificationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $user->unreadNotifications->markAsRead();
        $service->clearUnreadCache($user->id);
        session()->flash('status', 'All notifications marked as read.');
    }

    /**
     * @return array<string, string>
     */
    public function preferenceKeys(): array
    {
        return [
            'report_submitted' => 'New Public Report Submitted',
            'report_verified' => 'Report Verified / Updated',
            'field_visit_assigned' => 'Field Visit Assigned',
            'assessment_completed' => 'Energy Assessment Completed',
            'recommendation_ready' => 'Recommendation & Cost Ready',
            'prioritisation_published' => 'Prioritisation Run Published',
            'subscription_expiring' => 'Subscription Expiring Reminders',
            'payment_success' => 'Payment Confirmation Receipts',
        ];
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();
        $query = $this->filter === 'unread' ? $user->unreadNotifications() : $user->notifications();

        return view('livewire.notifications.notification-list', [
            'notifications' => $query->latest()->paginate(20),
            'preferenceLabels' => $this->preferenceKeys(),
        ]);
    }
}
