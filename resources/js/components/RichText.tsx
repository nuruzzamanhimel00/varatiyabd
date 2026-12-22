import { Fragment } from 'react';
import type { ReactNode } from 'react';

export type RichTextProps = {
    /** Already translated text containing `:name` placeholders. */
    text: string;
    /** Elements substituted for the matching `:name` placeholders. */
    slots: Record<string, ReactNode>;
};

/**
 * Renders one translatable sentence with inline elements (links, bold) in the
 * placeholder positions, so word order stays the translator's decision:
 *
 *   <RichText text={t('auth.register.terms')} slots={{ terms: <a/>, privacy: <a/> }} />
 */
export function RichText({ text, slots }: RichTextProps) {
    const parts = text.split(/(:[A-Za-z_][A-Za-z0-9_]*)/);

    return (
        <>
            {parts.map((part, index) => {
                const name = part.startsWith(':') ? part.slice(1) : null;

                return (
                    <Fragment key={index}>
                        {name !== null && name in slots ? slots[name] : part}
                    </Fragment>
                );
            })}
        </>
    );
}
