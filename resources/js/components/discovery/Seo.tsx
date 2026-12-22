import { Head } from '@inertiajs/react';
import { useEffect } from 'react';
import type { SeoData } from '@/types/discovery';

export type SeoProps = {
    seo: SeoData;
};

/** Id of the `noindex` fallback the Blade head emits on pages without a `seo` prop. */
const DEFAULT_ROBOTS_ID = 'seo-default-robots';

/** `<` is escaped so a title like `</script>` can never close the JSON-LD tag. */
function safeJson(value: unknown): string {
    return JSON.stringify(value).replace(/</g, '\\u003c');
}

/**
 * All head metadata of a public page: title, description, robots, canonical,
 * hreflang alternates, Open Graph / Twitter tags and optional JSON-LD, driven
 * by the server `seo` prop (`SeoData::make()` / `PageSeo::make()`).
 *
 * The same tags are rendered server-side by `resources/views/seo/head.blade.php`
 * with identical `data-inertia` keys (`head-key` here), so Inertia replaces them
 * in place on the first client render. Keep the two files in step.
 *
 * The title goes through `<Head title>` (escaped, and the app appends its own
 * name); other values are attributes, which Inertia escapes. Reuse on any
 * public page by passing the same `seo` prop shape. Pages that render no
 * `<Seo>` stay `noindex,nofollow` (private pages).
 */
export function Seo({ seo }: SeoProps) {
    const ogType = seo.type === 'article' ? 'article' : 'website';

    useEffect(() => {
        // Arriving from a private page leaves its static `noindex` behind.
        document.getElementById(DEFAULT_ROBOTS_ID)?.remove();
    }, []);

    return (
        <Head title={seo.title}>
            <meta
                head-key="description"
                name="description"
                content={seo.description}
            />
            <meta head-key="robots" name="robots" content={seo.robots} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            {seo.alternates.map((alternate) => (
                <link
                    key={alternate.hreflang}
                    head-key={`alternate-${alternate.hreflang}`}
                    rel="alternate"
                    hrefLang={alternate.hreflang}
                    href={alternate.href}
                />
            ))}
            <meta head-key="og:type" property="og:type" content={ogType} />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta
                head-key="og:description"
                property="og:description"
                content={seo.description}
            />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content={seo.site_name ?? 'VaratiyaBD'}
            />
            <meta
                head-key="og:locale"
                property="og:locale"
                content={seo.og_locale ?? 'bn_BD'}
            />
            {(seo.og_locale_alternates ?? []).map((code, index) => (
                <meta
                    key={code}
                    head-key={`og:locale:alternate-${index}`}
                    property="og:locale:alternate"
                    content={code}
                />
            ))}
            {seo.image ? (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.image}
                />
            ) : null}
            {seo.image ? (
                <meta
                    head-key="twitter:image"
                    name="twitter:image"
                    content={seo.image}
                />
            ) : null}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={seo.image ? 'summary_large_image' : 'summary'}
            />
            <meta
                head-key="twitter:title"
                name="twitter:title"
                content={seo.title}
            />
            <meta
                head-key="twitter:description"
                name="twitter:description"
                content={seo.description}
            />
            {seo.json_ld ? (
                <script
                    head-key="json-ld"
                    type="application/ld+json"
                    dangerouslySetInnerHTML={{ __html: safeJson(seo.json_ld) }}
                />
            ) : null}
        </Head>
    );
}
