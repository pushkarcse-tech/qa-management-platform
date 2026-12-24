<?php

namespace App\Livewire\Notifications;

use App\Models\User;
use App\Services\Notifications\QaNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class NotificationInbox extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public ?string $feedbackMessage = null;

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function markRead(string $notificationId, QaNotificationService $service): void
    {
        $this->feedbackMessage = null;
        /** @var User $user */
        $user = Auth::user();
        $service->markRead($user, $notificationId);
        $this->dispatch('notifications-updated');
    }

    public function markAllRead(QaNotificationService $service): void
    {
        /** @var User $user */
        $user = Auth::user();
        $count = $service->markAllRead($user);
        $this->feedbackMessage = $count > 0 ? "Marked {$count} notifications as read." : 'All notifications are already read.';
        $this->dispatch('notifications-updated');
    }

    public function render(QaNotificationService $service): View
    {
        /** @var User $user */
        $user = Auth::user();

        $query = $user->notifications()->orderByDesc('created_at');
        if ($this->filter === 'unread') {
            $query->whereNull('read_at');
        }

        return view('livewire.notifications.notification-inbox', [
            'notifications' => $query->paginate(20),
            'unreadCount' => $service->unreadCountFor($user),
        ]);
    }
}
