import { Head } from '@inertiajs/react';

export type PageTitleProps = {
    /** Page name; the app name is appended by `createInertiaApp({ title })`. */
    title: string;
    /** Optional meta description (keep under ~160 characters). */
    description?: string;
};

/** The one way pages set `<title>` (and optional description), so they stay consistent. */
export function PageTitle({ title, description }: PageTitleProps) {
    return (
        <Head title={title}>
            {description ? (
                <meta name="description" content={description} />
            ) : null}
        </Head>
    );
}
