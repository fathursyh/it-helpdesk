<?php

use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    /**
     * Unread notification count for the authenticated user.
     */
    #[Computed]
    public function unreadCount(): int
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return 0;
        }

        return $user->unreadNotifications()->count();
    }

    /**
     * Recent notifications for the authenticated user.
     *
     * @return Collection<int, DatabaseNotification>
     */
    #[Computed]
    public function notifications(): Collection
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return new Collection;
        }

        return $user->notifications()->latest()->limit(10)->get();
    }

    /**
     * Mark a single notification as read and navigate to its ticket if applicable.
     */
    public function markAsRead(string $notificationId): mixed
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->where('id', $notificationId)->first();

        if (! $notification) {
            return null;
        }

        $notification->markAsRead();

        $ticketId = $notification->data['ticket_id'] ?? null;

        if ($ticketId) {
            return $this->redirectRoute('tickets.show', ['ticket' => $ticketId], navigate: true);
        }

        return null;
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $user->unreadNotifications->markAsRead();

        Flux::toast(variant: 'success', text: __('All notifications marked as read.'));
    }
};
?>

<div wire:poll.60s>
    <flux:dropdown position="bottom" align="end">
        <flux:button variant="ghost" size="sm" icon="bell" aria-label="{{ __('Notifications') }}" class="relative">
            @if ($this->unreadCount > 0)
                <flux:badge size="xs" color="red" class="ms-1">
                    {{ $this->unreadCount > 99 ? '99+' : $this->unreadCount }}
                </flux:badge>
            @endif
        </flux:button>

        <flux:menu class="w-80">
            <div class="flex items-center justify-between px-2 py-1.5">
                <flux:heading size="sm">{{ __('Notifications') }}</flux:heading>
                @if ($this->unreadCount > 0)
                    <flux:button wire:click="markAllAsRead" variant="ghost" size="xs">
                        {{ __('Mark all read') }}
                    </flux:button>
                @endif
            </div>

            <flux:menu.separator />

            @if ($this->notifications->isEmpty())
                <div class="px-3 py-4 text-center">
                    <flux:text size="xs" class="text-zinc-500">{{ __('No notifications yet.') }}</flux:text>
                </div>
            @else
                @foreach ($this->notifications as $notification)
                    <flux:menu.item wire:click="markAsRead('{{ $notification->id }}')" class="flex flex-col items-start gap-0.5 py-2">
                        <div class="flex w-full items-center justify-between gap-2">
                            <span class="truncate text-xs {{ $notification->read_at === null ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-600 dark:text-zinc-400' }}">
                                {{ $notification->data['message'] ?? __('Ticket update') }}
                            </span>
                            @if ($notification->read_at === null)
                                <span class="size-2 shrink-0 rounded-full bg-sky-500"></span>
                            @endif
                        </div>
                        <span class="text-[11px] text-zinc-400">
                            {{ $notification->created_at?->diffForHumans() }}
                        </span>
                    </flux:menu.item>
                @endforeach
            @endif
        </flux:menu>
    </flux:dropdown>
</div>