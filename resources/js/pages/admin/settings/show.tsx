import { router, useForm, usePage } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { PageTitle } from '@/components/PageTitle';
import { ErrorSummary } from '@/components/support/ErrorSummary';
import { Alert } from '@/components/ui/Alert';
import { Button } from '@/components/ui/Button';
import { Card, CardBody } from '@/components/ui/Card';
import { Checkbox } from '@/components/ui/Checkbox';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Label } from '@/components/ui/Label';
import { Select } from '@/components/ui/Select';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { hasKey } from '@/i18n';
import { AdminLayout } from '@/layouts';
import { cn } from '@/lib/utils';
import { show, update } from '@/routes/admin/settings';
import type { PageProps } from '@/types/shared';

type FieldType = 'string' | 'text' | 'int' | 'bool' | 'url' | 'email';

type SettingField = {
    key: string;
    type: FieldType;
    value: string | number | boolean | null;
    default: string | number | boolean | null;
    sensitive: boolean;
    /** Fixed choices: rendered as a select. */
    options: string[];
    has_value: boolean;
};

type Props = PageProps<{
    group: string;
    groups: string[];
    fields: SettingField[];
}>;

type FormValue = string | boolean;

const fieldId = (key: string) => `setting-${key}`;

/** What the control starts with. Sensitive values never reach the browser, so they start blank. */
function initialValue(field: SettingField): FormValue {
    if (field.type === 'bool') {
        return Boolean(field.value);
    }

    if (field.sensitive || field.value === null) {
        return '';
    }

    return String(field.value);
}

/** The value the control shows once "reset to default" is pressed. */
function defaultValue(field: SettingField): FormValue {
    if (field.type === 'bool') {
        return Boolean(field.default);
    }

    return field.default === null ? '' : String(field.default);
}

function inputType(
    field: SettingField,
): 'password' | 'number' | 'email' | 'url' | 'tel' | 'text' {
    if (field.sensitive) {
        return 'password';
    }

    if (field.type === 'int') {
        return 'number';
    }

    if (field.type === 'email' || field.type === 'url') {
        return field.type;
    }

    return /phone|whatsapp/.test(field.key) ? 'tel' : 'text';
}

export default function AdminSettingsShow() {
    const { group, fields } = usePage<Props>().props;

    // A fresh form per group and per saved state: a successful save returns new
    // props, which remounts it with clean "unchanged" values and no stale resets.
    return <SettingsPage key={`${group}:${JSON.stringify(fields)}`} />;
}

function SettingsPage() {
    const t = useT();
    const localize = useLocalizedUrl();
    const { group, groups, fields } = usePage<Props>().props;
    const [resetKeys, setResetKeys] = useState<string[]>([]);

    const initial = Object.fromEntries(
        fields.map((field) => [field.key, initialValue(field)]),
    ) as Record<string, FormValue>;

    const form = useForm<{ values: Record<string, FormValue> }>({
        values: initial,
    });

    const errors = form.errors as Record<string, string>;
    const changedKeys = fields
        .filter((field) =>
            field.sensitive
                ? form.data.values[field.key] !== ''
                : form.data.values[field.key] !== initial[field.key],
        )
        .map((field) => field.key);
    const pendingKeys = Array.from(new Set([...changedKeys, ...resetKeys]));
    const dirty = pendingKeys.length > 0;
    const maintenanceOn =
        group === 'maintenance' && form.data.values.enabled === true;

    const setValue = (key: string, value: FormValue) => {
        setResetKeys((keys) => keys.filter((existing) => existing !== key));
        form.setData('values', { ...form.data.values, [key]: value });
        form.clearErrors(key as never);
    };

    const resetField = (field: SettingField) => {
        form.setData('values', {
            ...form.data.values,
            [field.key]: defaultValue(field),
        });
        form.clearErrors(field.key as never);
        setResetKeys((keys) => Array.from(new Set([...keys, field.key])));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Only touched keys are sent; a reset sends a blank, which the server reads as "use the default".
        form.transform((data) => ({
            values: Object.fromEntries(
                pendingKeys.map((key) => [
                    key,
                    resetKeys.includes(key) ? '' : data.values[key],
                ]),
            ),
        }));
        form.put(localize(update.url(group)), {
            preserveScroll: true,
            onSuccess: () => setResetKeys([]),
        });
    };

    const discard = () => {
        form.setData('values', initial);
        form.clearErrors();
        setResetKeys([]);
    };

    const goToGroup = (next: string) => {
        if (next === group) {
            return;
        }

        if (dirty && !window.confirm(t('settings.unsaved.confirm'))) {
            return;
        }

        router.get(localize(show.url(next)));
    };

    const groupLabel = (name: string) => t(`settings.group.${name}`);

    return (
        <>
            <PageTitle title={t('settings.title')} />
            <div className="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <h1 className="text-2xl font-semibold text-ink sm:text-3xl">
                    {t('settings.title')}
                </h1>
                <p className="mt-1 max-w-prose text-base text-ink-muted">
                    {t('settings.lead')}
                </p>

                <div className="mt-6 grid gap-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:items-start">
                    <div className="lg:hidden">
                        <Label htmlFor="settings-group-select">
                            {t('settings.groupNav')}
                        </Label>
                        <Select
                            id="settings-group-select"
                            value={group}
                            onChange={(event) => goToGroup(event.target.value)}
                            wrapperClassName="mt-1.5"
                        >
                            {groups.map((name) => (
                                <option key={name} value={name}>
                                    {groupLabel(name)}
                                </option>
                            ))}
                        </Select>
                    </div>

                    <nav
                        aria-label={t('settings.groupNav')}
                        className="hidden space-y-1 lg:sticky lg:top-24 lg:block"
                    >
                        {groups.map((name) => {
                            const active = name === group;

                            return (
                                <AppLink
                                    key={name}
                                    href={show.url(name)}
                                    aria-current={active ? 'page' : undefined}
                                    onBefore={() =>
                                        !dirty ||
                                        window.confirm(
                                            t('settings.unsaved.confirm'),
                                        )
                                    }
                                    className={cn(
                                        'flex min-h-11 items-center rounded-pill px-4 py-2 text-base font-medium transition-colors duration-150',
                                        active
                                            ? 'bg-brand-600 text-white'
                                            : 'text-ink-muted hover:bg-surface hover:text-ink',
                                    )}
                                >
                                    {groupLabel(name)}
                                </AppLink>
                            );
                        })}
                    </nav>

                    <form
                        onSubmit={submit}
                        noValidate
                        aria-busy={form.processing}
                        aria-labelledby="settings-group-heading"
                        className="min-w-0"
                    >
                        <Card as="section">
                            <CardBody className="space-y-6">
                                <div>
                                    <h2
                                        id="settings-group-heading"
                                        className="text-xl font-semibold text-ink"
                                    >
                                        {groupLabel(group)}
                                    </h2>
                                    <p className="mt-1 text-base text-ink-muted">
                                        {t(`settings.groupHint.${group}`)}
                                    </p>
                                </div>

                                <ErrorSummary
                                    errors={errors}
                                    fields={Object.fromEntries(
                                        fields.map((field) => [
                                            field.key,
                                            {
                                                id: fieldId(field.key),
                                                label: t(
                                                    `settings.${group}.${field.key}`,
                                                ),
                                            },
                                        ]),
                                    )}
                                />

                                {maintenanceOn ? (
                                    <Alert
                                        tone="warning"
                                        title={t(
                                            'settings.maintenance.warnTitle',
                                        )}
                                    >
                                        {t('settings.maintenance.warnBody')}
                                    </Alert>
                                ) : null}

                                {fields.map((field) => (
                                    <SettingControl
                                        key={field.key}
                                        group={group}
                                        field={field}
                                        value={form.data.values[field.key]}
                                        error={errors[field.key]}
                                        resetPending={resetKeys.includes(
                                            field.key,
                                        )}
                                        onChange={(value) =>
                                            setValue(field.key, value)
                                        }
                                        onReset={() => resetField(field)}
                                        disabled={form.processing}
                                    />
                                ))}
                            </CardBody>
                        </Card>

                        <div className="sticky bottom-0 z-20 -mx-4 mt-6 border-t border-line bg-surface px-4 py-3 sm:mx-0 sm:rounded-card sm:border">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p
                                    role="status"
                                    className={cn(
                                        'text-sm',
                                        dirty
                                            ? 'font-medium text-warning-fg'
                                            : 'text-ink-muted',
                                    )}
                                >
                                    {dirty
                                        ? t('settings.unsaved.status', {
                                              count: pendingKeys.length,
                                          })
                                        : t('settings.noChanges')}
                                </p>
                                <div className="flex gap-3">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        onClick={discard}
                                        disabled={!dirty || form.processing}
                                    >
                                        {t('settings.discard')}
                                    </Button>
                                    <Button
                                        type="submit"
                                        loading={form.processing}
                                        disabled={!dirty}
                                    >
                                        {form.processing
                                            ? t('settings.saving')
                                            : t('settings.save')}
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </>
    );
}

type SettingControlProps = {
    group: string;
    field: SettingField;
    value: FormValue;
    error?: string;
    resetPending: boolean;
    disabled: boolean;
    onChange: (value: FormValue) => void;
    onReset: () => void;
};

/** One schema-driven row: label, control by type, hint, "default: X" and reset-to-default. */
function SettingControl({
    group,
    field,
    value,
    error,
    resetPending,
    disabled,
    onChange,
    onReset,
}: SettingControlProps) {
    const t = useT();
    const id = fieldId(field.key);
    const label = t(`settings.${group}.${field.key}`);
    const hintKey = `settings.${group}.${field.key}.hint`;
    const hasHint = hasKey(hintKey);
    const hint = hasHint ? t(hintKey) : '';
    const canReset =
        !field.sensitive &&
        !resetPending &&
        (field.has_value || value !== defaultValue(field));

    const defaultText = field.sensitive
        ? null
        : field.type === 'bool'
          ? t(field.default ? 'settings.on' : 'settings.off')
          : field.default === null || field.default === ''
            ? t('settings.defaultEmpty')
            : field.options.length > 0
              ? t(`settings.${group}.${field.key}.option.${field.default}`)
              : String(field.default);

    const footer = (
        <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <span className="text-sm text-ink-muted">
                {defaultText === null
                    ? field.has_value
                        ? t('settings.sensitive.stored')
                        : t('settings.sensitive.empty')
                    : t('settings.default', { value: defaultText })}
            </span>
            {canReset ? (
                <button
                    type="button"
                    onClick={onReset}
                    disabled={disabled}
                    className="inline-flex min-h-11 items-center gap-1.5 rounded-pill px-2 text-sm font-medium text-brand-700 underline-offset-4 hover:underline disabled:opacity-60"
                >
                    <RotateCcw aria-hidden="true" className="size-4" />
                    {t('settings.reset')}
                    <span className="sr-only"> - {label}</span>
                </button>
            ) : resetPending ? (
                <span className="text-sm font-medium text-warning-fg">
                    {t('settings.resetPending')}
                </span>
            ) : null}
        </div>
    );

    if (field.type === 'bool') {
        return (
            <div className="space-y-1">
                <Checkbox
                    id={id}
                    name={field.key}
                    checked={value === true}
                    disabled={disabled}
                    invalid={Boolean(error)}
                    onChange={(event) => onChange(event.target.checked)}
                    label={<span className="font-medium">{label}</span>}
                    description={hasHint ? hint : undefined}
                />
                {error ? (
                    <p
                        role="alert"
                        className="text-sm font-medium text-danger-fg"
                    >
                        {error}
                    </p>
                ) : null}
                {footer}
            </div>
        );
    }

    const control = {
        name: field.key,
        value: typeof value === 'string' ? value : '',
        disabled,
        onChange: (
            event: ChangeEvent<
                HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement
            >,
        ) => onChange(event.target.value),
    };

    return (
        <div className="space-y-1">
            <FormField
                id={id}
                label={label}
                helper={hasHint ? hint : undefined}
                error={error}
            >
                {field.options.length > 0 ? (
                    <Select {...control}>
                        {field.options.map((option) => (
                            <option key={option} value={option}>
                                {t(
                                    `settings.${group}.${field.key}.option.${option}`,
                                )}
                            </option>
                        ))}
                    </Select>
                ) : field.type === 'text' ? (
                    <Textarea
                        {...control}
                        rows={4}
                        maxLength={5000}
                        autoComplete="off"
                    />
                ) : (
                    <Input
                        {...control}
                        type={inputType(field)}
                        inputMode={
                            field.type === 'int'
                                ? 'numeric'
                                : inputType(field) === 'tel'
                                  ? 'tel'
                                  : undefined
                        }
                        autoComplete={field.sensitive ? 'new-password' : 'off'}
                        dir={
                            field.type === 'url' || field.type === 'email'
                                ? 'ltr'
                                : undefined
                        }
                        placeholder={
                            field.sensitive && field.has_value
                                ? t('settings.sensitive.placeholder')
                                : field.type === 'url'
                                  ? 'https://'
                                  : undefined
                        }
                    />
                )}
            </FormField>
            {footer}
        </div>
    );
}

AdminSettingsShow.layout = (page: ReactNode) => (
    <AdminLayout>{page}</AdminLayout>
);
