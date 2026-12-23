<?php

use App\Enums\TicketStatus;

/*
 * The one place that decides which status follows which action. The service
 * and controllers only apply what these methods return.
 */

it('maps a member reply to the next status', function (TicketStatus $from, bool $assigned, TicketStatus $expected): void {
    expect($from->afterUserReply($assigned))->toBe($expected);
})->with([
    'open stays open (unassigned)' => [TicketStatus::Open, false, TicketStatus::Open],
    'open stays open (assigned)' => [TicketStatus::Open, true, TicketStatus::Open],
    'in progress stays' => [TicketStatus::InProgress, true, TicketStatus::InProgress],
    'waiting + assigned goes back to in progress' => [TicketStatus::WaitingForUser, true, TicketStatus::InProgress],
    'waiting + unassigned goes back to open' => [TicketStatus::WaitingForUser, false, TicketStatus::Open],
    'resolved is reopened (assigned)' => [TicketStatus::Resolved, true, TicketStatus::Open],
    'resolved is reopened (unassigned)' => [TicketStatus::Resolved, false, TicketStatus::Open],
]);

it('waits for the member after an admin reply unless another allowed status is chosen', function (?TicketStatus $chosen, TicketStatus $expected): void {
    expect(TicketStatus::afterAdminReply($chosen))->toBe($expected);
})->with([
    'nothing chosen' => [null, TicketStatus::WaitingForUser],
    'in progress' => [TicketStatus::InProgress, TicketStatus::InProgress],
    'waiting' => [TicketStatus::WaitingForUser, TicketStatus::WaitingForUser],
    'resolved' => [TicketStatus::Resolved, TicketStatus::Resolved],
    'closed' => [TicketStatus::Closed, TicketStatus::Closed],
    'open is not a reply choice' => [TicketStatus::Open, TicketStatus::WaitingForUser],
]);

it('counts only open, in progress and waiting tickets as active', function (): void {
    expect(TicketStatus::active())->toBe([TicketStatus::Open, TicketStatus::InProgress, TicketStatus::WaitingForUser])
        ->and(TicketStatus::Resolved->isActive())->toBeFalse()
        ->and(TicketStatus::Closed->isActive())->toBeFalse()
        ->and(TicketStatus::Open->isActive())->toBeTrue();
});

it('accepts replies on every status except closed', function (): void {
    foreach (TicketStatus::cases() as $status) {
        expect($status->acceptsReplies())->toBe($status !== TicketStatus::Closed);
    }
});

it('tells the owner only about resolved and closed', function (): void {
    foreach (TicketStatus::cases() as $status) {
        expect($status->notifiesOwner())->toBe(in_array($status, [TicketStatus::Resolved, TicketStatus::Closed], true));
    }
});
