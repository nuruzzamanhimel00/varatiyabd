import { usePage } from '@inertiajs/react';
import { Mail, MessageCircle, Phone } from 'lucide-react';
import type { ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { cn } from '@/lib/utils';
import type { Locale, PublicSettings } from '@/types/shared';

const NETWORKS = [
    ['facebook', 'facebook_url'],
    ['youtube', 'youtube_url'],
    ['instagram', 'instagram_url'],
    ['x', 'x_url'],
    ['linkedin', 'linkedin_url'],
] as const;

export type SiteContact = {
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    socials: { network: string; url: string }[];
    tagline: string | null;
};

function filled(value: string | null | undefined): string | null {
    return value && value.trim() !== '' ? value.trim() : null;
}

/** `https://wa.me/<digits>`; a Bangladeshi local number (01XXXXXXXXX) gets the 880 country code. */
export function whatsappUrl(number: string): string {
    const digits = number.replace(/\D/g, '');
    const international =
        digits.startsWith('0') && !number.trim().startsWith('+')
            ? `880${digits.slice(1)}`
            : digits;

    return `https://wa.me/${international}`;
}

/** Keep only what a `tel:` link accepts. */
export function telUrl(number: string): string {
    return `tel:${number.replace(/[^\d+]/g, '')}`;
}

/** Public contact details and social links from the admin settings; only filled-in values are returned. */
export function useSiteContact(): SiteContact {
    const { settings } = usePage().props as { settings?: PublicSettings };
    const { locale } = useLocale();
    const general = settings?.general;
    const social = settings?.social;
    const taglineKey = `tagline_${locale}` as `tagline_${Locale}`;

    return {
        email: filled(general?.contact_email),
        phone: filled(general?.phone_number),
        whatsapp: filled(general?.whatsapp),
        socials: NETWORKS.flatMap(([network, key]) => {
            const url = filled(social?.[key]);

            return url ? [{ network, url }] : [];
        }),
        tagline: filled(general?.[taglineKey]),
    };
}

type Tone = 'dark' | 'light';

const linkTone: Record<Tone, string> = {
    dark: 'text-slate-300 underline-offset-4 hover:text-white hover:underline focus-visible:outline-white',
    light: 'text-brand-700 underline-offset-4 hover:underline',
};

const linkBase =
    'inline-flex min-h-11 items-center gap-2 text-base font-medium';

/** Email, phone and WhatsApp links; renders nothing when none is set. */
export function ContactDetails({
    tone = 'light',
    className,
}: {
    tone?: Tone;
    className?: string;
}) {
    const t = useT();
    const { email, phone, whatsapp } = useSiteContact();
    const items: {
        key: string;
        href: string;
        label: ReactNode;
        icon: ReactNode;
    }[] = [];

    if (email) {
        items.push({
            key: 'email',
            href: `mailto:${email}`,
            label: email,
            icon: <Mail aria-hidden="true" className="size-4 shrink-0" />,
        });
    }

    if (phone) {
        items.push({
            key: 'phone',
            href: telUrl(phone),
            label: <span dir="ltr">{phone}</span>,
            icon: <Phone aria-hidden="true" className="size-4 shrink-0" />,
        });
    }

    if (whatsapp) {
        items.push({
            key: 'whatsapp',
            href: whatsappUrl(whatsapp),
            label: (
                <>
                    {t('settings.public.whatsapp')}{' '}
                    <span dir="ltr">{whatsapp}</span>
                </>
            ),
            icon: (
                <MessageCircle aria-hidden="true" className="size-4 shrink-0" />
            ),
        });
    }

    if (items.length === 0) {
        return null;
    }

    return (
        <ul
            aria-label={t('settings.public.contactTitle')}
            className={cn('break-all', className)}
        >
            {items.map((item) => (
                <li key={item.key}>
                    <AppLink
                        href={item.href}
                        target={item.key === 'whatsapp' ? '_blank' : undefined}
                        className={cn(linkBase, linkTone[tone])}
                    >
                        {item.icon}
                        {item.label}
                    </AppLink>
                </li>
            ))}
        </ul>
    );
}

/** Text links to the official social profiles (opens in a new tab); renders nothing when none is set. */
export function SocialLinks({
    tone = 'light',
    className,
}: {
    tone?: Tone;
    className?: string;
}) {
    const t = useT();
    const { socials } = useSiteContact();

    if (socials.length === 0) {
        return null;
    }

    return (
        <ul
            aria-label={t('settings.public.socialTitle')}
            className={cn('flex flex-wrap gap-x-4', className)}
        >
            {socials.map(({ network, url }) => (
                <li key={network}>
                    <AppLink
                        href={url}
                        target="_blank"
                        className={cn(linkBase, linkTone[tone])}
                    >
                        {t(`settings.public.${network}`)}
                        <span className="sr-only">
                            {' '}
                            ({t('settings.public.newTab')})
                        </span>
                    </AppLink>
                </li>
            ))}
        </ul>
    );
}
