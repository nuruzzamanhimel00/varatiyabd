import { Form } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { AppLink } from '@/components/AppLink';
import { RichText } from '@/components/RichText';
import { PageTitle } from '@/components/PageTitle';
import {
    Button,
    Card,
    CardBody,
    Checkbox,
    FieldGroup,
    FormField,
    Input,
    Radio,
} from '@/components/ui';
import { useT } from '@/hooks/useT';
import { AuthLayout } from '@/layouts';
import { publicNav } from '@/lib/nav';
import { login } from '@/routes';
import { store } from '@/routes/register';
import { PasswordInput } from './partials/PasswordInput';
import { useLocalizedUrl } from './partials/useLocalizedUrl';

const accountTypes = ['buyer', 'seller', 'both'] as const;

function NewTabLink({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    const t = useT();

    return (
        <AppLink
            href={href}
            target="_blank"
            className="font-medium text-brand-700 underline underline-offset-4"
        >
            {children}
            <span className="sr-only"> {t('a11y.opensInNewTab')}</span>
        </AppLink>
    );
}

export default function Register() {
    const t = useT();
    const localized = useLocalizedUrl();

    return (
        <>
            <PageTitle title={t('auth.register.title')} />

            <Card>
                <CardBody className="space-y-6 sm:p-8">
                    <div className="space-y-1">
                        <h1 className="text-2xl font-bold text-ink">
                            {t('auth.register.title')}
                        </h1>
                        <p className="text-base text-ink-muted">
                            {t('auth.register.subtitle')}
                        </p>
                    </div>

                    <Form
                        noValidate
                        action={localized(store.url())}
                        method="post"
                        resetOnError={['password', 'password_confirmation']}
                        className="space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <FieldGroup
                                    legend={t('auth.register.accountType')}
                                    error={errors.account_type}
                                >
                                    {accountTypes.map((type) => (
                                        <Radio
                                            key={type}
                                            name="account_type"
                                            value={type}
                                            defaultChecked={type === 'buyer'}
                                            label={t(
                                                `auth.register.type.${type}`,
                                            )}
                                            description={t(
                                                `auth.register.type.${type}.hint`,
                                            )}
                                            invalid={!!errors.account_type}
                                        />
                                    ))}
                                </FieldGroup>

                                <FormField
                                    label={t('auth.field.name')}
                                    error={errors.name}
                                    required
                                >
                                    <Input name="name" autoComplete="name" />
                                </FormField>

                                <FormField
                                    label={t('auth.field.email')}
                                    helper={t('auth.register.emailHint')}
                                    error={errors.email}
                                    required
                                >
                                    <Input
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                        inputMode="email"
                                        autoCapitalize="none"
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
                                        autoComplete="tel"
                                        inputMode="tel"
                                        placeholder="01XXXXXXXXX"
                                    />
                                </FormField>

                                <FormField
                                    label={t('auth.field.password')}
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

                                <div className="space-y-1">
                                    <Checkbox
                                        name="terms"
                                        value="1"
                                        invalid={!!errors.terms}
                                        label={
                                            <RichText
                                                text={t('auth.register.terms')}
                                                slots={{
                                                    terms: (
                                                        <NewTabLink
                                                            href={
                                                                publicNav.terms
                                                            }
                                                        >
                                                            {t('nav.terms')}
                                                        </NewTabLink>
                                                    ),
                                                    privacy: (
                                                        <NewTabLink
                                                            href={
                                                                publicNav.privacy
                                                            }
                                                        >
                                                            {t('nav.privacy')}
                                                        </NewTabLink>
                                                    ),
                                                }}
                                            />
                                        }
                                    />
                                    {errors.terms ? (
                                        <p
                                            role="alert"
                                            className="flex items-start gap-1.5 text-sm font-medium text-danger-fg"
                                        >
                                            <CircleAlert
                                                aria-hidden="true"
                                                className="mt-1 size-4 shrink-0"
                                            />
                                            <span>{errors.terms}</span>
                                        </p>
                                    ) : null}
                                </div>

                                <Button
                                    type="submit"
                                    fullWidth
                                    size="lg"
                                    loading={processing}
                                >
                                    {t('auth.register.submit')}
                                </Button>
                            </>
                        )}
                    </Form>

                    <p className="text-center text-base text-ink-muted">
                        {t('auth.register.haveAccount')}{' '}
                        <AppLink
                            href={login.url()}
                            className="inline-flex min-h-11 items-center font-semibold text-brand-700 underline-offset-4 hover:underline"
                        >
                            {t('nav.login')}
                        </AppLink>
                    </p>
                </CardBody>
            </Card>
        </>
    );
}

Register.layout = (page: React.ReactNode) => <AuthLayout>{page}</AuthLayout>;
