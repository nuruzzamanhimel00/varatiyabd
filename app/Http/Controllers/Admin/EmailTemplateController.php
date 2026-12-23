<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Email\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Email\EmailTemplateCatalog;
use App\Support\Email\EmailTemplateRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin editor for the wording of notification emails (SRS 14.3).
 *
 * Templates are keyed by notification type; an unknown type answers 404 here
 * (not in a route constraint) so the route stays constraint-free.
 */
class EmailTemplateController extends Controller
{
    private const LOCALES = ['bn', 'en'];

    public function index(): Response
    {
        Gate::authorize('viewAny', EmailTemplate::class);

        $templates = EmailTemplate::query()->get()->keyBy('type');

        return Inertia::render('admin/email-templates/index', [
            'templates' => array_map(fn (string $type): array => [
                'type' => $type,
                'category' => EmailTemplateCatalog::category($type)->value,
                'customised' => $this->isCustomised($templates->get($type)),
            ], EmailTemplateCatalog::types()),
        ]);
    }

    public function edit(string $type): Response
    {
        Gate::authorize('viewAny', EmailTemplate::class);
        abort_unless(EmailTemplateCatalog::has($type), 404);

        $template = EmailTemplate::query()->where('type', $type)->first();
        $locales = [];

        foreach (self::LOCALES as $locale) {
            $default = EmailTemplateCatalog::render($type, $locale);

            $locales[$locale] = [
                'subject' => $template?->subjectFor($locale) ?? '',
                'body' => $template?->bodyFor($locale) ?? '',
                'default_subject' => $default['subject'],
                'default_body' => $default['body'],
                'sample' => $default['values'],
            ];
        }

        return Inertia::render('admin/email-templates/edit', [
            'type' => $type,
            'category' => EmailTemplateCatalog::category($type)->value,
            'placeholders' => EmailTemplateCatalog::placeholders($type),
            'customised' => $this->isCustomised($template),
            'locales' => $locales,
            'limits' => [
                'subject' => UpdateEmailTemplateRequest::SUBJECT_MAX,
                'body' => UpdateEmailTemplateRequest::BODY_MAX,
            ],
        ]);
    }

    public function update(UpdateEmailTemplateRequest $request, string $type): RedirectResponse
    {
        Gate::authorize('update', EmailTemplate::class);
        abort_unless(EmailTemplateCatalog::has($type), 404);

        /** @var User $admin */
        $admin = $request->user();
        $fields = $request->templateFields();

        $changed = DB::transaction(function () use ($type, $fields, $admin): array {
            $template = EmailTemplate::query()->where('type', $type)->first();
            $before = $template === null ? [] : $template->only(array_keys($fields));

            if (! array_filter($fields, fn (?string $value): bool => $value !== null)) {
                $template?->delete();
            } else {
                EmailTemplate::query()->updateOrCreate(['type' => $type], [...$fields, 'updated_by' => $admin->getKey()]);
            }

            return array_keys(array_filter(
                $fields,
                fn (?string $value, string $field): bool => ($before[$field] ?? null) !== $value,
                ARRAY_FILTER_USE_BOTH,
            ));
        });

        EmailTemplateRenderer::forget();

        if ($changed !== []) {
            ActivityLogger::log($admin, 'email_template.updated', null, ['type' => $type, 'fields' => $changed]);
        }

        return back()->with('success', __('email.template.saved'));
    }

    /**
     * Drop the override so the built-in wording applies again.
     */
    public function destroy(Request $request, string $type): RedirectResponse
    {
        Gate::authorize('delete', EmailTemplate::class);
        abort_unless(EmailTemplateCatalog::has($type), 404);

        /** @var User $admin */
        $admin = $request->user();

        $deleted = EmailTemplate::query()->where('type', $type)->delete();

        EmailTemplateRenderer::forget();

        if ($deleted > 0) {
            ActivityLogger::log($admin, 'email_template.reset', null, ['type' => $type]);
        }

        return back()->with('success', __('email.template.reset'));
    }

    private function isCustomised(?EmailTemplate $template): bool
    {
        return $template !== null && (
            $template->subjectFor('bn') !== null || $template->subjectFor('en') !== null
            || $template->bodyFor('bn') !== null || $template->bodyFor('en') !== null
        );
    }
}
