<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\StoreContactMessageRequest;
use App\Services\Seo\SeoData;
use App\Services\Support\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public Contact Us page and form (SRS 13.1). Open to guests.
 */
class ContactController extends Controller
{
    public function __construct(private readonly ContactMessageService $contact) {}

    public function create(Request $request): Response
    {
        $user = $request->user();
        $title = (string) __('support.contact.title');
        $routeName = 'pages.contact';

        return Inertia::render('public/contact', [
            'form_token' => $this->contact->issueToken(),
            'prefill' => $user === null ? null : [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
            'limits' => [
                'message_max' => (int) config('support.contact.message_max'),
                'subject_max' => (int) config('support.contact.subject_max'),
                'attachment_max_kb' => (int) config('support.attachments.max_kb'),
            ],
            'seo' => SeoData::make(
                title: SeoData::title($title),
                description: (string) __('support.contact.description'),
                routeName: $routeName,
                jsonLd: [
                    '@context' => 'https://schema.org',
                    '@graph' => [[
                        '@type' => 'BreadcrumbList',
                        'itemListElement' => [
                            ['@type' => 'ListItem', 'position' => 1, 'name' => __('pages.breadcrumbHome'), 'item' => SeoData::routeUrl('home')],
                            ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => SeoData::routeUrl($routeName)],
                        ],
                    ]],
                ],
            ),
        ]);
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        // A bot that filled the hidden field gets the same answer as a person, and nothing is stored.
        if ($request->honeypotFilled()) {
            return back()->with('success', __('support.contact.sent'));
        }

        $token = $request->input('form_token');

        $token = is_string($token) ? $token : null;

        $this->contact->assertHumanTiming($token);
        $this->contact->throttle((string) $request->ip(), (string) $request->validated('email'));
        $this->contact->consumeToken($token);

        /** @var array{name: string, email: string, phone: string|null, subject: string, message: string} $data */
        $data = $request->safe()->only(['name', 'email', 'phone', 'subject', 'message']);

        $attachment = $request->file('attachment');

        $this->contact->record(
            $data + ['phone' => null],
            $attachment instanceof UploadedFile ? $attachment : null,
            $request->user(),
            (string) $request->ip(),
        );

        return back()->with('success', __('support.contact.sent'));
    }
}
