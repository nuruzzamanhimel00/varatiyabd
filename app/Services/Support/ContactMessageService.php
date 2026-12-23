<?php

namespace App\Services\Support;

use App\Models\ContactMessage;
use App\Models\User;
use App\Notifications\ContactMessageReceived;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Spam control and storage for the public Contact Us form (SRS 13.1): a
 * signed render timestamp (too-fast submissions are rejected), a per-IP and
 * per-IP+email hourly limit, and a stored IP hash instead of the address.
 */
final class ContactMessageService
{
    private const HOUR_IN_SECONDS = 3600;

    public function __construct(private readonly AttachmentStorage $attachments) {}

    /**
     * An encrypted one-time nonce and timestamp rendered into the form.
     */
    public function issueToken(): string
    {
        return Crypt::encryptString(Str::random(24).'|'.now()->getTimestamp());
    }

    /**
     * Burn the token so the same form render cannot be submitted twice.
     */
    public function consumeToken(?string $token): void
    {
        $ttl = (int) config('support.contact.form_token_ttl_minutes') * 60;

        if ($token === null || ! Cache::add('contact:token:'.sha1($token), true, $ttl)) {
            throw ValidationException::withMessages(['form_token' => __('support.contact.token_expired')]);
        }
    }

    /**
     * Reject a missing, forged or stale token (`form_token` error) and a
     * submission that came back faster than a person can type (`form` error).
     */
    public function assertHumanTiming(?string $token): void
    {
        $issuedAt = $this->issuedAt($token);

        if ($issuedAt === null || now()->getTimestamp() - $issuedAt > (int) config('support.contact.form_token_ttl_minutes') * 60) {
            throw ValidationException::withMessages(['form_token' => __('support.contact.token_expired')]);
        }

        if (now()->getTimestamp() - $issuedAt < (int) config('support.contact.min_fill_seconds')) {
            throw ValidationException::withMessages(['form' => __('support.contact.too_fast')]);
        }
    }

    /**
     * Count this attempt and refuse it when the sender or the address has sent too much.
     * The message is the same whichever limit was hit.
     */
    public function throttle(string $ip, string $email): void
    {
        $ipKey = 'contact:ip:'.sha1($ip);
        $pairKey = 'contact:pair:'.sha1($ip.'|'.$email);

        if (
            RateLimiter::tooManyAttempts($ipKey, (int) config('support.contact.per_ip_per_hour'))
            || RateLimiter::tooManyAttempts($pairKey, (int) config('support.contact.per_email_per_hour'))
        ) {
            throw ValidationException::withMessages(['form' => __('support.contact.rate_limited')]);
        }

        RateLimiter::hit($ipKey, self::HOUR_IN_SECONDS);
        RateLimiter::hit($pairKey, self::HOUR_IN_SECONDS);
    }

    /**
     * Store the message and tell the admins.
     *
     * @param  array{name: string, email: string, phone: string|null, subject: string, message: string}  $data
     */
    public function record(array $data, ?UploadedFile $attachment, ?User $user, string $ip): ContactMessage
    {
        $file = $attachment === null ? null : $this->attachments->store($attachment, 'support/contact');

        $message = ContactMessage::query()->create([
            ...$data,
            'attachment_path' => $file['path'] ?? null,
            'attachment_name' => $file['name'] ?? null,
            'attachment_mime' => $file['mime'] ?? null,
            'attachment_size' => $file['size'] ?? null,
            'user_id' => $user?->getKey(),
            'ip_hash' => hash_hmac('sha256', $ip, (string) config('app.key')),
        ]);

        Notification::send(
            SupportTicketService::activeAdmins(),
            new ContactMessageReceived($message->getKey(), $message->subject),
        );

        return $message;
    }

    private function issuedAt(?string $token): ?int
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $value = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        $parts = explode('|', $value);

        return count($parts) === 2 && $parts[0] !== '' && ctype_digit($parts[1]) ? (int) $parts[1] : null;
    }
}
