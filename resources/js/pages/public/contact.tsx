import { useForm, usePage } from '@inertiajs/react';
import { CircleCheck, LifeBuoy, Mail, ShieldCheck, Phone } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { Breadcrumbs } from '@/components/discovery/Breadcrumbs';
import { Seo } from '@/components/discovery/Seo';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import {
    ContactDetails,
    SocialLinks,
    useSiteContact,
} from '@/components/layout/SiteContact';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { FileField } from '@/components/support/FileField';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { useAuth } from '@/hooks/useAuth';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { localizeDigits } from '@/lib/format';
import { publicNav } from '@/lib/nav';
import { PublicLayout } from '@/layouts/PublicLayout';
import { store } from '@/routes/contact';
import { create as createTicket } from '@/routes/support';
import type { SeoData } from '@/types/discovery';
import type { PageProps } from '@/types/shared';

type Props = PageProps<{
    form_token: string;
    prefill: { name: string; email: string; phone: string | null } | null;
    limits: {
        message_max: number;
        subject_max: number;
        attachment_max_kb: number;
    };
    seo: SeoData;
}>;

const FIELD_IDS = {
    name: 'contact-name',
    email: 'contact-email',
    phone: 'contact-phone',
    subject: 'contact-subject',
    message: 'contact-message',
    attachment: 'contact-attachment',
} as const;

const linkClass =
    'inline-flex min-h-11 items-center text-base font-medium text-brand-700 underline-offset-4 hover:underline';

/** The honeypot sits off-screen (not display:none) and is hidden from assistive tech and the tab order. */
const honeypotClass = 'absolute -left-[9999px] h-px w-px overflow-hidden';

export default function Contact() {
    const t = useT();
    const { locale } = useLocale();
    const localize = useLocalizedUrl();
    const { isGuest } = useAuth();
    const { email, phone, whatsapp, socials } = useSiteContact();
    const hasDirectContact =
        Boolean(email || phone || whatsapp) || socials.length > 0;
    const {
        form_token: freshToken,
        prefill,
        limits,
        seo,
    } = usePage<Props>().props;
    const [token, setToken] = useState(freshToken);
    const [sent, setSent] = useState(false);

    const form = useForm<{
        name: string;
        email: string;
        phone: string;
        subject: string;
        message: string;
        website: string;
        attachment: File | null;
    }>({
        name: prefill?.name ?? '',
        email: prefill?.email ?? '',
        phone: prefill?.phone ?? '',
        subject: '',
        message: '',
        website: '',
        attachment: null,
    });

    const errors = form.errors as Record<string, string>;
    const remaining = limits.message_max - form.data.message.length;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            attachment: data.attachment ?? undefined,
            form_token: token,
        }));
        form.post(localize(store.url()), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setSent(true);
            },
            onError: (problems) => {
                // An expired or invalid form token is replaced by the fresh one the server rendered.
                if (problems.form_token) {
                    setToken(freshToken);
                }
            },
        });
    };

    let body: ReactNode;

    if (sent) {
        body = (
            <Card>
                <CardBody className="space-y-4 py-8 text-center">
                    <span
                        aria-hidden="true"
                        className="mx-auto flex size-14 items-center justify-center rounded-full bg-success-bg text-success-fg"
                    >
                        <CircleCheck className="size-8" />
                    </span>
                    <div role="status">
                        <h2 className="text-2xl font-semibold text-ink">
                            {t('support.contact.sent.title')}
                        </h2>
                        <p className="mt-2 text-base text-ink-muted">
                            {t('support.contact.sent.body')}
                        </p>
                    </div>
                    <Button
                        variant="outline"
                        onClick={() => {
                            setSent(false);
                            setToken(freshToken);
                        }}
                    >
                        {t('support.contact.sent.again')}
                    </Button>
                </CardBody>
            </Card>
        );
    } else {
        body = (
            <Card>
                <CardBody>
                    <form
                        onSubmit={submit}
                        noValidate
                        className="space-y-5"
                        aria-busy={form.processing}
                    >
                        <ErrorSummary
                            errors={errors}
                            fields={{
                                name: {
                                    id: FIELD_IDS.name,
                                    label: t('support.contact.name'),
                                },
                                email: {
                                    id: FIELD_IDS.email,
                                    label: t('support.contact.email'),
                                },
                                phone: {
                                    id: FIELD_IDS.phone,
                                    label: t('support.contact.phone'),
                                },
                                subject: {
                                    id: FIELD_IDS.subject,
                                    label: t('support.contact.subject'),
                                },
                                message: {
                                    id: FIELD_IDS.message,
                                    label: t('support.contact.message'),
                                },
                                attachment: {
                                    id: FIELD_IDS.attachment,
                                    label: t('support.contact.attachment'),
                                },
                            }}
                        />

                        <div className="grid gap-5 sm:grid-cols-2">
                            <FormField
                                id={FIELD_IDS.name}
                                label={t('support.contact.name')}
                                required
                                error={errors.name}
                            >
                                <Input
                                    name="name"
                                    autoComplete="name"
                                    maxLength={100}
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                id={FIELD_IDS.email}
                                label={t('support.contact.email')}
                                required
                                error={errors.email}
                            >
                                <Input
                                    name="email"
                                    type="email"
                                    autoComplete="email"
                                    inputMode="email"
                                    maxLength={255}
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </div>

                        <FormField
                            id={FIELD_IDS.phone}
                            label={t('support.contact.phone')}
                            optional
                            helper={t('support.contact.phoneHelper')}
                            error={errors.phone}
                        >
                            <Input
                                name="phone"
                                type="tel"
                                autoComplete="tel"
                                inputMode="tel"
                                maxLength={20}
                                value={form.data.phone}
                                onChange={(event) =>
                                    form.setData('phone', event.target.value)
                                }
                            />
                        </FormField>

                        <FormField
                            id={FIELD_IDS.subject}
                            label={t('support.contact.subject')}
                            required
                            error={errors.subject}
                        >
                            <Input
                                name="subject"
                                maxLength={limits.subject_max}
                                value={form.data.subject}
                                onChange={(event) =>
                                    form.setData('subject', event.target.value)
                                }
                            />
                        </FormField>

                        <FormField
                            id={FIELD_IDS.message}
                            label={t('support.contact.message')}
                            required
                            helper={t('support.contact.remaining', {
                                count: Math.max(0, remaining),
                            })}
                            error={errors.message}
                        >
                            <Textarea
                                name="message"
                                rows={6}
                                maxLength={limits.message_max}
                                value={form.data.message}
                                onChange={(event) =>
                                    form.setData('message', event.target.value)
                                }
                            />
                        </FormField>

                        <FileField
                            id={FIELD_IDS.attachment}
                            label={t('support.contact.attachment')}
                            helper={t('support.files.helper', {
                                max: 1,
                                size: localizeDigits(
                                    Math.round(limits.attachment_max_kb / 1024),
                                    locale,
                                ),
                            })}
                            error={errors.attachment}
                            files={
                                form.data.attachment
                                    ? [form.data.attachment]
                                    : []
                            }
                            onChange={(files) =>
                                form.setData('attachment', files[0] ?? null)
                            }
                            maxCount={1}
                            maxKb={limits.attachment_max_kb}
                        />

                        <div aria-hidden="true" className={honeypotClass}>
                            <label htmlFor="contact-website">
                                {t('support.contact.honeypot')}
                            </label>
                            <input
                                id="contact-website"
                                name="website"
                                type="text"
                                tabIndex={-1}
                                autoComplete="off"
                                value={form.data.website}
                                onChange={(event) =>
                                    form.setData('website', event.target.value)
                                }
                            />
                        </div>

                        <Button
                            type="submit"
                            size="lg"
                            fullWidth
                            loading={form.processing}
                            className="sm:w-auto"
                        >
                            {form.processing
                                ? t('support.contact.sending')
                                : t('support.contact.send')}
                        </Button>
                    </form>
                </CardBody>
            </Card>
        );
    }

    return (
        <>
            <Seo seo={seo} />
            <div className="mx-auto max-w-page px-4 py-6 sm:px-6 lg:px-8">
                <Breadcrumbs
                    items={[
                        { label: t('nav.home'), href: publicNav.home },
                        { label: t('nav.contact') },
                    ]}
                />
                <div className="mt-4 grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
                    <div className="max-w-narrow min-w-0">
                        <h1 className="text-3xl leading-snug font-bold text-ink md:text-4xl">
                            {t('support.contact.heading')}
                        </h1>
                        <p className="mt-3 mb-6 text-lg leading-8 text-ink-muted">
                            {t('support.contact.lead')}
                        </p>
                        {body}
                    </div>

                    <aside className="space-y-4">
                        {hasDirectContact ? (
                            <Card as="section">
                                <CardBody className="space-y-2">
                                    <h2 className="flex items-center gap-2 text-lg font-semibold text-ink">
                                        <Phone
                                            aria-hidden="true"
                                            className="size-5 text-brand-600"
                                        />
                                        {t('settings.public.contactTitle')}
                                    </h2>
                                    <ContactDetails />
                                    <SocialLinks />
                                </CardBody>
                            </Card>
                        ) : null}
                        <Card as="section">
                            <CardBody className="space-y-3">
                                <h2 className="flex items-center gap-2 text-lg font-semibold text-ink">
                                    <LifeBuoy
                                        aria-hidden="true"
                                        className="size-5 text-brand-600"
                                    />
                                    {t('support.contact.aside.ticketTitle')}
                                </h2>
                                <p className="text-base text-ink-muted">
                                    {t('support.contact.aside.ticketBody')}
                                </p>
                                {isGuest ? (
                                    <AppLink
                                        href="/login"
                                        className={linkClass}
                                    >
                                        {t('support.contact.aside.login')}
                                    </AppLink>
                                ) : (
                                    <AppLink
                                        href={createTicket.url()}
                                        className={linkClass}
                                    >
                                        {t('support.contact.aside.openTicket')}
                                    </AppLink>
                                )}
                            </CardBody>
                        </Card>
                        <Card as="section">
                            <CardBody className="space-y-3">
                                <h2 className="flex items-center gap-2 text-lg font-semibold text-ink">
                                    <ShieldCheck
                                        aria-hidden="true"
                                        className="size-5 text-brand-600"
                                    />
                                    {t('support.contact.aside.safeTitle')}
                                </h2>
                                <p className="text-base text-ink-muted">
                                    {t('support.contact.aside.safeBody')}
                                </p>
                                <div className="flex flex-wrap gap-x-4">
                                    <AppLink
                                        href={publicNav.help}
                                        className={linkClass}
                                    >
                                        {t('nav.help')}
                                    </AppLink>
                                    <AppLink
                                        href={publicNav.faq}
                                        className={linkClass}
                                    >
                                        {t('nav.faq')}
                                    </AppLink>
                                    <AppLink
                                        href={publicNav.safety}
                                        className={linkClass}
                                    >
                                        {t('nav.safety')}
                                    </AppLink>
                                </div>
                            </CardBody>
                        </Card>
                        <p className="flex items-start gap-2 text-sm text-ink-muted">
                            <Mail
                                aria-hidden="true"
                                className="mt-0.5 size-4 shrink-0"
                            />
                            {t('support.contact.aside.reply')}
                        </p>
                    </aside>
                </div>
            </div>
        </>
    );
}

Contact.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
