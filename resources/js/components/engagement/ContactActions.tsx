import { useHttp, usePage } from '@inertiajs/react';
import { Check, Copy, MessageCircle, Phone, Send } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { ButtonLink } from '@/components/ui/ButtonLink';
import { Dialog } from '@/components/ui/Dialog';
import { FormField } from '@/components/ui/FormField';
import { Textarea } from '@/components/ui/Textarea';
import { useAuth } from '@/hooks/useAuth';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { focusFirstInvalidSoon } from '@/lib/a11y';
import { localizeDigits } from '@/lib/format';
import { authNav, dashboardNav } from '@/lib/nav';
import { store } from '@/routes/inquiries';
import type {
    ContactRevealResponse,
    InquiryContactType,
} from '@/types/engagement';
import { readProblem, retryMinutes } from './httpFeedback';
import { useLocalizedUrl } from './useLocalizedUrl';

const MESSAGE_MIN = 10;
const MESSAGE_MAX = 1000;

export type ContactActionsProps = {
    propertyId: number;
    /** Hide the actions on the viewer's own listing. */
    isOwner?: boolean;
    /** Alternative to `isOwner`: the listing owner's user id. */
    ownerId?: number;
    /**
     * Contact methods the owner offers (the server decides; see
     * `ContactReveal::availableTypes`). Defaults to all three.
     */
    contactTypes?: InquiryContactType[];
    /** Called after a successful reveal or message. */
    onContacted?: (type: InquiryContactType) => void;
    className?: string;
};

type Revealed = { number: string; whatsappUrl: string | null };

type Feedback =
    | { kind: 'none' }
    | { kind: 'rateLimited'; message: string | null; minutes: number }
    | { kind: 'error'; message: string };

/**
 * Contact buttons for the property details page.
 *
 * - Guest: a "Log in to contact" link that returns to this page. No number is
 *   in the page; the server only returns it to a signed-in, approved user.
 * - Idle: Call / WhatsApp / Send message (only the types in `contactTypes`).
 * - Loading: the pressed button shows a spinner and the rest are disabled.
 * - Revealed: the number as a `tel:` / `wa.me` link plus a copy button.
 * - Message: a dialog with a validated form and a sent confirmation.
 * - Rate limited / error: an inline alert (never a silent failure).
 * Whether a viewer may contact at all is enforced by the backend.
 */
export function ContactActions({
    propertyId,
    isOwner = false,
    ownerId,
    contactTypes = ['call', 'whatsapp', 'form'],
    onContacted,
    className,
}: ContactActionsProps) {
    const t = useT();
    const { locale } = useLocale();
    const { user, isGuest } = useAuth();
    const { url } = usePage();
    const localize = useLocalizedUrl();

    const reveal = useHttp<
        { contact_type: InquiryContactType },
        ContactRevealResponse
    >({ contact_type: 'call' });
    const message = useHttp<
        { contact_type: InquiryContactType; message: string },
        ContactRevealResponse
    >({ contact_type: 'form', message: '' });

    const [pending, setPending] = useState<InquiryContactType | null>(null);
    const [revealed, setRevealed] = useState<
        Partial<Record<'call' | 'whatsapp', Revealed>>
    >({});
    const [feedback, setFeedback] = useState<Feedback>({ kind: 'none' });
    const [formOpen, setFormOpen] = useState(false);
    const [sent, setSent] = useState(false);
    const [copied, setCopied] = useState<string | null>(null);
    const messageHintId = useId();
    const sentCloseButton = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (sent) {
            sentCloseButton.current?.focus();
        }
    }, [sent]);

    const ownListing =
        isOwner || (ownerId !== undefined && user?.id === ownerId);

    if (ownListing) {
        return (
            <p className="text-base text-ink-muted">
                {t('engagement.contact.own')}
            </p>
        );
    }

    if (isGuest) {
        return (
            <div className={className}>
                <ButtonLink
                    href={`${authNav.login}?redirect=${encodeURIComponent(url)}`}
                    fullWidth
                    size="lg"
                >
                    {t('engagement.contact.loginPrompt')}
                </ButtonLink>
                <p className="mt-2 text-sm text-ink-muted">
                    {t('engagement.contact.loginHint')}
                </p>
            </div>
        );
    }

    const failure = (
        status: number,
        text: string | null,
        retryAfter: number | null,
    ): Feedback => {
        if (status === 429) {
            return {
                kind: 'rateLimited',
                message: text,
                minutes: retryMinutes(retryAfter),
            };
        }

        const known: Record<number, string> = {
            403: 'engagement.contact.forbidden',
            404: 'engagement.contact.notFound',
        };

        return {
            kind: 'error',
            message: t(known[status] ?? 'engagement.contact.error'),
        };
    };

    const revealNumber = (type: 'call' | 'whatsapp') => {
        setFeedback({ kind: 'none' });
        setPending(type);
        reveal.transform(() => ({ contact_type: type }));

        reveal
            .post(localize(store(propertyId).url), {
                onSuccess: (response) => {
                    setRevealed((current) => ({
                        ...current,
                        [type]: {
                            number: response.number ?? '',
                            whatsappUrl: response.whatsapp_url ?? null,
                        },
                    }));
                    onContacted?.(type);
                },
                onError: (errors) => {
                    setFeedback({
                        kind: 'error',
                        message: errors.contact_type
                            ? t('engagement.contact.unavailable')
                            : t('engagement.contact.error'),
                    });
                },
                onHttpException: (response) => {
                    const problem = readProblem(response);

                    setFeedback(
                        failure(
                            problem.status,
                            problem.message,
                            problem.retryAfter,
                        ),
                    );
                },
                onNetworkError: () =>
                    setFeedback({
                        kind: 'error',
                        message: t('engagement.contact.error'),
                    }),
            })
            .catch(() => undefined)
            .finally(() => setPending(null));
    };

    const sendMessage = () => {
        message
            .post(localize(store(propertyId).url), {
                onError: () => focusFirstInvalidSoon(),
                onSuccess: () => {
                    setSent(true);
                    message.reset('message');
                    onContacted?.('form');
                },
                onHttpException: (response) => {
                    const problem = readProblem(response);

                    setFormOpen(false);
                    setFeedback(
                        failure(
                            problem.status,
                            problem.message,
                            problem.retryAfter,
                        ),
                    );
                },
                onNetworkError: () => {
                    setFormOpen(false);
                    setFeedback({
                        kind: 'error',
                        message: t('engagement.contact.error'),
                    });
                },
            })
            .catch(() => undefined);
    };

    const copyNumber = async (number: string) => {
        try {
            await navigator.clipboard.writeText(number);
            setCopied(number);
            window.setTimeout(() => setCopied(null), 3000);
        } catch {
            setFeedback({
                kind: 'error',
                message: t('engagement.contact.copyFailed'),
            });
        }
    };

    const busy = pending !== null;
    const closeForm = () => {
        setFormOpen(false);
        setSent(false);
        message.clearErrors();
    };
    const messageLength = message.data.message.length;
    const messageTooShort = messageLength < MESSAGE_MIN;

    return (
        <section
            aria-label={t('engagement.contact.heading')}
            className={className}
        >
            <div className="flex flex-col gap-2">
                {contactTypes.includes('call') ? (
                    <Button
                        size="lg"
                        fullWidth
                        leadingIcon={
                            <Phone aria-hidden="true" className="size-5" />
                        }
                        loading={pending === 'call'}
                        disabled={busy}
                        onClick={() => revealNumber('call')}
                    >
                        {t('engagement.contact.call')}
                    </Button>
                ) : null}
                {contactTypes.includes('whatsapp') ? (
                    <Button
                        size="lg"
                        fullWidth
                        variant="secondary"
                        leadingIcon={
                            <MessageCircle
                                aria-hidden="true"
                                className="size-5"
                            />
                        }
                        loading={pending === 'whatsapp'}
                        disabled={busy}
                        onClick={() => revealNumber('whatsapp')}
                    >
                        {t('engagement.contact.whatsapp')}
                    </Button>
                ) : null}
                {contactTypes.includes('form') ? (
                    <Button
                        size="lg"
                        fullWidth
                        variant="outline"
                        leadingIcon={
                            <Send aria-hidden="true" className="size-5" />
                        }
                        disabled={busy}
                        onClick={() => setFormOpen(true)}
                    >
                        {t('engagement.contact.message')}
                    </Button>
                ) : null}
            </div>

            <div aria-live="polite" className="mt-3 space-y-3">
                {revealed.call ? (
                    <RevealedNumber
                        label={t('engagement.contact.numberLabel')}
                        number={revealed.call.number}
                        displayNumber={localizeDigits(
                            revealed.call.number,
                            locale,
                        )}
                        href={`tel:${revealed.call.number}`}
                        actionLabel={t('engagement.contact.openCall', {
                            number: localizeDigits(
                                revealed.call.number,
                                locale,
                            ),
                        })}
                        icon={<Phone aria-hidden="true" className="size-5" />}
                        copied={copied === revealed.call.number}
                        onCopy={() =>
                            void copyNumber(revealed.call?.number ?? '')
                        }
                    />
                ) : null}
                {revealed.whatsapp ? (
                    <RevealedNumber
                        label={t('engagement.contact.whatsappLabel')}
                        number={revealed.whatsapp.number}
                        displayNumber={localizeDigits(
                            revealed.whatsapp.number,
                            locale,
                        )}
                        href={revealed.whatsapp.whatsappUrl ?? undefined}
                        actionLabel={t('engagement.contact.openWhatsapp')}
                        icon={
                            <MessageCircle
                                aria-hidden="true"
                                className="size-5"
                            />
                        }
                        external
                        copied={copied === revealed.whatsapp.number}
                        onCopy={() =>
                            void copyNumber(revealed.whatsapp?.number ?? '')
                        }
                    />
                ) : null}
            </div>

            {feedback.kind === 'rateLimited' ? (
                <Alert
                    tone="warning"
                    className="mt-3"
                    title={t('engagement.contact.rateLimited')}
                    onDismiss={() => setFeedback({ kind: 'none' })}
                >
                    {feedback.message ? <p>{feedback.message}</p> : null}
                    <p>
                        {t('engagement.contact.retryIn', {
                            minutes: feedback.minutes,
                        })}
                    </p>
                </Alert>
            ) : null}
            {feedback.kind === 'error' ? (
                <Alert
                    tone="danger"
                    className="mt-3"
                    onDismiss={() => setFeedback({ kind: 'none' })}
                >
                    {feedback.message}
                </Alert>
            ) : null}

            <p className="mt-3 text-sm text-ink-muted">
                {t('engagement.contact.safetyNote')}
            </p>

            <Dialog
                open={formOpen}
                onClose={closeForm}
                title={
                    sent
                        ? t('engagement.contact.form.sentTitle')
                        : t('engagement.contact.form.title')
                }
                dismissible={!message.processing}
                footer={
                    sent ? (
                        <>
                            <Button
                                ref={sentCloseButton}
                                variant="outline"
                                onClick={closeForm}
                            >
                                {t('common.close')}
                            </Button>
                            <ButtonLink href={dashboardNav.inquiries}>
                                {t('engagement.contact.form.viewInquiries')}
                            </ButtonLink>
                        </>
                    ) : (
                        <>
                            {messageTooShort ? (
                                <p
                                    id={messageHintId}
                                    className="basis-full text-end text-sm text-ink-muted"
                                >
                                    {t('engagement.contact.form.sendHint', {
                                        min: MESSAGE_MIN,
                                    })}
                                </p>
                            ) : null}
                            <Button
                                variant="outline"
                                onClick={closeForm}
                                aria-disabled={message.processing || undefined}
                            >
                                {t('common.cancel')}
                            </Button>
                            <Button
                                loading={message.processing}
                                aria-disabled={messageTooShort || undefined}
                                aria-describedby={
                                    messageTooShort ? messageHintId : undefined
                                }
                                onClick={sendMessage}
                            >
                                {t('engagement.contact.form.send')}
                            </Button>
                        </>
                    )
                }
            >
                {sent ? (
                    <Alert tone="success">
                        {t('engagement.contact.form.sentBody')}
                    </Alert>
                ) : (
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (messageLength >= MESSAGE_MIN) {
                                sendMessage();
                            }
                        }}
                        noValidate
                    >
                        <FormField
                            label={t('engagement.contact.form.label')}
                            helper={t('engagement.contact.form.helper')}
                            error={message.errors.message}
                            required
                        >
                            <Textarea
                                rows={5}
                                maxLength={MESSAGE_MAX}
                                value={message.data.message}
                                placeholder={t(
                                    'engagement.contact.form.placeholder',
                                )}
                                onChange={(event) =>
                                    message.setData(
                                        'message',
                                        event.target.value,
                                    )
                                }
                                data-autofocus
                            />
                        </FormField>
                        <p className="mt-1 text-right text-sm text-ink-subtle tabular-nums">
                            {t('engagement.contact.form.counter', {
                                count: messageLength,
                                max: MESSAGE_MAX,
                            })}
                        </p>
                    </form>
                )}
            </Dialog>
        </section>
    );
}

type RevealedNumberProps = {
    label: string;
    number: string;
    displayNumber: string;
    href?: string;
    actionLabel: string;
    icon: ReactNode;
    external?: boolean;
    copied: boolean;
    onCopy: () => void;
};

function RevealedNumber({
    label,
    displayNumber,
    href,
    actionLabel,
    icon,
    external = false,
    copied,
    onCopy,
}: RevealedNumberProps) {
    const t = useT();

    return (
        <div className="rounded-card border border-brand-200 bg-brand-50 p-4">
            <p className="text-sm font-medium text-ink-muted">{label}</p>
            <p
                dir="ltr"
                className="mt-1 text-2xl font-semibold text-ink tabular-nums"
            >
                {displayNumber}
            </p>
            <div className="mt-3 flex flex-wrap gap-2">
                {href ? (
                    <ButtonLink
                        href={href}
                        size="sm"
                        leadingIcon={icon}
                        target={external ? '_blank' : undefined}
                        rel={external ? 'noopener noreferrer' : undefined}
                    >
                        {actionLabel}
                    </ButtonLink>
                ) : null}
                <Button
                    size="sm"
                    variant="outline"
                    onClick={onCopy}
                    leadingIcon={
                        copied ? (
                            <Check aria-hidden="true" className="size-4" />
                        ) : (
                            <Copy aria-hidden="true" className="size-4" />
                        )
                    }
                >
                    {copied
                        ? t('engagement.contact.copied')
                        : t('engagement.contact.copy')}
                </Button>
            </div>
        </div>
    );
}
