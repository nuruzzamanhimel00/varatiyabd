import { useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    CircleAlert,
    Save,
    Send,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { localizeDigits } from '@/lib/format';
import { localizedHref } from '@/lib/locale';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/seller/properties';
import type {
    PropertyFormData,
    PropertyFormPageProps,
} from '@/types/seller-property';
import {
    LOCKED_WHEN_CLOSED,
    STEP_IDS,
    categoryOf,
    formDataFrom,
    pruneAttributes,
    stepForError,
} from './form-helpers';
import type { StepId } from './form-helpers';
import { HouseProgress } from './HouseProgress';
import {
    BasicsStep,
    ContactStep,
    DetailsStep,
    LocationStep,
    PhotosStep,
    PricingStep,
    ReviewStep,
} from './steps';
import type { StepContext } from './steps';

function initialStep(url: string): number {
    const query = url.split('?')[1] ?? '';
    const requested = new URLSearchParams(query).get('step');
    const index = STEP_IDS.findIndex((id) => id === requested);

    return index >= 0 ? index : 0;
}

/**
 * Sectioned listing form shared by create and edit. One `useForm` holds every
 * field; steps are free to visit in any order and the server stays the
 * authority on validity (errors send the seller to the right step). "Save
 * draft" never submits for approval; "Submit" saves and then submits.
 */
const REQUIRED_BASICS = ['title', 'category_id', 'description'] as const;

export function PropertyWizard(page: PropertyFormPageProps) {
    const t = useT();
    const { locale } = useLocale();
    const { url } = usePage();
    const form = useForm<PropertyFormData>(
        formDataFrom(page.property, page.default_phone),
    );
    const [stepIndex, setStepIndex] = useState(() => initialStep(url));
    const heading = useRef<HTMLHeadingElement>(null);

    const propertyId = page.property?.id ?? null;
    const lockKeyFields = ['rented', 'unavailable'].includes(page.status);
    const canSubmit = page.can.submit === true;
    const step: StepId = STEP_IDS[stepIndex];

    const ctx: StepContext = {
        data: form.data,
        setData: (key, value) => form.setData(key, value as never),
        errors: form.errors,
        lockKeyFields,
        page,
    };

    function go(index: number): void {
        setStepIndex(index);
        requestAnimationFrame(() => heading.current?.focus());
    }

    /**
     * Light client-side check of the required fields on step 1 before "Next".
     * The server stays the source of truth (it validates everything on save).
     */
    function next(): void {
        if (step === 'basics') {
            const missing = REQUIRED_BASICS.filter(
                (field) => String(form.data[field] ?? '').trim() === '',
            );

            form.clearErrors(...REQUIRED_BASICS);

            if (missing.length > 0) {
                form.setError(
                    Object.fromEntries(
                        missing.map((field) => [
                            field,
                            t('a11y.fieldRequired'),
                        ]),
                    ) as Partial<
                        Record<(typeof REQUIRED_BASICS)[number], string>
                    >,
                );
                focusFirstInvalidSoon();

                return;
            }
        }

        go(stepIndex + 1);
    }

    function send(submit: boolean): void {
        form.transform((data) => ({
            ...data,
            attributes: pruneAttributes(
                categoryOf(page.categories, data.category_id),
                data.subcategory_id,
                data.attributes,
            ),
            submit,
        }));

        const options = {
            preserveScroll: true,
            onError: (errors: Record<string, string>) => {
                const first = Object.keys(errors)[0];

                if (first) {
                    go(STEP_IDS.indexOf(stepForError(first)));
                    focusFirstInvalidSoon();
                }
            },
        };

        if (propertyId === null) {
            form.post(localizedHref(store.url(), locale), options);
        } else {
            form.put(
                localizedHref(update.url({ property: propertyId }), locale),
                options,
            );
        }
    }

    function onSubmit(event: FormEvent): void {
        event.preventDefault();
        send(false);
    }

    const errorMessages = Object.entries(form.errors);
    const stepName = (id: StepId) => t(`properties.steps.${id}`);
    const lockedHint = lockKeyFields
        ? LOCKED_WHEN_CLOSED.some((field) => form.errors[field] !== undefined)
        : false;

    return (
        <form onSubmit={onSubmit} noValidate className="space-y-6">
            <nav
                aria-label={t('properties.steps.label')}
                className="flex items-end gap-4"
            >
                <HouseProgress
                    step={stepIndex}
                    className="w-16 shrink-0 md:w-24"
                />
                <div className="min-w-0 flex-1">
                    <p className="text-sm font-medium text-ink-muted md:hidden">
                        {t('properties.steps.progress', {
                            current: stepIndex + 1,
                            total: STEP_IDS.length,
                            name: stepName(step),
                        })}
                    </p>
                    <div
                        className="mt-2 h-1.5 overflow-hidden rounded-pill bg-surface-sunken md:hidden"
                        aria-hidden="true"
                    >
                        <div
                            className="h-full bg-brand-600 transition-all motion-reduce:transition-none"
                            style={{
                                width: `${((stepIndex + 1) / STEP_IDS.length) * 100}%`,
                            }}
                        />
                    </div>
                    <ol className="hidden flex-wrap gap-2 md:flex">
                        {STEP_IDS.map((id, index) => {
                            const active = index === stepIndex;
                            const hasError = errorMessages.some(
                                ([key]) => stepForError(key) === id,
                            );

                            return (
                                <li key={id} className="min-w-32 flex-1">
                                    <button
                                        type="button"
                                        onClick={() => go(index)}
                                        aria-current={
                                            active ? 'step' : undefined
                                        }
                                        className={cn(
                                            'flex min-h-11 w-full items-center gap-2 rounded-control border px-3 py-2 text-start text-sm font-medium transition-colors',
                                            active
                                                ? 'border-brand-600 bg-brand-50 text-brand-800'
                                                : 'border-line bg-surface text-ink-muted hover:bg-surface-sunken',
                                            hasError && 'border-danger-solid',
                                        )}
                                    >
                                        <span
                                            aria-hidden="true"
                                            className={cn(
                                                'inline-flex size-6 shrink-0 items-center justify-center rounded-full text-xs',
                                                active
                                                    ? 'bg-brand-600 text-white'
                                                    : 'bg-surface-sunken text-ink-muted',
                                            )}
                                        >
                                            {index < stepIndex ? (
                                                <Check className="size-4" />
                                            ) : (
                                                localizeDigits(
                                                    index + 1,
                                                    locale,
                                                )
                                            )}
                                        </span>
                                        <span
                                            className="line-clamp-2"
                                            title={stepName(id)}
                                        >
                                            {stepName(id)}
                                        </span>
                                        {hasError ? (
                                            <>
                                                <CircleAlert
                                                    aria-hidden="true"
                                                    className="ms-auto size-4 shrink-0 text-danger-fg"
                                                />
                                                <span className="sr-only">
                                                    {t('a11y.stepHasErrors')}
                                                </span>
                                            </>
                                        ) : null}
                                    </button>
                                </li>
                            );
                        })}
                    </ol>
                </div>
            </nav>

            {errorMessages.length > 0 ? (
                <Alert tone="danger" title={t('properties.form.fixErrors')}>
                    <ul className="list-disc space-y-1 ps-5">
                        {errorMessages.slice(0, 8).map(([key, message]) => (
                            <li key={key}>{message}</li>
                        ))}
                    </ul>
                </Alert>
            ) : null}
            {page.rejection_reason ? (
                <Alert
                    tone="warning"
                    title={t(
                        page.status === 'rejected'
                            ? 'properties.review.rejectedTitle'
                            : 'properties.review.changesTitle',
                    )}
                >
                    {page.rejection_reason}
                </Alert>
            ) : null}
            {lockedHint ? (
                <Alert tone="info">
                    {t('properties.form.lockedKeyFields')}
                </Alert>
            ) : null}

            <div className="rounded-card border border-line bg-surface p-4 shadow-card sm:p-6">
                <h2
                    ref={heading}
                    tabIndex={-1}
                    className="sr-only focus:outline-none"
                >
                    {stepName(step)}
                </h2>
                {step === 'basics' ? <BasicsStep {...ctx} /> : null}
                {step === 'details' ? <DetailsStep {...ctx} /> : null}
                {step === 'pricing' ? <PricingStep {...ctx} /> : null}
                {step === 'location' ? <LocationStep {...ctx} /> : null}
                {step === 'contact' ? <ContactStep {...ctx} /> : null}
                {step === 'photos' ? (
                    <PhotosStep
                        ctx={ctx}
                        propertyId={propertyId}
                        saving={form.processing}
                        onSaveDraft={() => send(false)}
                    />
                ) : null}
                {step === 'review' ? (
                    <ReviewStep ctx={ctx} propertyId={propertyId} />
                ) : null}
            </div>

            <div className="flex flex-wrap items-center justify-between gap-3">
                <Button
                    variant="outline"
                    onClick={() => go(stepIndex - 1)}
                    disabled={stepIndex === 0}
                    leadingIcon={
                        <ArrowLeft aria-hidden="true" className="size-5" />
                    }
                >
                    {t('common.back')}
                </Button>
                <div className="flex flex-wrap items-center justify-end gap-3">
                    <Button
                        type="submit"
                        variant="outline"
                        loading={form.processing}
                        leadingIcon={
                            <Save aria-hidden="true" className="size-5" />
                        }
                    >
                        {canSubmit || propertyId === null
                            ? t('properties.form.saveDraft')
                            : t('properties.form.saveChanges')}
                    </Button>
                    {stepIndex < STEP_IDS.length - 1 ? (
                        <Button
                            onClick={next}
                            trailingIcon={
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-5"
                                />
                            }
                        >
                            {t('common.next')}
                        </Button>
                    ) : canSubmit && propertyId !== null ? (
                        <Button
                            onClick={() => send(true)}
                            loading={form.processing}
                            leadingIcon={
                                <Send aria-hidden="true" className="size-5" />
                            }
                        >
                            {t('properties.form.submit')}
                        </Button>
                    ) : null}
                </div>
            </div>
        </form>
    );
}
