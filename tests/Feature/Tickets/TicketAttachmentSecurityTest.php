<?php

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('guests are redirected when accessing ticket attachments', function () {
    Storage::fake('local');
    Storage::disk('local')->put('attachments/secret.pdf', 'pdf-content');

    $owner = User::factory()->employee()->create();
    $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
    $attachment = TicketAttachment::create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'filename' => 'secret.pdf',
        'file_path' => 'attachments/secret.pdf',
        'file_size' => 11,
        'mime_type' => 'application/pdf',
    ]);

    $this->get(route('tickets.attachments.show', $attachment))
        ->assertRedirect(route('login'));
});

test('ticket owner and it staff can download ticket attachments while other employees are forbidden', function () {
    Storage::fake('local');
    Storage::disk('local')->put('attachments/evidence.png', 'png-bytes');

    $owner = User::factory()->employee()->create();
    $otherEmployee = User::factory()->employee()->create();
    $itStaff = User::factory()->itStaff()->create();

    $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
    $attachment = TicketAttachment::create([
        'ticket_id' => $ticket->id,
        'user_id' => $owner->id,
        'filename' => 'evidence.png',
        'file_path' => 'attachments/evidence.png',
        'file_size' => 9,
        'mime_type' => 'image/png',
    ]);

    $this->actingAs($owner)
        ->get(route('tickets.attachments.show', $attachment))
        ->assertOk();

    $this->actingAs($itStaff)
        ->get(route('tickets.attachments.show', $attachment))
        ->assertOk();

    $this->actingAs($otherEmployee)
        ->get(route('tickets.attachments.show', $attachment))
        ->assertForbidden();
});

test('internal note attachments are accessible to it staff but forbidden to ticket owner', function () {
    Storage::fake('local');
    Storage::disk('local')->put('attachments/internal.txt', 'internal-logs');

    $owner = User::factory()->employee()->create();
    $itStaff = User::factory()->itStaff()->create();

    $ticket = Ticket::factory()->create(['user_id' => $owner->id]);
    $internalMessage = TicketMessage::create([
        'ticket_id' => $ticket->id,
        'user_id' => $itStaff->id,
        'content' => 'Internal server dump',
        'is_internal' => true,
    ]);

    $attachment = TicketAttachment::create([
        'ticket_id' => $ticket->id,
        'ticket_message_id' => $internalMessage->id,
        'user_id' => $itStaff->id,
        'filename' => 'internal.txt',
        'file_path' => 'attachments/internal.txt',
        'file_size' => 13,
        'mime_type' => 'text/plain',
    ]);

    $this->actingAs($owner)
        ->get(route('tickets.attachments.show', $attachment))
        ->assertForbidden();

    $this->actingAs($itStaff)
        ->get(route('tickets.attachments.show', $attachment))
        ->assertOk();
});
