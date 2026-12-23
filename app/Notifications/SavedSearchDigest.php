<?php

namespace App\Notifications;

use App\Enums\EmailCategory;
use App\Support\Locale;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Arr;

/**
 * One digest per saved search: how many new listings match, the newest few
 * titles and a link that replays the search. Only scalars are stored so a
 * queued job never depends on model state.
 */
class SavedSearchDigest extends BaseAppNotification
{
    /** Most titles listed in the digest. */
    public const TITLE_LIMIT = 3;

    /**
     * @param  list<string>  $titles  Newest matching titles (at most {@see self::TITLE_LIMIT}).
     */
    public function __construct(
        public int $savedSearchId,
        public string $searchName,
        public int $count,
        public array $titles,
        public string $path,
    ) {
        parent::__construct();
    }

    public function type(): string
    {
        return 'saved_search.digest';
    }

    public function category(): EmailCategory
    {
        return EmailCategory::SavedSearches;
    }

    /**
     * @return array<string, scalar|null>
     */
    protected function params(object $notifiable): array
    {
        return [
            'saved_search_id' => $this->savedSearchId,
            'name' => $this->searchName,
            'count' => $this->count,
            'titles' => implode(', ', $this->titles),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function templateValues(object $notifiable, ?MailMessage $mail = null): array
    {
        return [
            ...Arr::except(parent::templateValues($notifiable, $mail), ['saved_search_id']),
            'search_name' => $this->searchName,
            'count' => Locale::digits($this->count),
        ];
    }

    protected function url(object $notifiable): ?string
    {
        return $this->path;
    }

    protected function mailMessage(object $notifiable): MailMessage
    {
        $replace = ['name' => $this->searchName, 'count' => Locale::digits($this->count)];

        $mail = (new MailMessage)
            ->subject(__('saved_searches.mail.digest.subject', $replace))
            ->greeting(__('properties.mail.greeting', ['name' => $notifiable->name ?? '']))
            ->line(__('saved_searches.mail.digest.line', $replace));

        foreach ($this->titles as $title) {
            $mail->line('- '.$title);
        }

        $remaining = $this->count - count($this->titles);

        if ($remaining > 0) {
            $mail->line(__('saved_searches.mail.digest.more', ['count' => Locale::digits($remaining)]));
        }

        $locale = $notifiable->locale ?? Locale::default();

        return $mail
            ->action(__('saved_searches.mail.digest.action'), url(Locale::path($this->path, $locale)))
            ->line(__('saved_searches.mail.digest.footer'));
    }
}
