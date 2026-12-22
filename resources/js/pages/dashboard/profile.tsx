import { Form } from '@inertiajs/react';
import { BadgeCheck, MailWarning } from 'lucide-react';
import type { ReactNode } from 'react';
import { PageTitle } from '@/components/PageTitle';
import {
    Alert,
    Avatar,
    Button,
    Card,
    CardBody,
    CardHeader,
    CardTitle,
    Checkbox,
    FormField,
    Input,
    Select,
    Textarea,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { DashboardLayout } from '@/layouts';
import { update as updatePassword } from '@/routes/password';
import { update as updateProfile } from '@/routes/profile';
import { send } from '@/routes/verification';
import { PasswordInput } from '../auth/partials/PasswordInput';
import { useLocalizedUrl } from '../auth/partials/useLocalizedUrl';

type ProfileProps = {
    profile: {
        name: string;
        email: string;
        phone: string | null;
        bio: string | null;
        locale: 'bn' | 'en';
        avatar_url: string | null;
        email_verified: boolean;
        admin_verified: boolean;
    };
};

export default function Profile({ profile }: ProfileProps) {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <div className="mx-auto max-w-3xl space-y-6 p-4 sm:p-6 lg:p-8">
            <PageTitle title={t('profile.title')} />

            <header className="space-y-1">
                <h1 className="text-2xl font-bold text-ink">
                    {t('profile.title')}
                </h1>
                <p className="text-base text-ink-muted">
                    {t('profile.subtitle')}
                </p>
            </header>

            {!profile.email_verified ? (
                <Alert tone="warning" title={t('account.status.verifyTitle')}>
                    <p>
                        {t('account.status.verifyBody', {
                            email: profile.email,
                        })}
                    </p>
                    <Form
                        action={localized(send.url())}
                        method="post"
                        className="mt-2"
                    >
                        {({ processing }) => (
                            <Button
                                type="submit"
                                variant="outline"
                                size="sm"
                                loading={processing}
                                leadingIcon={
                                    <MailWarning
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                }
                            >
                                {t('auth.verify.resend')}
                            </Button>
                        )}
                    </Form>
                </Alert>
            ) : null}

            <Card as="section" aria-labelledby="profile-details">
                <CardHeader>
                    <CardTitle id="profile-details">
                        {t('profile.details')}
                    </CardTitle>
                </CardHeader>
                <CardBody>
                    <Form
                        action={localized(updateProfile.url())}
                        method="patch"
                        encType="multipart/form-data"
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="flex items-center gap-4">
                                    <Avatar
                                        name={profile.name}
                                        src={profile.avatar_url}
                                        size="lg"
                                    />
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <FormField
                                            label={t('profile.avatar')}
                                            helper={t('profile.avatarHint')}
                                            error={errors.avatar}
                                            optional
                                        >
                                            <Input
                                                name="avatar"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                            />
                                        </FormField>
                                    </div>
                                </div>

                                {profile.avatar_url ? (
                                    <Checkbox
                                        name="remove_avatar"
                                        value="1"
                                        label={t('profile.removeAvatar')}
                                    />
                                ) : null}

                                <FormField
                                    label={t('auth.field.name')}
                                    error={errors.name}
                                    required
                                >
                                    <Input
                                        name="name"
                                        defaultValue={profile.name}
                                        autoComplete="name"
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.email')}
                                    helper={
                                        <span className="inline-flex items-center gap-1.5">
                                            {profile.email_verified ? (
                                                <>
                                                    <BadgeCheck
                                                        aria-hidden="true"
                                                        className="size-4 text-brand-600"
                                                    />
                                                    {t('profile.emailVerified')}
                                                </>
                                            ) : (
                                                t('profile.emailUnverified')
                                            )}
                                        </span>
                                    }
                                >
                                    <Input
                                        type="email"
                                        value={profile.email}
                                        readOnly
                                        autoComplete="email"
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.phone')}
                                    helper={t('auth.field.phoneHint')}
                                    error={errors.phone}
                                    required
                                >
                                    <Input
                                        name="phone"
                                        type="tel"
                                        inputMode="tel"
                                        autoComplete="tel"
                                        defaultValue={profile.phone ?? ''}
                                    />
                                </FormField>

                                <FormField
                                    label={t('profile.bio')}
                                    helper={t('profile.bioHint')}
                                    error={errors.bio}
                                    optional
                                >
                                    <Textarea
                                        name="bio"
                                        defaultValue={profile.bio ?? ''}
                                        maxLength={1000}
                                    />
                                </FormField>

                                <FormField
                                    label={t('profile.locale')}
                                    helper={t('profile.localeHint')}
                                    error={errors.locale}
                                    required
                                >
                                    <Select
                                        name="locale"
                                        defaultValue={profile.locale}
                                    >
                                        <option value="bn">বাংলা</option>
                                        <option value="en">English</option>
                                    </Select>
                                </FormField>

                                <Button type="submit" loading={processing}>
                                    {t('common.save')}
                                </Button>
                            </>
                        )}
                    </Form>
                </CardBody>
            </Card>

            <Card as="section" aria-labelledby="profile-password">
                <CardHeader>
                    <CardTitle id="profile-password">
                        {t('profile.passwordTitle')}
                    </CardTitle>
                </CardHeader>
                <CardBody>
                    <Form
                        action={localized(updatePassword.url())}
                        method="put"
                        resetOnSuccess
                        resetOnError={[
                            'current_password',
                            'password',
                            'password_confirmation',
                        ]}
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FormField
                                    label={t('profile.currentPassword')}
                                    error={errors.current_password}
                                    required
                                >
                                    <PasswordInput
                                        name="current_password"
                                        autoComplete="current-password"
                                    />
                                </FormField>

                                <FormField
                                    label={t('profile.newPassword')}
                                    helper={t('auth.password.hint')}
                                    error={errors.password}
                                    required
                                >
                                    <PasswordInput
                                        name="password"
                                        autoComplete="new-password"
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.passwordConfirmation')}
                                    required
                                >
                                    <PasswordInput
                                        name="password_confirmation"
                                        autoComplete="new-password"
                                    />
                                </FormField>

                                <Button type="submit" loading={processing}>
                                    {t('profile.changePassword')}
                                </Button>
                            </>
                        )}
                    </Form>
                </CardBody>
            </Card>
        </div>
    );
}

Profile.layout = (page: ReactNode) => <DashboardLayout>{page}</DashboardLayout>;
