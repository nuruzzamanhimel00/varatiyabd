<?php

use App\Enums\VisitParty;
use App\Enums\VisitStatus;

/**
 * The single transition table (SRS 12): who may move a request from one
 * status to which.
 *
 * @return array<string, array<string, list<VisitStatus>>>
 */
function visitTransitionTable(): array
{
    return [
        'seller' => [
            'pending' => [VisitStatus::Accepted, VisitStatus::Rejected, VisitStatus::Rescheduled],
            'accepted' => [VisitStatus::Rescheduled, VisitStatus::Rejected, VisitStatus::Completed],
            'rejected' => [],
            'rescheduled' => [],
            'completed' => [],
            'cancelled' => [],
        ],
        'buyer' => [
            'pending' => [VisitStatus::Cancelled],
            'accepted' => [VisitStatus::Cancelled],
            'rejected' => [],
            'rescheduled' => [VisitStatus::Accepted, VisitStatus::Cancelled],
            'completed' => [],
            'cancelled' => [],
        ],
    ];
}

it('allows exactly the listed transitions and no others', function (): void {
    foreach (VisitParty::cases() as $party) {
        foreach (VisitStatus::cases() as $from) {
            $allowed = visitTransitionTable()[$party->value][$from->value];

            foreach (VisitStatus::cases() as $to) {
                expect($from->canTransition($party, $to))
                    ->toBe(in_array($to, $allowed, true), "{$party->value}: {$from->value} -> {$to->value}");
            }
        }
    }
});

it('never lets a request leave a closed status', function (VisitStatus $closed): void {
    foreach (VisitParty::cases() as $party) {
        expect($closed->transitionsFor($party))->toBe([]);
    }
})->with([VisitStatus::Rejected, VisitStatus::Completed, VisitStatus::Cancelled]);

it('knows which statuses are still active', function (): void {
    expect(VisitStatus::active())->toBe([VisitStatus::Pending, VisitStatus::Accepted, VisitStatus::Rescheduled])
        ->and(VisitStatus::Pending->isActive())->toBeTrue()
        ->and(VisitStatus::Completed->isActive())->toBeFalse();
});
