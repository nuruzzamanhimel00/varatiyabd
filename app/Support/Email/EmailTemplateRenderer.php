<?php

namespace App\Support\Email;

use App\Models\EmailTemplate;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Applies an admin-edited template (SRS 14.3) on top of the message a
 * notification built from the translation files.
 *
 * A template replaces the subject and the message lines; the greeting, the
 * action button and any closing lines stay as the notification made them.
 * Blank fields, or no row at all, leave the default wording untouched.
 * Bodies are plain text: values are escaped for markdown before they are
 * substituted, and `{unknown}` placeholders are left as typed.
 */
final class EmailTemplateRenderer
{
    public const CACHE_KEY = 'email.templates';

    /** Placeholder values that are our own, safe-to-embed strings (never user input). */
    private const TRUSTED_KEYS = ['url', 'site_name'];

    /**
     * @param  array<string, string>  $values  Placeholder => value.
     */
    public function apply(string $type, MailMessage $mail, array $values, ?string $locale = null): MailMessage
    {
        $template = $this->template($type);

        if ($template === null) {
            return $mail;
        }

        $locale = Locale::isSupported($locale ?? Locale::current()) ? ($locale ?? Locale::current()) : Locale::default();

        $subject = $template->subjectFor($locale);
        $body = $template->bodyFor($locale);

        if ($subject !== null) {
            $mail->subject(self::oneLine(self::fill($subject, $values, escape: false)));
        }

        if ($body !== null) {
            $lines = preg_split('/\R/', self::fill($body, $values, escape: true)) ?: [];
            $mail->introLines = array_values(array_filter(
                array_map('trim', $lines),
                fn (string $line): bool => $line !== '',
            ));
        }

        return $mail;
    }

    /**
     * Replace `{key}` for every known key; unknown placeholders stay as typed.
     *
     * @param  array<string, string>  $values
     */
    public static function fill(string $text, array $values, bool $escape): string
    {
        return (string) preg_replace_callback('/\{([a-z_]+)\}/', function (array $match) use ($values, $escape): string {
            $key = $match[1];

            if (! array_key_exists($key, $values)) {
                return $match[0];
            }

            return $escape && ! in_array($key, self::TRUSTED_KEYS, true)
                ? self::escapeMarkdown($values[$key])
                : $values[$key];
        }, $text);
    }

    /**
     * Every `{placeholder}` written in a text, in order of first appearance.
     *
     * @return list<string>
     */
    public static function placeholdersIn(string $text): array
    {
        preg_match_all('/\{([a-z_]+)\}/', $text, $matches);

        return array_values(array_unique($matches[1]));
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('Email template cache could not be cleared', ['error' => $exception->getMessage()]);
        }
    }

    private function template(string $type): ?EmailTemplate
    {
        try {
            /** @var Collection<string, EmailTemplate> $templates */
            $templates = Cache::rememberForever(self::CACHE_KEY, fn (): Collection => EmailTemplate::query()->get()->keyBy('type'));
        } catch (Throwable $exception) {
            Log::warning('Email templates fell back to the default wording', ['error' => $exception->getMessage()]);

            return null;
        }

        return $templates->get($type);
    }

    private static function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private static function escapeMarkdown(string $value): string
    {
        return (string) preg_replace('/([\\\\`*_\[\]])/', '\\\\$1', $value);
    }
}
