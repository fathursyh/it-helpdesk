<?php

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketCreatedNotification;
use Livewire\Livewire;

test('notification bell displays unread count and can mark individual or all notifications as read', function () {
    $itStaff = User::factory()->itStaff()->create();
    $employee = User::factory()->employee()->create();
    $ticket = Ticket::factory()->create(['user_id' => $employee->id]);

    $itStaff->notify(new TicketCreatedNotification($ticket));
    $itStaff->notify(new TicketCreatedNotification($ticket));

    $this->actingAs($itStaff);

    $firstNotificationId = $itStaff->unreadNotifications()->firstOrFail()->id;

    Livewire::test('notification-bell')
        ->assertSee('2')
        ->assertSee($ticket->title)
        ->call('markAsRead', $firstNotificationId)
        ->assertRedirect(route('tickets.show', $ticket));

    expect($itStaff->unreadNotifications()->count())->toBe(1);

    Livewire::test('notification-bell')
        ->call('markAllAsRead');

    expect($itStaff->unreadNotifications()->count())->toBe(0);
});
