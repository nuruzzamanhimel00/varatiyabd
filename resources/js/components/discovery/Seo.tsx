import { Head } from '@inertiajs/react';
import type { SeoData } from '@/types/discovery';

export type SeoProps = {
    seo: SeoData;
};

/** `<` is escaped so a title like `</script>` can never close the JSON-LD tag. */
function safeJson(value: unknown): string {
    return JSON.stringify(value).replace(/</g, '\\u003c');
}

/**
 * All head metadata of a public page: title, description, robots, canonical,
 * hreflang alternates, Open Graph / Twitter tags and optional JSON-LD, driven
 * by the server `seo` prop (`PageSeo::make()`).
 *
 * The title goes through `<Head title>` (escaped, and the app appends its own
 * name); other values are attributes, which Inertia escapes. Reuse on any
 * public page by passing the same `seo` prop shape.
 */
export function Seo({ seo }: SeoProps) {
    const ogType = seo.type === 'article' ? 'article' : 'website';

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
                content="VaratiyaBD"
            />
            {seo.image ? (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.image}
                />
            ) : null}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={seo.image ? 'summary_large_image' : 'summary'}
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
