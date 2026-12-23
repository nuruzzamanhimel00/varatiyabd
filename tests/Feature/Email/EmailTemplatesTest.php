<?php

use App\Models\ActivityLog;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Notifications\BaseAppNotification;
use App\Notifications\PropertyApprovedNotification;
use App\Notifications\PropertyRejectedNotification;
use App\Notifications\SavedSearchDigest;
use App\Notifications\VisitRequestNotification;
use App\Support\Email\EmailTemplateCatalog;
use App\Support\Email\EmailTemplateRenderer;
use Illuminate\Support\Facades\Notification;

function mailFor(BaseAppNotification $notification, User $user, string $locale = 'en'): array
{
    $previous = app()->getLocale();
    app()->setLocale($locale);

    try {
        $mail = $notification->toMail($user);

        return [
            'subject' => $mail->subject,
            'lines' => $mail->introLines,
            'outro' => $mail->outroLines,
            'action' => $mail->actionText,
            'url' => $mail->actionUrl,
            'greeting' => $mail->greeting,
            'mail' => $mail,
        ];
    } finally {
        app()->setLocale($previous);
    }
}

beforeEach(function (): void {
    $this->owner = User::factory()->approved()->seller()->create(['name' => 'Rahim', 'locale' => 'en']);
    $this->notification = fn () => new PropertyApprovedNotification(7, 'Lake view flat');
});

it('falls back to the built-in wording when there is no template', function (): void {
    $mail = mailFor(($this->notification)(), $this->owner);

    expect($mail['subject'])->toBe(__('properties.mail.approved.subject', ['title' => 'Lake view flat'], 'en'))
        ->and($mail['lines'])->toBe([__('properties.mail.approved.line', ['title' => 'Lake view flat', 'reason' => ''], 'en')]);
});

it('uses an admin template and replaces placeholders', function (): void {
    EmailTemplate::factory()->create([
        'type' => 'property.approved',
        'subject_en' => 'Good news, {name}!',
        'body_en' => "{title} is live on {site_name}.\nSee it here: {url}",
    ]);

    $mail = mailFor(($this->notification)(), $this->owner);

    expect($mail['subject'])->toBe('Good news, Rahim!')
        ->and($mail['lines'])->toBe(['Lake view flat is live on '.config('app.name').'.', 'See it here: '.url('/en/properties/7')])
        ->and($mail['action'])->toBe(__('properties.mail.approved.action', [], 'en'))
        ->and($mail['url'])->toBe(url('/en/properties/7'))
        ->and($mail['greeting'])->toBe(__('properties.mail.greeting', ['name' => 'Rahim'], 'en'));
});

it('uses the template of the recipients language and falls back for the other', function (): void {
    EmailTemplate::factory()->create([
        'type' => 'property.approved',
        'subject_bn' => null,
        'body_bn' => null,
        'subject_en' => 'English only',
        'body_en' => 'English body',
    ]);

    $bangla = User::factory()->approved()->create(['name' => 'রহিম', 'locale' => 'bn']);

    expect(mailFor(($this->notification)(), $this->owner, 'en')['subject'])->toBe('English only')
        ->and(mailFor(($this->notification)(), $bangla, 'bn')['subject'])
        ->toBe(__('properties.mail.approved.subject', ['title' => 'Lake view flat'], 'bn'));
});

it('overrides only the fields that are filled', function (): void {
    EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Only the subject', 'body_en' => '   ']);

    $mail = mailFor(($this->notification)(), $this->owner);

    expect($mail['subject'])->toBe('Only the subject')
        ->and($mail['lines'])->toBe([__('properties.mail.approved.line', ['title' => 'Lake view flat', 'reason' => ''], 'en')]);
});

it('leaves unknown placeholders as typed and ignores other types', function (): void {
    EmailTemplate::factory()->create(['type' => 'property.rejected', 'subject_en' => 'Rejected', 'body_en' => 'x']);
    EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Hi {nope}', 'body_en' => 'Keep {nope} and {title}']);

    $mail = mailFor(($this->notification)(), $this->owner);

    expect($mail['subject'])->toBe('Hi {nope}')
        ->and($mail['lines'])->toBe(['Keep {nope} and Lake view flat']);
});

it('escapes user-supplied values so they cannot inject markup or links', function (): void {
    EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Re: {title}', 'body_en' => 'Your listing {title}']);

    $evil = new PropertyApprovedNotification(7, "**bold** [click](https://evil.test) <script>alert(1)</script>\nsecond line");
    $mail = mailFor($evil, $this->owner);

    expect($mail['subject'])->toBe('Re: **bold** [click](https://evil.test) <script>alert(1)</script> second line')
        ->and($mail['lines'][0])->toContain('\*\*bold\*\*')->toContain('\[click\]')
        ->and($mail['lines'])->toHaveCount(2);

    $html = (string) $mail['mail']->render();
    expect($html)->not->toContain('<script>')->not->toContain('href="https://evil.test"');
});

it('exposes the right placeholders per type', function (): void {
    expect(EmailTemplateCatalog::placeholders('property.rejected'))->toEqualCanonicalizing(['title', 'reason', 'name', 'site_name', 'url'])
        ->and(EmailTemplateCatalog::placeholders('visit.requested'))->toContain('actor', 'property', 'date', 'time', 'name')
        ->and(EmailTemplateCatalog::placeholders('saved_search.digest'))->toEqualCanonicalizing(['name', 'search_name', 'count', 'titles', 'site_name', 'url'])
        ->and(EmailTemplateCatalog::placeholders('support.ticket_replied'))->toContain('number', 'subject');

    $template = EmailTemplate::factory()->create(['type' => 'visit.accepted', 'subject_en' => 'Visit on {date} at {time}', 'body_en' => '{actor} accepted {property}']);
    $mail = mailFor(new VisitRequestNotification('accepted', 'Karim', 'Flat 3', '2026-12-30', '10:30'), $this->owner);

    expect($mail['subject'])->toBe('Visit on 2026-12-30 at 10:30')->and($mail['lines'])->toBe(['Karim accepted Flat 3']);
    $template->delete();
});

it('keeps both the search name and the recipient name apart in saved search mail', function (): void {
    EmailTemplate::factory()->create(['type' => 'saved_search.digest', 'subject_en' => '{name}: {count} new for {search_name}', 'body_en' => '{titles}']);

    $mail = mailFor(new SavedSearchDigest(1, '2 bed Dhaka', 3, ['A', 'B'], '/properties'), $this->owner);

    expect($mail['subject'])->toBe('Rahim: 3 new for 2 bed Dhaka')->and($mail['lines'])->toBe(['A, B']);
});

it('has a catalog entry for every notification class', function (): void {
    $covered = collect(EmailTemplateCatalog::types())
        ->map(fn (string $type): string => EmailTemplateCatalog::sample($type, 'en')::class)
        ->unique()
        ->all();

    $classes = collect(glob(app_path('Notifications/*.php')) ?: [])
        ->map(fn (string $file): string => 'App\\Notifications\\'.basename($file, '.php'))
        ->filter(fn (string $class): bool => is_subclass_of($class, BaseAppNotification::class) && ! (new ReflectionClass($class))->isAbstract())
        ->values()
        ->all();

    expect(array_diff($classes, $covered))->toBe([]);
});

it('renders every catalog type in both languages with the shared placeholders', function (string $type, string $locale): void {
    $rendered = EmailTemplateCatalog::render($type, $locale);

    expect($rendered['subject'])->not->toBe('')
        ->and(array_keys($rendered['values']))->toContain('name', 'site_name', 'url')
        ->and(EmailTemplateCatalog::sample($type, $locale)->type())->toBe($type);

    $restored = unserialize(serialize(EmailTemplateCatalog::sample($type, $locale)));
    expect($restored->type())->toBe($type);
})->with(fn () => collect(EmailTemplateCatalog::types())->flatMap(fn (string $type): array => [
    "{$type} bn" => [$type, 'bn'],
    "{$type} en" => [$type, 'en'],
])->all());

it('keeps working when the templates table is unreadable', function (): void {
    EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Custom']);
    Schema::drop('email_templates');
    EmailTemplateRenderer::forget();

    expect(mailFor(($this->notification)(), $this->owner)['subject'])->toBe(__('properties.mail.approved.subject', ['title' => 'Lake view flat'], 'en'));
});

describe('admin pages', function (): void {
    beforeEach(function (): void {
        $this->admin = User::factory()->approved()->admin()->create();
    });

    it('lists every type with its category and whether it is customised', function (): void {
        EmailTemplate::factory()->create(['type' => 'property.approved']);

        $this->actingAs($this->admin)->get('/admin/email-templates')->assertOk()->assertInertia(fn ($page) => $page
            ->component('admin/email-templates/index')
            ->has('templates', count(EmailTemplateCatalog::types()))
            ->where('templates', fn ($rows) => collect($rows)->firstWhere('type', 'property.approved')['customised'] === true
                && collect($rows)->firstWhere('type', 'property.approved')['category'] === 'property_updates'
                && collect($rows)->firstWhere('type', 'account.approved')['category'] === 'mandatory'
                && collect($rows)->firstWhere('type', 'account.approved')['customised'] === false));

        $this->actingAs($this->admin)->get('/en/admin/email-templates')->assertOk();
    });

    it('shows the editor with defaults, sample data and placeholders', function (): void {
        EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Mine', 'body_en' => 'My body']);

        $this->actingAs($this->admin)->get('/admin/email-templates/property.approved')->assertOk()->assertInertia(fn ($page) => $page
            ->component('admin/email-templates/edit')
            ->where('type', 'property.approved')
            ->where('category', 'property_updates')
            ->where('customised', true)
            ->where('locales.en.subject', 'Mine')
            ->where('locales.bn.subject', '')
            ->where('locales.en.sample.name', 'Rahim Uddin')
            ->where('locales.bn.sample.name', 'রহিম উদ্দিন')
            ->where('locales.en.default_subject', fn ($subject) => $subject !== '')
            ->where('placeholders', fn ($list) => collect($list)->contains('title') && collect($list)->contains('url')));
    });

    it('saves a template, refreshes the cache and writes an audit entry', function (): void {
        $this->actingAs($this->admin)->get('/admin/email-templates/property.approved');
        EmailTemplateRenderer::forget();

        $this->actingAs($this->admin)->put('/admin/email-templates/property.approved', [
            'subject_en' => 'Hello {name}',
            'subject_bn' => '',
            'body_en' => "Line one\n\nLine two {title}",
            'body_bn' => 'আপনার বিজ্ঞাপন {title} চালু হয়েছে।',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $template = EmailTemplate::query()->where('type', 'property.approved')->firstOrFail();
        expect($template->subject_bn)->toBeNull()
            ->and($template->subject_en)->toBe('Hello {name}')
            ->and($template->updated_by)->toBe($this->admin->id);

        expect(mailFor(($this->notification)(), $this->owner)['subject'])->toBe('Hello Rahim');

        $log = ActivityLog::query()->where('action', 'email_template.updated')->firstOrFail();
        expect($log->user_id)->toBe($this->admin->id)
            ->and($log->properties['type'])->toBe('property.approved')
            ->and($log->properties['fields'])->toEqualCanonicalizing(['subject_en', 'body_en', 'body_bn']);

        $this->actingAs($this->admin)->put('/admin/email-templates/property.approved', [
            'subject_en' => 'Hello {name}', 'subject_bn' => '', 'body_en' => "Line one\n\nLine two {title}", 'body_bn' => 'আপনার বিজ্ঞাপন {title} চালু হয়েছে।',
        ]);
        expect(ActivityLog::query()->where('action', 'email_template.updated')->count())->toBe(1);
    });

    it('removes the row when every field is blank', function (): void {
        EmailTemplate::factory()->create(['type' => 'property.approved']);

        $this->actingAs($this->admin)->put('/admin/email-templates/property.approved', [
            'subject_en' => ' ', 'subject_bn' => '', 'body_en' => '', 'body_bn' => null,
        ])->assertSessionHasNoErrors();

        expect(EmailTemplate::query()->count())->toBe(0);
    });

    it('rejects html, unknown placeholders, newlines in the subject and over-long text', function (array $payload, string $field): void {
        $this->actingAs($this->admin)->put('/admin/email-templates/property.approved', $payload)->assertSessionHasErrors($field);

        expect(EmailTemplate::query()->count())->toBe(0);
    })->with([
        'html body' => [['body_en' => 'Hi <b>there</b>'], 'body_en'],
        'html subject' => [['subject_bn' => '<script>x</script>'], 'subject_bn'],
        'unknown placeholder' => [['body_en' => 'Hi {property_title}'], 'body_en'],
        'placeholder of another type' => [['subject_en' => 'Visit {date}'], 'subject_en'],
        'newline in subject' => [['subject_en' => "Two\nlines"], 'subject_en'],
        'subject too long' => [['subject_en' => str_repeat('a', 151)], 'subject_en'],
        'body too long' => [['body_bn' => str_repeat('অ', 3001)], 'body_bn'],
    ]);

    it('names the unknown placeholder in the message', function (): void {
        $response = $this->actingAs($this->admin)->put('/admin/email-templates/property.approved', ['body_en' => 'Hi {oops}']);

        $response->assertSessionHasErrors('body_en');
        expect($response->getSession()->get('errors')->first('body_en'))->toContain('{oops}');
    });

    it('resets to the default wording and audits it', function (): void {
        EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Custom']);
        mailFor(($this->notification)(), $this->owner);

        $this->actingAs($this->admin)->delete('/admin/email-templates/property.approved')->assertSessionHas('success');

        expect(EmailTemplate::query()->count())->toBe(0)
            ->and(mailFor(($this->notification)(), $this->owner)['subject'])->toBe(__('properties.mail.approved.subject', ['title' => 'Lake view flat'], 'en'))
            ->and(ActivityLog::query()->where('action', 'email_template.reset')->count())->toBe(1);

        $this->actingAs($this->admin)->delete('/admin/email-templates/property.approved');
        expect(ActivityLog::query()->where('action', 'email_template.reset')->count())->toBe(1);
    });

    it('answers 404 for an unknown type', function (): void {
        $this->actingAs($this->admin)->get('/admin/email-templates/nope')->assertNotFound();
        $this->actingAs($this->admin)->put('/admin/email-templates/nope', ['body_en' => 'x'])->assertNotFound();
        $this->actingAs($this->admin)->delete('/admin/email-templates/nope')->assertNotFound();
        $this->actingAs($this->admin)->get('/admin/email-templates/account.verify_email')->assertNotFound();
    });

    it('is closed to non-admins and guests', function (): void {
        $seller = User::factory()->approved()->seller()->create();

        foreach (['get' => '/admin/email-templates', 'get ' => '/admin/email-templates/property.approved'] as $method => $url) {
            $this->actingAs($seller)->get($url)->assertForbidden();
            auth()->logout();
            $this->get($url)->assertRedirect('/admin/login');
        }

        $this->actingAs($seller)->put('/admin/email-templates/property.approved', ['body_en' => 'x'])->assertForbidden();
        $this->actingAs($seller)->delete('/admin/email-templates/property.approved')->assertForbidden();

        expect(EmailTemplate::query()->count())->toBe(0);
    });
});

it('sends the customised, localised mail through the real queue path', function (): void {
    EmailTemplate::factory()->create(['type' => 'property.approved', 'subject_en' => 'Live: {title}', 'body_en' => 'It is live.']);

    $this->owner->notify(new PropertyApprovedNotification(7, 'Lake view flat'));

    $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(1)
        ->and($messages->first()->getOriginalMessage()->getSubject())->toBe('Live: Lake view flat')
        ->and($messages->first()->getOriginalMessage()->getTo()[0]->getAddress())->toBe($this->owner->email);
});

it('survives a queue round trip with a template in place', function (): void {
    $notification = new PropertyRejectedNotification(1, 'Flat', 'Bad photos');
    $restored = unserialize(serialize($notification));

    EmailTemplate::factory()->create(['type' => 'property.rejected', 'subject_en' => '{reason}', 'body_en' => 'x']);

    expect(mailFor($restored, $this->owner)['subject'])->toBe('Bad photos');
    Notification::fake();
});
