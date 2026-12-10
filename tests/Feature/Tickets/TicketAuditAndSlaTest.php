<?php

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Notifications\TicketCreatedNotification;
use App\Notifications\TicketMessageNotification;
use App\Notifications\TicketStatusChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Livewire\Livewire;

test('ticket number is generated from persisted ticket id without collisions', function () {
    $employee = User::factory()->employee()->create();

    $first = Ticket::factory()->create(['user_id' => $employee->id, 'ticket_number' => null]);
    $second = Ticket::factory()->create(['user_id' => $employee->id, 'ticket_number' => null]);

    $prefix = sprintf('IT-%s-', now()->format('ym'));

    expect($first->ticket_number)->toBe($prefix.sprintf('%04d', $first->id))
        ->and($second->ticket_number)->toBe($prefix.sprintf('%04d', $second->id))
        ->and($first->ticket_number)->not->toBe($second->ticket_number);
});

test('ticket notifications implement ShouldQueue', function () {
    expect(is_subclass_of(TicketCreatedNotification::class, ShouldQueue::class))->toBeTrue()
        ->and(is_subclass_of(TicketMessageNotification::class, ShouldQueue::class))->toBeTrue()
        ->and(is_subclass_of(TicketStatusChangedNotification::class, ShouldQueue::class))->toBeTrue();
});

test('priority, assignee, and status changes record system audit entries in timeline', function () {
    $itStaff = User::factory()->itStaff()->create(['name' => 'Alex IT']);
    $assignee = User::factory()->itStaff()->create(['name' => 'Sam IT']);
    $employee = User::factory()->employee()->create();

    $ticket = Ticket::factory()->create([
        'user_id' => $employee->id,
        'priority' => TicketPriority::Low,
        'status' => TicketStatus::Open,
        'assigned_to_id' => null,
    ]);

    $this->actingAs($itStaff);

    Livewire::test('pages::tickets.show', ['ticket' => $ticket])
        ->call('updatePriority', TicketPriority::Urgent->value)
        ->call('assignStaff', (string) $assignee->id)
        ->call('updateStatus', TicketStatus::InProgress->value)
        ->assertSee('Changed priority from Low to Urgent.')
        ->assertSee('Assigned ticket to Sam IT.')
        ->assertSee('Changed status from Open to In Progress.');

    $systemMessages = TicketMessage::where('ticket_id', $ticket->id)
        ->where('is_system', true)
        ->orderBy('id')
        ->pluck('content')
        ->all();

    expect($systemMessages)->toBe([
        'Changed priority from Low to Urgent.',
        'Assigned ticket to Sam IT.',
        'Changed status from Open to In Progress.',
    ]);
});

test('sla overdue helpers detect breached open tickets and render overdue badge', function () {
    $itStaff = User::factory()->itStaff()->create();
    $employee = User::factory()->employee()->create();

    $overdueTicket = Ticket::factory()->create([
        'user_id' => $employee->id,
        'priority' => TicketPriority::Urgent,
        'status' => TicketStatus::Open,
        'first_responded_at' => null,
        'created_at' => now()->subHours(2),
    ]);

    $resolvedTicket = Ticket::factory()->create([
        'user_id' => $employee->id,
        'priority' => TicketPriority::Urgent,
        'status' => TicketStatus::Resolved,
        'resolved_at' => now()->subHour(),
        'created_at' => now()->subHours(10),
    ]);

    expect($overdueTicket->isResponseOverdue())->toBeTrue()
        ->and($overdueTicket->isOverdue())->toBeTrue()
        ->and($resolvedTicket->isOverdue())->toBeFalse();

    $this->actingAs($itStaff);

    Livewire::test('pages::tickets.index')
        ->assertSee('SLA Overdue');
});

test('it staff can apply canned responses while employees cannot', function () {
    $itStaff = User::factory()->itStaff()->create();
    $employee = User::factory()->employee()->create();
    $ticket = Ticket::factory()->create(['user_id' => $employee->id]);

    $this->actingAs($itStaff);

    Livewire::test('pages::tickets.show', ['ticket' => $ticket])
        ->call('applyCannedResponse', 0)
        ->assertSet('replyContent', config('helpdesk.canned_responses.0.content'));

    $this->actingAs($employee);

    Livewire::test('pages::tickets.show', ['ticket' => $ticket])
        ->call('applyCannedResponse', 0)
        ->assertForbidden();
});
