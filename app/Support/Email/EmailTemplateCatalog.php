<?php

namespace App\Support\Email;

use App\Enums\EmailCategory;
use App\Models\User;
use App\Notifications\AccountStatusNotification;
use App\Notifications\AccountVerifiedNotification;
use App\Notifications\BaseAppNotification;
use App\Notifications\ContactMessageReceived;
use App\Notifications\InquiryReceived;
use App\Notifications\PlaceSuggested;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyChangesRequestedNotification;
use App\Notifications\PropertyExpiredNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\ReportDismissed;
use App\Notifications\ReportResolved;
use App\Notifications\ReviewNotification;
use App\Notifications\SavedSearchDigest;
use App\Notifications\SupportTicketCreated;
use App\Notifications\SupportTicketReplied;
use App\Notifications\SupportTicketStatusChanged;
use App\Notifications\SupportTicketUserReplied;
use App\Notifications\VisitRequestNotification;
use Closure;
use InvalidArgumentException;

/**
 * Every notification type whose email wording an admin can edit (SRS 14.3).
 *
 * Each entry builds a sample notification, which is the single source of the
 * type's category, its available `{placeholders}` (the keys of
 * {@see BaseAppNotification::templateValues()}), the sample values shown in
 * the preview and the default wording. Adding a notification type means adding
 * one line here (a test fails if a type is missing).
 *
 * Verification and password-reset mail are deliberately not templated: they
 * carry security links and stay under the code's control.
 */
final class EmailTemplateCatalog
{
    /** @var array<string, Closure(string): BaseAppNotification>|null */
    private static ?array $samples = null;

    /**
     * @return array<string, Closure(string): BaseAppNotification> Sample builder by type, taking the locale.
     */
    private static function samples(): array
    {
        return self::$samples ??= [
            'account.approved' => fn (string $l) => new AccountStatusNotification('approved'),
            'account.rejected' => fn (string $l) => new AccountStatusNotification('rejected', self::reason($l)),
            'account.suspended' => fn (string $l) => new AccountStatusNotification('suspended', self::reason($l)),
            'account.blocked' => fn (string $l) => new AccountStatusNotification('blocked', self::reason($l)),
            'account.reactivated' => fn (string $l) => new AccountStatusNotification('reactivated'),
            'account.admin_verified' => fn (string $l) => new AccountVerifiedNotification,
            'property.approved' => fn (string $l) => new PropertyApprovedNotification(1, self::property($l)),
            'property.rejected' => fn (string $l) => new PropertyRejectedNotification(1, self::property($l), self::reason($l)),
            'property.changes_requested' => fn (string $l) => new PropertyChangesRequestedNotification(1, self::property($l), self::reason($l)),
            'property.expired' => fn (string $l) => new PropertyExpiredNotification(1, self::property($l)),
            'inquiry.received' => fn (string $l) => new InquiryReceived(self::person($l), self::property($l)),
            'visit.requested' => fn (string $l) => self::visit('requested', $l),
            'visit.cancelled' => fn (string $l) => self::visit('cancelled', $l),
            'visit.reschedule_accepted' => fn (string $l) => self::visit('reschedule_accepted', $l),
            'visit.accepted' => fn (string $l) => self::visit('accepted', $l),
            'visit.rejected' => fn (string $l) => self::visit('rejected', $l),
            'visit.rescheduled' => fn (string $l) => self::visit('rescheduled', $l),
            'visit.completed' => fn (string $l) => self::visit('completed', $l),
            'saved_search.digest' => fn (string $l) => new SavedSearchDigest(
                1,
                $l === 'bn' ? 'ঢাকায় ২ বেডরুম' : '2 bedrooms in Dhaka',
                5,
                [self::property($l), $l === 'bn' ? 'উত্তরায় ফ্ল্যাট' : 'Flat in Uttara', $l === 'bn' ? 'মিরপুরে বাসা' : 'House in Mirpur'],
                '/properties',
            ),
            'support.ticket_created' => fn (string $l) => new SupportTicketCreated(1, 'TKT-2026-00001', self::subject($l)),
            'support.ticket_replied' => fn (string $l) => new SupportTicketReplied(1, 'TKT-2026-00001', self::subject($l)),
            'support.ticket_user_replied' => fn (string $l) => new SupportTicketUserReplied(1, 'TKT-2026-00001', self::subject($l)),
            'support.ticket_resolved' => fn (string $l) => new SupportTicketStatusChanged(1, 'TKT-2026-00001', self::subject($l), 'resolved'),
            'support.ticket_closed' => fn (string $l) => new SupportTicketStatusChanged(1, 'TKT-2026-00001', self::subject($l), 'closed'),
            'support.contact_received' => fn (string $l) => new ContactMessageReceived(1, self::subject($l)),
            'place.suggested' => fn (string $l) => new PlaceSuggested(1, self::landmark($l)),
            'report.resolved' => fn (string $l) => new ReportResolved(self::property($l)),
            'report.dismissed' => fn (string $l) => new ReportDismissed(self::property($l)),
            'review.received' => fn (string $l) => new ReviewNotification('received', self::person($l), null, '/my-reviews'),
            'review.approved' => fn (string $l) => new ReviewNotification('approved', self::person($l), null, '/sellers/1'),
            'review.rejected' => fn (string $l) => new ReviewNotification('rejected', self::person($l), self::reason($l), '/sellers/1'),
            'review.warned' => fn (string $l) => new ReviewNotification('warned', self::person($l), self::reason($l), '/sellers/1'),
        ];
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(self::samples());
    }

    public static function has(string $type): bool
    {
        return isset(self::samples()[$type]);
    }

    public static function category(string $type): EmailCategory
    {
        return self::sample($type, 'en')->category();
    }

    /**
     * A throwaway notification of this type filled with sample data.
     */
    public static function sample(string $type, string $locale): BaseAppNotification
    {
        $builder = self::samples()[$type] ?? throw new InvalidArgumentException("Unknown email type {$type}");

        return $builder($locale);
    }

    /**
     * An unsaved recipient used to render samples.
     */
    public static function sampleUser(string $locale): User
    {
        return new User([
            'name' => $locale === 'bn' ? 'রহিম উদ্দিন' : 'Rahim Uddin',
            'email' => 'sample@example.test',
            'locale' => $locale,
        ]);
    }

    /**
     * The `{placeholders}` a template of this type may use.
     *
     * @return list<string>
     */
    public static function placeholders(string $type): array
    {
        return array_keys(self::render($type, 'en')['values']);
    }

    /**
     * The built-in wording and sample values for a locale.
     *
     * @return array{subject: string, body: string, values: array<string, string>}
     */
    public static function render(string $type, string $locale): array
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            $notification = self::sample($type, $locale);
            $user = self::sampleUser($locale);
            $mail = $notification->defaultMail($user);

            return [
                'subject' => (string) $mail->subject,
                'body' => implode("\n", array_map(fn ($line): string => (string) $line, $mail->introLines)),
                'values' => $notification->templateValues($user, $mail),
            ];
        } finally {
            app()->setLocale($previous);
        }
    }

    private static function property(string $locale): string
    {
        return $locale === 'bn' ? 'ধানমন্ডিতে ২ বেডরুমের ফ্ল্যাট' : '2-bedroom flat in Dhanmondi';
    }

    private static function landmark(string $locale): string
    {
        return $locale === 'bn' ? 'ঢাকা মেডিকেল কলেজ' : 'Dhaka Medical College';
    }

    private static function person(string $locale): string
    {
        return $locale === 'bn' ? 'করিম' : 'Karim';
    }

    private static function reason(string $locale): string
    {
        return $locale === 'bn' ? 'ছবিগুলো স্পষ্ট নয়।' : 'The photos are not clear.';
    }

    private static function subject(string $locale): string
    {
        return $locale === 'bn' ? 'ভাড়ার তথ্য নিয়ে প্রশ্ন' : 'Question about the rent';
    }

    private static function visit(string $event, string $locale): VisitRequestNotification
    {
        return new VisitRequestNotification($event, self::person($locale), self::property($locale), '2026-12-30', '10:30');
    }
}
