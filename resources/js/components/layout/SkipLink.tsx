import { useT } from '@/hooks/useT';

export const MAIN_CONTENT_ID = 'main-content';

/** First focusable element on every page: jumps over the header to `<main id>`. */
export function SkipLink() {
    const t = useT();

    return (
        <a
            href={`#${MAIN_CONTENT_ID}`}
            className="sr-only rounded-pill bg-brand-600 px-5 py-3 font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[70] focus-visible:outline-white"
        >
            {t('common.skipToContent')}
        </a>
    );
}
