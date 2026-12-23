import type { CmsContent, CmsFaq } from '@/types/cms';

/**
 * The editor keeps paragraphs (blank-line separated), bullet items and numbered
 * steps (one per line) as plain text in a textarea, which is far easier to use
 * on a phone than one input per line. These helpers convert to and from the
 * stored arrays.
 */
export type EditorSection = {
    heading: string;
    paragraphs: string;
    items: string;
    steps: string;
};

export type EditorContent = { sections: EditorSection[]; faqs: CmsFaq[] };

export const emptySection = (): EditorSection => ({
    heading: '',
    paragraphs: '',
    items: '',
    steps: '',
});

export const emptyFaq = (): CmsFaq => ({ question: '', answer: '' });

const lines = (text: string): string[] =>
    text
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter((line) => line !== '');

const paragraphs = (text: string): string[] =>
    text
        .split(/\r?\n[ \t]*\r?\n/)
        .map((paragraph) => paragraph.trim())
        .filter((paragraph) => paragraph !== '');

export function toEditorContent(content: CmsContent): EditorContent {
    return {
        sections: content.sections.map((section) => ({
            heading: section.heading,
            paragraphs: section.paragraphs.join('\n\n'),
            items: section.items.join('\n'),
            steps: section.steps.join('\n'),
        })),
        faqs: content.faqs.map((faq) => ({ ...faq })),
    };
}

export function fromEditorContent(content: EditorContent): CmsContent {
    return {
        sections: content.sections.map((section) => ({
            heading: section.heading.trim(),
            paragraphs: paragraphs(section.paragraphs),
            items: lines(section.items),
            steps: lines(section.steps),
        })),
        faqs: content.faqs.map((faq) => ({
            question: faq.question.trim(),
            answer: faq.answer.trim(),
        })),
    };
}

/** Move `index` by `delta` (-1 up, +1 down) in a copy of the list. */
export function moveItem<T>(list: T[], index: number, delta: -1 | 1): T[] {
    const target = index + delta;

    if (target < 0 || target >= list.length) {
        return list;
    }

    const copy = [...list];
    [copy[index], copy[target]] = [copy[target], copy[index]];

    return copy;
}
