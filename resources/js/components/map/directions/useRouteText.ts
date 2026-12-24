import { useLocale } from '@/hooks/useLocale';
import { translate } from '@/i18n';
import { formatDecimal, localizeDigits } from '@/lib/format';
import type { RouteStep } from '@/types/map';
import type { Locale } from '@/types/shared';

/** Times, distances and turns in one language (the voice may not speak the page's). */
export function routeText(locale: Locale) {
    const t = (key: string, params?: Record<string, string | number>) =>
        translate(locale, key, params, (value) =>
            localizeDigits(value, locale),
        );

    return {
        duration(seconds: number): string {
            const minutes = Math.max(1, Math.round(seconds / 60));
            const hours = Math.floor(minutes / 60);

            if (hours === 0) {
                return t('map.unit.min', { n: minutes });
            }

            return minutes % 60 === 0
                ? t('map.unit.hour', { n: hours })
                : t('map.unit.hourMin', { h: hours, n: minutes % 60 });
        },

        distance(metres: number): string {
            if (metres < 995) {
                const step = metres < 100 ? 10 : 50;

                return t('map.unit.m', {
                    n: Math.max(10, Math.round(metres / step) * step),
                });
            }

            const km = metres / 1000;

            return t('map.unit.km', {
                n: formatDecimal(km, locale, km < 100 ? 1 : 0),
            });
        },

        /** "Turn left"; `last` tells the destination from a stop on the way. */
        turn(step: RouteStep, last: boolean): string {
            if (step.turn === 'arrive') {
                return t(last ? 'map.turn.arrive' : 'map.turn.stop');
            }

            return step.turn === 'roundabout' && step.exit !== null
                ? t('map.turn.roundaboutExit', { exit: step.exit })
                : t(`map.turn.${step.turn}`);
        },

        /** Clock time some seconds from now. */
        clock(seconds: number): string {
            return new Intl.DateTimeFormat(
                locale === 'bn' ? 'bn-BD' : 'en-GB',
                { hour: 'numeric', minute: '2-digit', hour12: true },
            ).format(new Date(Date.now() + seconds * 1000));
        },
    };
}

export type RouteText = ReturnType<typeof routeText>;

export function useRouteText(): RouteText {
    const { locale } = useLocale();

    return routeText(locale);
}
