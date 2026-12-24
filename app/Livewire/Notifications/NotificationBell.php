<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class NotificationBell extends Component
{
    #[On('notifications-updated')]
    public function refreshBell(): void
    {
        // Re-render triggered by Livewire event listener.
    }

    public function markRead(string $notificationId, QaNotificationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $service->markRead($user, $notificationId);
    }

    public function markAllRead(QaNotificationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $service->markAllRead($user);
    }

    public function render(QaNotificationService $service): View
    {
        /** @var User $user */
        $user = Auth::user();
        $unreadCount = $service->unreadCountFor($user);

        $latest = $user->notifications()
            ->orderByRaw('CASE WHEN read_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        return view('livewire.notifications.notification-bell', [
            'unreadCount' => $unreadCount,
            'latest' => $latest,
        ]);
    }
}
