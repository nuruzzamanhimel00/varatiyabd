import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { Button } from '@/components/ui/Button';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { Textarea } from '@/components/ui/Textarea';
import { useT } from '@/hooks/useT';
import { emptyFaq, emptySection, moveItem } from '@/lib/cms';
import type { EditorContent, EditorSection } from '@/lib/cms';
import type { CmsFaq } from '@/types/cms';

type Props = {
    /** Unique per language, used for element ids (`cms-bn-section-0-heading`). */
    idPrefix: string;
    /** Key of this content in the form errors, e.g. `content_bn`. */
    errorPrefix: string;
    value: EditorContent;
    errors: Record<string, string>;
    disabled?: boolean;
    onChange: (value: EditorContent) => void;
};

/** First server error whose key starts with `prefix` (the arrays are built from textareas). */
function errorFor(
    errors: Record<string, string>,
    prefix: string,
): string | undefined {
    const key = Object.keys(errors).find(
        (candidate) =>
            candidate === prefix || candidate.startsWith(`${prefix}.`),
    );

    return key === undefined ? undefined : errors[key];
}

/**
 * Repeatable editor for a page's text: sections (heading, paragraphs, bullet
 * items, numbered steps) and FAQs. Plain text only; the public page renders it
 * as text, so nothing typed here is ever interpreted as HTML.
 */
export function ContentEditor({
    idPrefix,
    errorPrefix,
    value,
    errors,
    disabled,
    onChange,
}: Props) {
    const t = useT();

    const setSection = (index: number, patch: Partial<EditorSection>) =>
        onChange({
            ...value,
            sections: value.sections.map((section, i) =>
                i === index ? { ...section, ...patch } : section,
            ),
        });

    const setFaq = (index: number, patch: Partial<CmsFaq>) =>
        onChange({
            ...value,
            faqs: value.faqs.map((faq, i) =>
                i === index ? { ...faq, ...patch } : faq,
            ),
        });

    return (
        <div className="space-y-8">
            <section aria-labelledby={`${idPrefix}-sections-title`}>
                <h3
                    id={`${idPrefix}-sections-title`}
                    className="text-lg font-semibold text-ink"
                >
                    {t('cms.sections.title')}
                </h3>
                <p className="mt-1 text-sm text-ink-muted">
                    {t('cms.sections.hint')}
                </p>

                {errors[errorPrefix] ? (
                    <p
                        role="alert"
                        className="mt-2 text-sm font-medium text-danger-fg"
                    >
                        {errors[errorPrefix]}
                    </p>
                ) : null}

                {value.sections.length === 0 ? (
                    <p className="mt-3 rounded-card border border-dashed border-line-strong p-4 text-base text-ink-muted">
                        {t('cms.sections.empty')}
                    </p>
                ) : null}

                <ol className="mt-4 space-y-4">
                    {value.sections.map((section, index) => {
                        const base = `${idPrefix}-section-${index}`;
                        const key = `${errorPrefix}.sections.${index}`;
                        const position = index + 1;

                        return (
                            <li
                                key={index}
                                className="rounded-card border border-line bg-surface-muted p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <h4 className="text-base font-semibold text-ink">
                                        {t('cms.sections.number', {
                                            number: position,
                                        })}
                                    </h4>
                                    <div className="flex items-center">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={disabled || index === 0}
                                            aria-label={t(
                                                'cms.sections.moveUp',
                                                {
                                                    number: position,
                                                },
                                            )}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    sections: moveItem(
                                                        value.sections,
                                                        index,
                                                        -1,
                                                    ),
                                                })
                                            }
                                        >
                                            <ArrowUp
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={
                                                disabled ||
                                                index ===
                                                    value.sections.length - 1
                                            }
                                            aria-label={t(
                                                'cms.sections.moveDown',
                                                {
                                                    number: position,
                                                },
                                            )}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    sections: moveItem(
                                                        value.sections,
                                                        index,
                                                        1,
                                                    ),
                                                })
                                            }
                                        >
                                            <ArrowDown
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={disabled}
                                            aria-label={t(
                                                'cms.sections.remove',
                                                {
                                                    number: position,
                                                },
                                            )}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    sections:
                                                        value.sections.filter(
                                                            (_, i) =>
                                                                i !== index,
                                                        ),
                                                })
                                            }
                                        >
                                            <Trash2
                                                aria-hidden="true"
                                                className="size-5 text-danger-fg"
                                            />
                                        </Button>
                                    </div>
                                </div>

                                <div className="mt-3 space-y-4">
                                    <FormField
                                        id={`${base}-heading`}
                                        label={t('cms.sections.heading')}
                                        error={errors[`${key}.heading`]}
                                    >
                                        <Input
                                            value={section.heading}
                                            maxLength={190}
                                            disabled={disabled}
                                            onChange={(event) =>
                                                setSection(index, {
                                                    heading: event.target.value,
                                                })
                                            }
                                        />
                                    </FormField>
                                    <FormField
                                        id={`${base}-paragraphs`}
                                        label={t('cms.sections.paragraphs')}
                                        helper={t(
                                            'cms.sections.paragraphsHint',
                                        )}
                                        error={errorFor(
                                            errors,
                                            `${key}.paragraphs`,
                                        )}
                                        optional
                                    >
                                        <Textarea
                                            rows={6}
                                            value={section.paragraphs}
                                            disabled={disabled}
                                            onChange={(event) =>
                                                setSection(index, {
                                                    paragraphs:
                                                        event.target.value,
                                                })
                                            }
                                        />
                                    </FormField>
                                    <div className="grid gap-4 md:grid-cols-2">
                                        <FormField
                                            id={`${base}-items`}
                                            label={t('cms.sections.items')}
                                            helper={t('cms.sections.itemsHint')}
                                            error={errorFor(
                                                errors,
                                                `${key}.items`,
                                            )}
                                            optional
                                        >
                                            <Textarea
                                                rows={4}
                                                value={section.items}
                                                disabled={disabled}
                                                onChange={(event) =>
                                                    setSection(index, {
                                                        items: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            id={`${base}-steps`}
                                            label={t('cms.sections.steps')}
                                            helper={t('cms.sections.stepsHint')}
                                            error={errorFor(
                                                errors,
                                                `${key}.steps`,
                                            )}
                                            optional
                                        >
                                            <Textarea
                                                rows={4}
                                                value={section.steps}
                                                disabled={disabled}
                                                onChange={(event) =>
                                                    setSection(index, {
                                                        steps: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                        </FormField>
                                    </div>
                                </div>
                            </li>
                        );
                    })}
                </ol>

                <Button
                    variant="outline"
                    className="mt-4"
                    disabled={disabled}
                    leadingIcon={<Plus aria-hidden="true" className="size-5" />}
                    onClick={() =>
                        onChange({
                            ...value,
                            sections: [...value.sections, emptySection()],
                        })
                    }
                >
                    {t('cms.sections.add')}
                </Button>
            </section>

            <section aria-labelledby={`${idPrefix}-faqs-title`}>
                <h3
                    id={`${idPrefix}-faqs-title`}
                    className="text-lg font-semibold text-ink"
                >
                    {t('cms.faqs.title')}
                </h3>
                <p className="mt-1 text-sm text-ink-muted">
                    {t('cms.faqs.hint')}
                </p>

                <ol className="mt-4 space-y-4">
                    {value.faqs.map((faq, index) => {
                        const base = `${idPrefix}-faq-${index}`;
                        const key = `${errorPrefix}.faqs.${index}`;
                        const position = index + 1;

                        return (
                            <li
                                key={index}
                                className="rounded-card border border-line bg-surface-muted p-4"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <h4 className="text-base font-semibold text-ink">
                                        {t('cms.faqs.number', {
                                            number: position,
                                        })}
                                    </h4>
                                    <div className="flex items-center">
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={disabled || index === 0}
                                            aria-label={t('cms.faqs.moveUp', {
                                                number: position,
                                            })}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    faqs: moveItem(
                                                        value.faqs,
                                                        index,
                                                        -1,
                                                    ),
                                                })
                                            }
                                        >
                                            <ArrowUp
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={
                                                disabled ||
                                                index === value.faqs.length - 1
                                            }
                                            aria-label={t('cms.faqs.moveDown', {
                                                number: position,
                                            })}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    faqs: moveItem(
                                                        value.faqs,
                                                        index,
                                                        1,
                                                    ),
                                                })
                                            }
                                        >
                                            <ArrowDown
                                                aria-hidden="true"
                                                className="size-5"
                                            />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            disabled={disabled}
                                            aria-label={t('cms.faqs.remove', {
                                                number: position,
                                            })}
                                            onClick={() =>
                                                onChange({
                                                    ...value,
                                                    faqs: value.faqs.filter(
                                                        (_, i) => i !== index,
                                                    ),
                                                })
                                            }
                                        >
                                            <Trash2
                                                aria-hidden="true"
                                                className="size-5 text-danger-fg"
                                            />
                                        </Button>
                                    </div>
                                </div>
                                <div className="mt-3 space-y-4">
                                    <FormField
                                        id={`${base}-question`}
                                        label={t('cms.faqs.question')}
                                        error={errors[`${key}.question`]}
                                    >
                                        <Input
                                            value={faq.question}
                                            maxLength={300}
                                            disabled={disabled}
                                            onChange={(event) =>
                                                setFaq(index, {
                                                    question:
                                                        event.target.value,
                                                })
                                            }
                                        />
                                    </FormField>
                                    <FormField
                                        id={`${base}-answer`}
                                        label={t('cms.faqs.answer')}
                                        error={errors[`${key}.answer`]}
                                    >
                                        <Textarea
                                            rows={4}
                                            value={faq.answer}
                                            disabled={disabled}
                                            onChange={(event) =>
                                                setFaq(index, {
                                                    answer: event.target.value,
                                                })
                                            }
                                        />
                                    </FormField>
                                </div>
                            </li>
                        );
                    })}
                </ol>

                <Button
                    variant="outline"
                    className="mt-4"
                    disabled={disabled}
                    leadingIcon={<Plus aria-hidden="true" className="size-5" />}
                    onClick={() =>
                        onChange({
                            ...value,
                            faqs: [...value.faqs, emptyFaq()],
                        })
                    }
                >
                    {t('cms.faqs.add')}
                </Button>
            </section>
        </div>
    );
}
