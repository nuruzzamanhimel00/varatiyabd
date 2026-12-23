<?php

use App\Enums\EmailLogStatus;
use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\EmailPreference;
use App\Models\User;
use App\Notifications\InquiryReceived;
use App\Notifications\PropertyApprovedNotification;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Mail\MailManager;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

beforeEach(function (): void {
    $this->user = User::factory()->approved()->seller()->create(['email' => 'rahim@example.test', 'locale' => 'en']);
});

it('logs a sent email with its subject, type, recipient and locale', function (): void {
    $this->user->notify(new PropertyApprovedNotification(3, 'Lake view flat'));

    $log = EmailLog::query()->sole();

    expect($log->status)->toBe(EmailLogStatus::Sent)
        ->and($log->recipient)->toBe('rahim@example.test')
        ->and($log->user_id)->toBe($this->user->id)
        ->and($log->type)->toBe('property.approved')
        ->and($log->subject)->toBe(__('properties.mail.approved.subject', ['title' => 'Lake view flat'], 'en'))
        ->and($log->locale)->toBe('en')
        ->and($log->error)->toBeNull()
        ->and($log->sent_at)->not->toBeNull()
        ->and($log->notification_id)->not->toBeNull();
});

it('does not log in-app only delivery', function (): void {
    Event::dispatch(new NotificationSent($this->user, new InquiryReceived('K', 'Flat'), 'database'));

    expect(EmailLog::query()->count())->toBe(0);
});

it('does not log mail that a preference switched off', function (): void {
    EmailPreference::query()->create(['user_id' => $this->user->id, 'category' => 'inquiries', 'enabled' => false]);

    $this->user->notify(new InquiryReceived('Karim', 'Flat'));

    expect(EmailLog::query()->count())->toBe(0);
});

it('logs a failed delivery with a truncated error', function (): void {
    $notification = new InquiryReceived('Karim', 'Flat');
    $notification->id = '8c1f4d9e-0000-4000-8000-000000000001';

    Event::dispatch(new NotificationFailed($this->user, $notification, 'mail', ['exception' => new RuntimeException(str_repeat('boom ', 200))]));

    $log = EmailLog::query()->sole();

    expect($log->status)->toBe(EmailLogStatus::Failed)
        ->and($log->type)->toBe('inquiry.received')
        ->and($log->subject)->toBe(__('engagement.mail.inquiry_received.subject'))
        ->and(strlen((string) $log->error))->toBeLessThanOrEqual(480)
        ->and($log->error)->toStartWith('boom boom')
        ->and($log->sent_at)->toBeNull();
});

it('records a real transport failure and then updates the same row when a retry succeeds', function (): void {
    $fail = true;

    app(MailManager::class)->extend('flaky', function () use (&$fail) {
        return new class($fail) extends AbstractTransport
        {
            public function __construct(private bool &$fail)
            {
                parent::__construct();
            }

            protected function doSend(SentMessage $message): void
            {
                if ($this->fail) {
                    throw new RuntimeException('SMTP is down');
                }
            }

            public function __toString(): string
            {
                return 'flaky';
            }
        };
    });
    config(['mail.default' => 'flaky', 'mail.mailers.flaky' => ['transport' => 'flaky']]);

    $notification = new PropertyApprovedNotification(3, 'Lake view flat');

    expect(fn () => $this->user->notify($notification))->toThrow(RuntimeException::class);

    $failed = EmailLog::query()->sole();
    expect($failed->status)->toBe(EmailLogStatus::Failed)->and($failed->error)->toContain('SMTP is down');

    $fail = false;
    app(MailManager::class)->purge('flaky');

    $retried = clone $notification;
    $retried->id = $failed->notification_id;
    Event::dispatch(new NotificationSent($this->user, $retried, 'mail'));

    $log = EmailLog::query()->sole();
    expect($log->status)->toBe(EmailLogStatus::Sent)->and($log->error)->toBeNull()->and($log->id)->toBe($failed->id);
});

it('never stores a token, a link or a body for security mail', function (): void {
    $this->user->sendPasswordResetNotification('super-secret-reset-token');
    $this->user->sendEmailVerificationNotification();

    $logs = EmailLog::query()->orderBy('id')->get();

    expect($logs)->toHaveCount(2)
        ->and($logs->pluck('type')->all())->toBe(['account.reset_password', 'account.verify_email'])
        ->and($logs->pluck('status')->every(fn ($status) => $status === EmailLogStatus::Sent))->toBeTrue();

    $dump = json_encode(EmailLog::query()->get()->toArray(), JSON_THROW_ON_ERROR);

    expect($dump)->not->toContain('super-secret-reset-token')
        ->not->toContain('signature')
        ->not->toContain('http');

    expect(array_keys(EmailLog::query()->first()->getAttributes()))->not->toContain('body', 'url', 'token');
});

it('logs mail to a route-only recipient', function (): void {
    Notification::route('mail', 'visitor@example.test')->notify(new PropertyApprovedNotification(1, 'Flat'));

    $log = EmailLog::query()->sole();
    expect($log->recipient)->toBe('visitor@example.test')->and($log->user_id)->toBeNull();
});

it('does not fail the email when logging itself fails', function (): void {
    Schema::drop('email_logs');

    $this->user->notify(new PropertyApprovedNotification(3, 'Flat'));

    expect(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages())->toHaveCount(1);
});

describe('admin page', function (): void {
    beforeEach(function (): void {
        $this->admin = User::factory()->approved()->admin()->create();
    });

    it('lists the log newest first with counts and filters', function (): void {
        EmailLog::factory()->create(['recipient' => 'old@example.test', 'type' => 'inquiry.received', 'created_at' => now()->subDays(10)]);
        EmailLog::factory()->create(['recipient' => 'new@example.test', 'type' => 'property.approved', 'created_at' => now()->subDay()]);
        EmailLog::factory()->failed('Mailbox full')->create(['recipient' => 'bad@example.test', 'type' => 'property.approved', 'created_at' => now()->subHour()]);

        $this->actingAs($this->admin)->get('/admin/email-logs')->assertOk()->assertInertia(fn ($page) => $page
            ->component('admin/email-logs/index')
            ->where('logs.data.0.recipient', 'bad@example.test')
            ->where('logs.data.0.status', 'failed')
            ->where('logs.data.0.error', 'Mailbox full')
            ->where('logs.data.2.recipient', 'old@example.test')
            ->where('counts', ['sent' => 2, 'failed' => 1])
            ->has('logs.data', 3)
            ->where('types', fn ($types) => collect($types)->contains('property.approved') && collect($types)->contains('account.reset_password')));

        $recipients = fn (string $query) => collect($this->actingAs($this->admin)->get('/admin/email-logs?'.$query)->assertOk()->viewData('page')['props']['logs']['data'])->pluck('recipient')->all();

        expect($recipients('status=failed'))->toBe(['bad@example.test'])
            ->and($recipients('status=sent'))->toBe(['new@example.test', 'old@example.test'])
            ->and($recipients('type=inquiry.received'))->toBe(['old@example.test'])
            ->and($recipients('q=new@'))->toBe(['new@example.test'])
            ->and($recipients('from='.now()->subDays(2)->toDateString()))->toBe(['bad@example.test', 'new@example.test'])
            ->and($recipients('to='.now()->subDays(5)->toDateString()))->toBe(['old@example.test'])
            ->and($recipients('status=failed&type=inquiry.received'))->toBe([]);
    });

    it('paginates', function (): void {
        EmailLog::factory()->count(30)->create();

        $this->actingAs($this->admin)->get('/admin/email-logs')->assertInertia(fn ($page) => $page->has('logs.data', 25));
        $this->actingAs($this->admin)->get('/en/admin/email-logs?page=2')->assertInertia(fn ($page) => $page->has('logs.data', 5));
    });

    it('validates the filters', function (array $query): void {
        $this->actingAs($this->admin)->get('/admin/email-logs?'.http_build_query($query))->assertSessionHasErrors();
    })->with([
        'status' => [['status' => 'weird']],
        'bad date' => [['from' => 'yesterday']],
        'to before from' => [['from' => '2026-12-10', 'to' => '2026-12-01']],
        'long search' => [['q' => str_repeat('a', 101)]],
    ]);

    it('is closed to non-admins and guests', function (): void {
        $buyer = User::factory()->approved()->buyer()->create();

        $this->actingAs($buyer)->get('/admin/email-logs')->assertForbidden();
        auth()->logout();
        $this->get('/admin/email-logs')->assertRedirect('/admin/login');
    });
});

describe('email-logs:prune', function (): void {
    it('deletes rows older than the retention period and keeps the rest', function (): void {
        EmailLog::factory()->create(['created_at' => now()->subDays(91)]);
        $recent = EmailLog::factory()->create(['created_at' => now()->subDays(89)]);

        $this->artisan('email-logs:prune')->expectsOutput('Pruned 1 email log row(s) older than 90 day(s).')->assertSuccessful();

        expect(EmailLog::query()->pluck('id')->all())->toBe([$recent->id])
            ->and(ActivityLog::query()->where('action', 'email_logs.pruned')->count())->toBe(1);
    });

    it('honours --days and rejects nonsense', function (): void {
        EmailLog::factory()->create(['created_at' => now()->subDays(8)]);
        EmailLog::factory()->create(['created_at' => now()->subDays(2)]);

        $this->artisan('email-logs:prune', ['--days' => 7])->assertSuccessful();
        expect(EmailLog::query()->count())->toBe(1);

        $this->artisan('email-logs:prune', ['--days' => 0])->assertFailed();
        $this->artisan('email-logs:prune', ['--days' => 'abc'])->assertFailed();
        expect(EmailLog::query()->count())->toBe(1);
    });

    it('does nothing and logs nothing when there is nothing to prune', function (): void {
        $this->artisan('email-logs:prune')->assertSuccessful();

        expect(ActivityLog::query()->where('action', 'email_logs.pruned')->count())->toBe(0);
    });

    it('is scheduled daily', function (): void {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains((string) $event->command, 'email-logs:prune'));

        expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('0 0 * * *');
    });
});
