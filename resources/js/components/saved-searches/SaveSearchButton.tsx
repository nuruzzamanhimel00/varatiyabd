import { router, useHttp, usePage } from '@inertiajs/react';
import { Bookmark, BookmarkCheck } from 'lucide-react';
import { useState } from 'react';
import { AppLink } from '@/components/AppLink';
import { useLocalizedUrl } from '@/components/engagement/useLocalizedUrl';
import { Button } from '@/components/ui/Button';
import { useAuth } from '@/hooks/useAuth';
import { useT } from '@/hooks/useT';
import { authNav } from '@/lib/nav';
import { index, store } from '@/routes/saved-searches';
import type { SavedSearchSource } from '@/types/saved-searches';

export type SaveSearchButtonProps = {
    /** The filters currently applied, as public query parameters. */
    params: Record<string, string | number>;
    source: SavedSearchSource;
    className?: string;
};

type Outcome =
    | 'saved'
    | 'duplicate'
    | 'limit'
    | 'empty'
    | 'forbidden'
    | 'error';

type SaveResponse = { status: 'created' | 'duplicate' };

/**
 * "Save this search" for the listing and map pages.
 * Saves the filters that are applied right now (location and radius
 * included). Guests are sent to the login page and come back here;
 * accounts that are not approved yet see nothing. Result states are
 * announced politely and reset as soon as the filters change:
 * idle / saving / saved / already saved / limit reached / nothing to save /
 * not allowed / error (retry by pressing the button again).
 */
export function SaveSearchButton({
    params,
    source,
    className,
}: SaveSearchButtonProps) {
    const t = useT();
    const { user, isGuest } = useAuth();
    const { url } = usePage();
    const localize = useLocalizedUrl();
    const http = useHttp<
        {
            criteria: Record<string, string | number>;
            source: SavedSearchSource;
        },
        SaveResponse
    >({ criteria: {}, source });
    const paramsKey = JSON.stringify(params);
    const [result, setResult] = useState<{
        key: string;
        outcome: Outcome;
        detail?: string;
    } | null>(null);
    const [saving, setSaving] = useState(false);

    if (user !== null && user.status !== 'approved') {
        return null;
    }

    const outcome = result?.key === paramsKey ? result.outcome : null;
    const done = outcome === 'saved' || outcome === 'duplicate';

    const finish = (value: Outcome, detail?: string) =>
        setResult({ key: paramsKey, outcome: value, detail });

    const save = () => {
        if (saving) {
            return;
        }

        if (isGuest) {
            router.visit(
                localize(
                    `${authNav.login}?redirect=${encodeURIComponent(url)}`,
                ),
            );

            return;
        }

        if (Object.keys(params).length === 0) {
            finish('empty');

            return;
        }

        setSaving(true);
        setResult(null);
        http.transform(() => ({ criteria: params, source }));

        http.post(localize(store().url), {
            onSuccess: (response) =>
                finish(response.status === 'created' ? 'saved' : 'duplicate'),
            onError: (errors) =>
                finish(
                    errors.limit
                        ? 'limit'
                        : errors.criteria
                          ? 'empty'
                          : 'error',
                    errors.limit,
                ),
            onHttpException: (response) =>
                finish(response.status === 403 ? 'forbidden' : 'error'),
            onNetworkError: () => finish('error'),
        })
            .catch(() => undefined)
            .finally(() => setSaving(false));
    };

    const label = saving
        ? t('savedSearches.button.saving')
        : outcome === 'saved'
          ? t('savedSearches.button.saved')
          : outcome === 'duplicate'
            ? t('savedSearches.button.duplicate')
            : isGuest
              ? t('savedSearches.button.login')
              : t('savedSearches.button.save');

    const message =
        outcome === 'saved'
            ? t('savedSearches.button.savedHint')
            : outcome === 'limit'
              ? (result?.detail ?? t('savedSearches.button.error'))
              : outcome === 'empty'
                ? t('savedSearches.button.empty')
                : outcome === 'forbidden'
                  ? t('savedSearches.button.forbidden')
                  : outcome === 'error'
                    ? t('savedSearches.button.error')
                    : null;

    return (
        <div className={className}>
            <Button
                variant="outline"
                loading={saving}
                leadingIcon={
                    done ? (
                        <BookmarkCheck aria-hidden="true" className="size-5" />
                    ) : (
                        <Bookmark aria-hidden="true" className="size-5" />
                    )
                }
                onClick={save}
            >
                {label}
            </Button>
            <div
                role="status"
                aria-live="polite"
                className="max-w-64 empty:hidden"
            >
                {message ? (
                    <p
                        className={
                            outcome === 'saved'
                                ? 'mt-1 text-sm text-success-fg'
                                : outcome === 'duplicate'
                                  ? 'sr-only'
                                  : 'mt-1 text-sm text-danger-fg'
                        }
                    >
                        {message}
                    </p>
                ) : null}
                {done ? (
                    <AppLink
                        href={index().url}
                        className="mt-1 inline-flex min-h-11 items-center text-sm font-medium text-brand-700 underline underline-offset-4"
                    >
                        {t('savedSearches.button.manage')}
                    </AppLink>
                ) : null}
            </div>
        </div>
    );
}
