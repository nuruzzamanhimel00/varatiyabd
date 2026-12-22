import {
    Building2,
    Heart,
    Home,
    Plus,
    Search,
    SearchX,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import { LanguageSwitcher } from '@/components/layout/LanguageSwitcher';
import { Logo } from '@/components/layout/Logo';
import { NotificationBell } from '@/components/layout/NotificationBell';
import { SidebarLink } from '@/components/layout/SidebarLink';
import { UserMenu } from '@/components/layout/UserMenu';
import { FavouriteButton } from '@/components/property/FavouriteButton';
import { PropertyCard } from '@/components/property/PropertyCard';
import { PropertyCardSkeleton } from '@/components/property/PropertyCardSkeleton';
import {
    Alert,
    Avatar,
    Badge,
    Button,
    ButtonLink,
    Card,
    CardBody,
    CardFooter,
    CardHeader,
    CardTitle,
    Checkbox,
    ConfirmDialog,
    Dialog,
    EmptyState,
    FieldGroup,
    FormField,
    Input,
    Pagination,
    Radio,
    Select,
    Skeleton,
    SkeletonText,
    Spinner,
    StatusBadge,
    Textarea,
    Toast,
} from '@/components/ui';
import { PublicLayout } from '@/layouts/PublicLayout';
import {
    formatDate,
    formatDistance,
    formatNumber,
    formatRelativeTime,
    formatTaka,
} from '@/lib/format';
import type { SharedUser } from '@/types/auth';
import type { PaginatorLink } from '@/types/pagination';
import type { PropertyCardData } from '@/types/property';

/** Inline SVG so the demo needs no image asset or network. */
const demoCover =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480"><rect width="640" height="480" fill="#dcfce7"/><rect y="330" width="640" height="150" fill="#bbf7d0"/><rect x="190" y="150" width="260" height="190" fill="#ffffff"/><rect x="215" y="180" width="50" height="50" fill="#86efac"/><rect x="295" y="180" width="50" height="50" fill="#86efac"/><rect x="375" y="180" width="50" height="50" fill="#86efac"/><rect x="295" y="260" width="50" height="80" fill="#15803d"/><path d="M170 160 320 70 470 160Z" fill="#166534"/></svg>',
    );

const baseProperty: PropertyCardData = {
    id: 1,
    slug: 'uttara-sector-4-2-bed-flat',
    title: 'উত্তরা সেক্টর ৪-এ আলো-বাতাসপূর্ণ ২ বেডরুমের ফ্যামিলি ফ্ল্যাট',
    cover_url: demoCover,
    monthly_rent: 28000,
    category_name: 'বাসা / ফ্ল্যাট',
    location_label: 'সেক্টর ৪, উত্তরা, ঢাকা',
    bedrooms: 2,
    bathrooms: 2,
    size_sqft: 1200,
    is_verified_owner: true,
};

const demoUser: SharedUser = {
    id: 1,
    name: 'রাশেদ ইসলাম',
    email: 'rashed@example.com',
    roles: ['seller', 'admin'],
    status: 'approved',
    avatar_url: null,
};

const paginationLinks: PaginatorLink[] = [
    { url: '/properties?page=1', label: '&laquo; Previous', active: false },
    { url: '/properties?page=1', label: '1', active: false },
    { url: null, label: '2', active: true },
    { url: '/properties?page=3', label: '3', active: false },
    { url: null, label: '...', active: false },
    { url: '/properties?page=12', label: '12', active: false },
    { url: '/properties?page=3', label: 'Next &raquo;', active: false },
];

const statuses = [
    'approved',
    'pending',
    'rejected',
    'suspended',
    'blocked',
    'draft',
    'rented',
    'unavailable',
    'expired',
    'archived',
];

const colourGroups: { name: string; swatches: [string, string][] }[] = [
    {
        name: 'Brand green (600 = buttons, links, focus; 500 = icons and markers only)',
        swatches: [
            ['brand-50', 'bg-brand-50 border border-line'],
            ['brand-100', 'bg-brand-100'],
            ['brand-200', 'bg-brand-200'],
            ['brand-400', 'bg-brand-400'],
            ['brand-500', 'bg-brand-500'],
            ['brand-600', 'bg-brand-600'],
            ['brand-700', 'bg-brand-700'],
            ['brand-800', 'bg-brand-800'],
        ],
    },
    {
        name: 'Navy and accent',
        swatches: [
            ['navy-900', 'bg-navy-900'],
            ['navy-800', 'bg-navy-800'],
            ['navy-700', 'bg-navy-700'],
            ['accent-100', 'bg-accent-100 border border-line'],
            ['accent-500', 'bg-accent-500'],
        ],
    },
    {
        name: 'Neutrals (slate)',
        swatches: [
            ['surface', 'bg-surface border border-line'],
            ['surface-muted', 'bg-surface-muted border border-line'],
            ['surface-sunken', 'bg-surface-sunken'],
            ['line', 'bg-line'],
            ['line-strong', 'bg-line-strong'],
            ['ink-subtle', 'bg-ink-subtle'],
            ['ink-muted', 'bg-ink-muted'],
            ['ink', 'bg-ink'],
        ],
    },
    {
        name: 'Semantic',
        swatches: [
            ['success-bg', 'bg-success-bg border border-line'],
            ['success-fg', 'bg-success-fg'],
            ['warning-bg', 'bg-warning-bg border border-line'],
            ['warning-fg', 'bg-warning-fg'],
            ['danger-bg', 'bg-danger-bg border border-line'],
            ['danger-solid', 'bg-danger-solid'],
            ['info-bg', 'bg-info-bg border border-line'],
            ['info-fg', 'bg-info-fg'],
        ],
    },
];

function Section({
    id,
    title,
    children,
}: {
    id: string;
    title: string;
    children: ReactNode;
}) {
    return (
        <section aria-labelledby={id} className="space-y-5">
            <h2
                id={id}
                className="border-b border-line pb-2 text-2xl font-semibold"
            >
                {title}
            </h2>
            {children}
        </section>
    );
}

function Specimen({
    label,
    children,
    className,
}: {
    label: string;
    children: ReactNode;
    className?: string;
}) {
    return (
        <div className="space-y-2">
            <p className="text-sm font-medium text-ink-muted">{label}</p>
            <div className={className ?? 'flex flex-wrap items-center gap-3'}>
                {children}
            </div>
        </div>
    );
}

export default function DesignSystem() {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [sheetOpen, setSheetOpen] = useState(false);
    const [favourite, setFavourite] = useState(false);
    const [selectedId, setSelectedId] = useState<number | null>(2);
    const [showToasts, setShowToasts] = useState(true);

    return (
        <>
            <PageTitle
                title="Design system"
                description="VaratiyaBD design tokens, components and layouts (internal QA page)."
            />
            <div className="mx-auto max-w-page space-y-section px-4 py-section sm:px-6 lg:px-8">
                <header className="space-y-2">
                    <p className="text-sm font-semibold text-brand-700">
                        Internal / visual QA
                    </p>
                    <h1 className="text-3xl font-bold md:text-4xl">
                        VaratiyaBD design system
                    </h1>
                    <p className="max-w-narrow text-lg text-ink-muted">
                        ভাড়াটিয়া ও বাড়িওয়ালার মধ্যে বিশ্বাস গড়ে তোলাই আমাদের ডিজাইনের মূল
                        লক্ষ্য। Bangla first, English second. Check this page at
                        375, 768 and 1280 px, in Bangla and English.
                    </p>
                </header>

                <Section id="tokens" title="Tokens">
                    <div className="space-y-6">
                        {colourGroups.map((group) => (
                            <div key={group.name} className="space-y-2">
                                <h3 className="text-base font-semibold">
                                    {group.name}
                                </h3>
                                <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                                    {group.swatches.map(([name, swatch]) => (
                                        <li key={name} className="space-y-1">
                                            <div
                                                className={`h-14 rounded-control ${swatch}`}
                                            />
                                            <p className="text-sm text-ink-muted">
                                                {name}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </div>

                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardBody className="space-y-3">
                                <h3 className="text-base font-semibold">
                                    Type scale (Hind Siliguri, Bangla leading
                                    1.3 to 1.75)
                                </h3>
                                <p className="text-5xl font-bold">
                                    বাসা খুঁজুন সহজেই
                                </p>
                                <p className="text-4xl font-bold">ঢাকায় ভাড়ার বাসা</p>
                                <p className="text-3xl font-semibold">
                                    সাম্প্রতিক যোগ করা সম্পত্তি
                                </p>
                                <p className="text-2xl font-semibold">
                                    ধানমন্ডি, গুলশান, মিরপুর
                                </p>
                                <p className="text-xl font-semibold">
                                    ২ বেডরুম ফ্যামিলি ফ্ল্যাট
                                </p>
                                <p className="text-lg">
                                    যুক্তাক্ষর: ক্ষ, জ্ঞ, শ্রী, দ্ধ, ন্ত্র, র‍্যাম্প।
                                </p>
                                <p className="text-base">
                                    Body 16px / 1.75. উত্তরা শহরের শান্ত পরিবেশে
                                    অবস্থিত এই ফ্ল্যাটে আছে পর্যাপ্ত আলো-বাতাস ও নিরাপদ
                                    পার্কিং।
                                </p>
                                <p className="text-sm text-ink-muted">
                                    Small 14px / 1.65. The minimum for readable
                                    text.
                                </p>
                            </CardBody>
                        </Card>
                        <Card>
                            <CardBody className="space-y-4">
                                <h3 className="text-base font-semibold">
                                    Radii, shadows, formatting
                                </h3>
                                <div className="flex flex-wrap gap-4">
                                    <div className="grid size-20 place-items-center rounded-control border border-line bg-surface text-sm">
                                        control
                                    </div>
                                    <div className="grid size-20 place-items-center rounded-card border border-line bg-surface text-sm shadow-card">
                                        card
                                    </div>
                                    <div className="grid size-20 place-items-center rounded-sheet border border-line bg-surface text-sm shadow-raised">
                                        sheet
                                    </div>
                                    <div className="grid h-20 w-24 place-items-center rounded-pill bg-brand-600 text-sm text-white">
                                        pill
                                    </div>
                                </div>
                                <ul className="space-y-1 text-base tabular-nums">
                                    <li>
                                        bn: {formatTaka(28000)} /{' '}
                                        {formatTaka(2800000)}
                                    </li>
                                    <li>
                                        en: {formatTaka(28000, 'en')} /{' '}
                                        {formatTaka(2800000, 'en')}
                                    </li>
                                    <li>
                                        {formatNumber(1200)} ·{' '}
                                        {formatDistance(1.2)} ·{' '}
                                        {formatDistance(1.2, 'en')}
                                    </li>
                                    <li>
                                        {formatDate('2026-01-30T10:00:00Z')} ·{' '}
                                        {formatRelativeTime(
                                            new Date(
                                                Date.now() - 2 * 3600 * 1000,
                                            ).toISOString(),
                                        )}
                                    </li>
                                </ul>
                            </CardBody>
                        </Card>
                    </div>
                </Section>

                <Section id="buttons" title="Buttons">
                    <Specimen label="Variants (default)">
                        <Button>Primary · খুঁজুন</Button>
                        <Button variant="secondary">Secondary</Button>
                        <Button variant="outline">Outline</Button>
                        <Button variant="ghost">Ghost</Button>
                        <Button variant="danger">Danger</Button>
                    </Specimen>
                    <Specimen label="Disabled">
                        <Button disabled>Primary</Button>
                        <Button variant="secondary" disabled>
                            Secondary
                        </Button>
                        <Button variant="outline" disabled>
                            Outline
                        </Button>
                        <Button variant="ghost" disabled>
                            Ghost
                        </Button>
                        <Button variant="danger" disabled>
                            Danger
                        </Button>
                    </Specimen>
                    <Specimen label="Loading (same width, aria-busy)">
                        <Button loading>সংরক্ষণ করুন</Button>
                        <Button variant="outline" loading>
                            Outline
                        </Button>
                        <Button variant="danger" loading>
                            Danger
                        </Button>
                    </Specimen>
                    <Specimen label="Sizes, icons, icon-only">
                        <Button size="sm">Small</Button>
                        <Button>Medium</Button>
                        <Button size="lg">Large · বড় বোতাম</Button>
                        <Button
                            leadingIcon={
                                <Search aria-hidden="true" className="size-5" />
                            }
                        >
                            খুঁজুন
                        </Button>
                        <Button size="icon" variant="outline" aria-label="Add">
                            <Plus aria-hidden="true" className="size-5" />
                        </Button>
                    </Specimen>
                    <Specimen label="ButtonLink (Inertia link; plain anchor when external)">
                        <ButtonLink href="/properties">
                            Internal link
                        </ButtonLink>
                        <ButtonLink
                            href="https://www.openstreetmap.org"
                            target="_blank"
                            variant="outline"
                        >
                            External link
                        </ButtonLink>
                    </Specimen>
                    <div className="max-w-sm">
                        <Button fullWidth>Full width · বিজ্ঞাপন দিন</Button>
                    </div>
                </Section>

                <Section id="forms" title="Form controls">
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardBody className="space-y-4">
                                <FormField
                                    label="পূর্ণ নাম"
                                    helper="যেভাবে আপনার পরিচয়পত্রে আছে।"
                                    required
                                >
                                    <Input
                                        name="name"
                                        autoComplete="name"
                                        placeholder="যেমন: রাশেদ ইসলাম…"
                                    />
                                </FormField>
                                <FormField
                                    label="মোবাইল নম্বর (error)"
                                    error="সঠিক মোবাইল নম্বর দিন, যেমন 01712345678।"
                                    required
                                >
                                    <Input
                                        name="phone"
                                        type="tel"
                                        inputMode="tel"
                                        autoComplete="tel"
                                        defaultValue="0171"
                                    />
                                </FormField>
                                <FormField label="ইমেইল (disabled)" optional>
                                    <Input
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                        spellCheck={false}
                                        disabled
                                        defaultValue="disabled@example.com"
                                    />
                                </FormField>
                                <FormField label="Search with icon">
                                    <Input
                                        name="q"
                                        type="search"
                                        leadingIcon={<Search />}
                                        placeholder="এলাকা বা নাম লিখুন…"
                                        autoComplete="off"
                                    />
                                </FormField>
                                <FormField
                                    label="বিবরণ"
                                    helper="সর্বোচ্চ ৫০০ অক্ষর।"
                                >
                                    <Textarea
                                        name="description"
                                        placeholder="সম্পত্তির বিবরণ লিখুন…"
                                    />
                                </FormField>
                                <FormField label="বিভাগ">
                                    <Select
                                        name="division"
                                        defaultValue="dhaka"
                                    >
                                        <option value="dhaka">ঢাকা</option>
                                        <option value="chattogram">
                                            চট্টগ্রাম
                                        </option>
                                        <option value="khulna">খুলনা</option>
                                    </Select>
                                </FormField>
                                <FormField
                                    label="Select (error)"
                                    error="একটি বিকল্প বেছে নিন।"
                                >
                                    <Select name="category" defaultValue="">
                                        <option value="" disabled>
                                            নির্বাচন করুন
                                        </option>
                                        <option value="flat">বাসা / ফ্ল্যাট</option>
                                    </Select>
                                </FormField>
                            </CardBody>
                        </Card>
                        <Card>
                            <CardBody className="space-y-5">
                                <FieldGroup
                                    legend="সম্পত্তির ধরন"
                                    helper="একাধিক বেছে নিতে পারবেন।"
                                >
                                    <Checkbox
                                        name="type"
                                        value="flat"
                                        label="বাসা / ফ্ল্যাট"
                                        description="১,৮৪২ টি"
                                        defaultChecked
                                    />
                                    <Checkbox
                                        name="type"
                                        value="shop"
                                        label="দোকান"
                                        description="৩২০ টি"
                                    />
                                    <Checkbox
                                        name="type"
                                        value="office"
                                        label="অফিস (disabled)"
                                        disabled
                                    />
                                </FieldGroup>
                                <FieldGroup
                                    legend="আপনি কে? (error)"
                                    error="একটি বিকল্প বেছে নিন।"
                                >
                                    <Radio
                                        name="role"
                                        value="buyer"
                                        label="ভাড়াটিয়া"
                                        description="বাসা খুঁজছি"
                                        invalid
                                    />
                                    <Radio
                                        name="role"
                                        value="seller"
                                        label="বাড়িওয়ালা"
                                        description="বাসা ভাড়া দিতে চাই"
                                        invalid
                                    />
                                </FieldGroup>
                                <FieldGroup legend="Radio (selected)">
                                    <Radio
                                        name="beds"
                                        value="2"
                                        label="২ বেডরুম"
                                        defaultChecked
                                    />
                                    <Radio
                                        name="beds"
                                        value="3"
                                        label="৩+ বেডরুম"
                                    />
                                </FieldGroup>
                            </CardBody>
                        </Card>
                    </div>
                </Section>

                <Section id="feedback" title="Feedback and status">
                    <div className="grid gap-4 lg:grid-cols-2">
                        <Alert tone="info" title="তথ্য">
                            আপনার সম্পত্তিটি যাচাইয়ের অপেক্ষায় আছে।
                        </Alert>
                        <Alert tone="success" title="সফল">
                            সম্পত্তিটি সংরক্ষণ করা হয়েছে।
                        </Alert>
                        <Alert tone="warning" title="সতর্কতা">
                            বিজ্ঞাপনের মেয়াদ ৩ দিনের মধ্যে শেষ হবে।
                        </Alert>
                        <Alert
                            tone="danger"
                            title="ত্রুটি"
                            onDismiss={() => undefined}
                        >
                            ছবি আপলোড করা যায়নি। ফাইলের আকার ৫ এমবির কম রাখুন।
                        </Alert>
                    </div>
                    <Specimen label="Badges">
                        <Badge>Neutral</Badge>
                        <Badge tone="brand">Brand</Badge>
                        <Badge tone="success">Success</Badge>
                        <Badge tone="warning">Warning</Badge>
                        <Badge tone="danger">Danger</Badge>
                        <Badge tone="info">Info</Badge>
                        <Badge tone="accent">নতুন</Badge>
                    </Specimen>
                    <Specimen label="StatusBadge (colour + icon + label)">
                        {statuses.map((status) => (
                            <StatusBadge key={status} status={status} />
                        ))}
                    </Specimen>
                    <Specimen
                        label="Toast (static here; the real ones come from Inertia flash data)"
                        className="grid max-w-md gap-3"
                    >
                        {showToasts ? (
                            <>
                                <Toast
                                    tone="success"
                                    duration={0}
                                    onDismiss={() => setShowToasts(false)}
                                >
                                    সম্পত্তি সংরক্ষণ করা হয়েছে।
                                </Toast>
                                <Toast
                                    tone="error"
                                    duration={0}
                                    onDismiss={() => setShowToasts(false)}
                                >
                                    কিছু ভুল হয়েছে। আবার চেষ্টা করুন।
                                </Toast>
                                <Toast
                                    tone="info"
                                    duration={0}
                                    onDismiss={() => setShowToasts(false)}
                                >
                                    নতুন ইনকোয়ারি এসেছে।
                                </Toast>
                            </>
                        ) : (
                            <Button
                                variant="outline"
                                onClick={() => setShowToasts(true)}
                            >
                                Show toasts again
                            </Button>
                        )}
                    </Specimen>
                    <Specimen label="Spinner / Skeleton / Avatar">
                        <Spinner size="sm" />
                        <Spinner />
                        <Spinner size="lg" />
                        <Avatar name="রাশেদ ইসলাম" />
                        <Avatar name="Nusrat Jahan" size="lg" />
                        <div className="w-64 space-y-3">
                            <Skeleton className="h-6 w-1/2" />
                            <SkeletonText lines={3} />
                        </div>
                    </Specimen>
                    <EmptyState
                        icon={<SearchX />}
                        title="কোনো সম্পত্তি পাওয়া যায়নি"
                        description="ফিল্টার কমিয়ে বা অন্য এলাকা দিয়ে আবার খুঁজে দেখুন।"
                        action={
                            <Button variant="outline">ফিল্টার রিসেট করুন</Button>
                        }
                    />
                </Section>

                <Section id="overlays" title="Dialog, pagination, card">
                    <Specimen label="Dialogs (native <dialog>: focus trap, Esc, backdrop, focus returns)">
                        <Button
                            variant="outline"
                            onClick={() => setDialogOpen(true)}
                        >
                            Modal
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setSheetOpen(true)}
                        >
                            Bottom sheet
                        </Button>
                        <Button
                            variant="danger"
                            leadingIcon={
                                <Trash2 aria-hidden="true" className="size-5" />
                            }
                            onClick={() => setConfirmOpen(true)}
                        >
                            Delete confirm
                        </Button>
                    </Specimen>
                    <Dialog
                        open={dialogOpen}
                        onClose={() => setDialogOpen(false)}
                        title="ফিল্টার"
                        description="আপনার পছন্দ অনুযায়ী ফলাফল সাজান।"
                        footer={
                            <>
                                <Button
                                    variant="outline"
                                    onClick={() => setDialogOpen(false)}
                                >
                                    বাতিল করুন
                                </Button>
                                <Button onClick={() => setDialogOpen(false)}>
                                    প্রয়োগ করুন
                                </Button>
                            </>
                        }
                    >
                        <FormField label="এলাকা">
                            <Input
                                name="area"
                                placeholder="যেমন: উত্তরা…"
                                autoComplete="off"
                            />
                        </FormField>
                    </Dialog>
                    <Dialog
                        open={sheetOpen}
                        onClose={() => setSheetOpen(false)}
                        title="Bottom sheet (mobile filters)"
                        placement="bottom"
                    >
                        <p className="text-base text-ink-muted">
                            On phones this slides up from the bottom edge; on
                            larger screens it centres.
                        </p>
                    </Dialog>
                    <ConfirmDialog
                        open={confirmOpen}
                        onClose={() => setConfirmOpen(false)}
                        onConfirm={() => setConfirmOpen(false)}
                        destructive
                        title="“উত্তরা ২ বেডরুম ফ্ল্যাট” মুছে ফেলবেন?"
                        description="এটি আর ফিরিয়ে আনা যাবে না।"
                        confirmLabel="মুছে ফেলুন"
                    />

                    <Pagination links={paginationLinks} />

                    <div className="grid gap-4 md:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Card with header and footer
                                </CardTitle>
                            </CardHeader>
                            <CardBody className="text-base text-ink-muted">
                                One level of card only. Content sits on a white
                                surface with a soft shadow.
                            </CardBody>
                            <CardFooter>
                                <Button size="sm">সংরক্ষণ করুন</Button>
                                <Button size="sm" variant="ghost">
                                    বাতিল করুন
                                </Button>
                            </CardFooter>
                        </Card>
                    </div>
                </Section>

                <Section id="property-card" title="PropertyCard">
                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        <li>
                            <PropertyCard
                                property={baseProperty}
                                actions={
                                    <FavouriteButton
                                        pressed={favourite}
                                        propertyTitle={baseProperty.title}
                                        onClick={() =>
                                            setFavourite((value) => !value)
                                        }
                                    />
                                }
                            />
                        </li>
                        <li>
                            <PropertyCard
                                property={{
                                    ...baseProperty,
                                    id: 2,
                                    slug: 'dhanmondi-3-bed',
                                    title: 'ধানমন্ডি ৮ নম্বর রোডে ৩ বেডরুমের অ্যাপার্টমেন্ট',
                                    monthly_rent: 35000,
                                    location_label: 'ধানমন্ডি, ঢাকা',
                                    bedrooms: 3,
                                    bathrooms: 3,
                                    size_sqft: 1600,
                                    distance_km: 1.2,
                                }}
                                highlighted={selectedId === 2}
                                onPointerEnter={() => setSelectedId(2)}
                                onPointerLeave={() => setSelectedId(null)}
                                actions={
                                    <FavouriteButton
                                        pressed
                                        propertyTitle="ধানমন্ডি ৩ বেডরুম"
                                    />
                                }
                            />
                        </li>
                        <li>
                            <PropertyCard
                                property={{
                                    ...baseProperty,
                                    id: 3,
                                    slug: 'mirpur-shop',
                                    title: 'মিরপুর ১০ গোলচত্বরের কাছে দোকান স্পেস ভাড়া',
                                    cover_url: null,
                                    monthly_rent: 18000,
                                    category_name: 'দোকান',
                                    location_label: 'মিরপুর ১০, ঢাকা',
                                    bedrooms: null,
                                    bathrooms: 1,
                                    size_sqft: 700,
                                    is_verified_owner: false,
                                    status: 'pending',
                                }}
                            />
                        </li>
                        <li>
                            <PropertyCard
                                property={{
                                    ...baseProperty,
                                    id: 4,
                                    slug: 'long-title',
                                    title: 'গুলশান ২ নম্বর সেকশনে লেকভিউ সহ অত্যন্ত আধুনিক, সম্পূর্ণ সাজানো ও নিরাপদ ৪ বেডরুমের বিলাসবহুল ডুপ্লেক্স অ্যাপার্টমেন্ট',
                                    monthly_rent: 2800000,
                                    location_label: 'গুলশান ২, ঢাকা ১২১২',
                                    bedrooms: 4,
                                    bathrooms: null,
                                    size_sqft: null,
                                    status: 'rented',
                                }}
                            />
                        </li>
                        <li>
                            <PropertyCardSkeleton />
                        </li>
                    </ul>
                    <p className="text-sm text-ink-muted">
                        Card 2 highlights on hover (map sync), 3 has no image
                        and is pending, 4 has a long title, lakh grouping and is
                        rented, 5 is the skeleton. English price:{' '}
                        {formatTaka(baseProperty.monthly_rent, 'en')} / month.
                    </p>
                </Section>

                <Section id="layout-pieces" title="Layout building blocks">
                    <p className="text-base text-ink-muted">
                        The full shells are <code>PublicLayout</code> (this
                        page), <code>DashboardLayout</code> and{' '}
                        <code>AdminLayout</code> in{' '}
                        <code>resources/js/layouts</code>.
                    </p>
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardBody className="space-y-4">
                                <Specimen label="Logo / language switcher / bell / user menu">
                                    <Logo />
                                    <LanguageSwitcher />
                                    <NotificationBell
                                        count={3}
                                        href="/notifications"
                                    />
                                    <NotificationBell
                                        count={120}
                                        href="/notifications"
                                    />
                                    <UserMenu user={demoUser} />
                                </Specimen>
                                <Specimen
                                    label="Dashboard sidebar items (light)"
                                    className="grid gap-1"
                                >
                                    <SidebarLink
                                        href="/dashboard"
                                        active
                                        icon={<Home aria-hidden="true" />}
                                    >
                                        ড্যাশবোর্ড
                                    </SidebarLink>
                                    <SidebarLink
                                        href="/my-properties"
                                        active={false}
                                        icon={<Building2 aria-hidden="true" />}
                                    >
                                        আমার সম্পত্তি
                                    </SidebarLink>
                                    <SidebarLink
                                        href="/my-favorites"
                                        active={false}
                                        icon={<Heart aria-hidden="true" />}
                                    >
                                        পছন্দের তালিকা
                                    </SidebarLink>
                                </Specimen>
                            </CardBody>
                        </Card>
                        <div className="space-y-3 rounded-card bg-navy-900 p-5">
                            <Logo tone="dark" />
                            <LanguageSwitcher tone="dark" />
                            <div className="grid gap-1">
                                <SidebarLink
                                    href="/admin/dashboard"
                                    tone="dark"
                                    active
                                    icon={<Home aria-hidden="true" />}
                                >
                                    ড্যাশবোর্ড
                                </SidebarLink>
                                <SidebarLink
                                    href="/admin/users"
                                    tone="dark"
                                    active={false}
                                    icon={<Building2 aria-hidden="true" />}
                                >
                                    ব্যবহারকারী
                                </SidebarLink>
                            </div>
                        </div>
                    </div>
                </Section>
            </div>
        </>
    );
}

DesignSystem.layout = (page: ReactNode) => <PublicLayout>{page}</PublicLayout>;
