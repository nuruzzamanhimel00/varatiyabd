import { Card, CardBody, FormField, Select } from '@/components/ui';
import { useLocale } from '@/hooks/useLocale';
import { useT } from '@/hooks/useT';
import { formatTaka } from '@/lib/format';

/** Where the budget slider starts and ends; both are amounts it stops at. */
export function BudgetField({
    budgets,
    minCeiling,
    start,
    ceiling,
    errors,
    onStart,
    onCeiling,
}: {
    budgets: number[];
    minCeiling: number;
    start: number;
    ceiling: number;
    errors: Record<string, string>;
    onStart: (rent: number) => void;
    onCeiling: (rent: number) => void;
}) {
    const t = useT();
    const { locale } = useLocale();

    const select = (
        id: string,
        label: string,
        value: number,
        options: number[],
        error: string | undefined,
        onChange: (rent: number) => void,
    ) => (
        <FormField id={id} label={label} error={error} required>
            <Select
                value={value}
                onChange={(event) => onChange(Number(event.target.value))}
            >
                {options.map((rent) => (
                    <option key={rent} value={rent}>
                        {formatTaka(rent, locale)}
                    </option>
                ))}
            </Select>
        </FormField>
    );

    return (
        <Card as="section" aria-labelledby="home-budget-title">
            <CardBody className="space-y-4">
                <h2
                    id="home-budget-title"
                    className="text-xl font-semibold text-ink"
                >
                    {t('home.admin.budget')}
                </h2>
                <p className="text-base text-ink-muted">
                    {t('home.admin.budgetHint')}
                </p>
                <div className="grid gap-4 sm:grid-cols-2">
                    {select(
                        'home-start',
                        t('home.admin.budgetStart'),
                        start,
                        budgets,
                        errors.start,
                        onStart,
                    )}
                    {select(
                        'home-ceiling',
                        t('home.admin.budgetCeiling'),
                        ceiling,
                        budgets.filter((rent) => rent >= minCeiling),
                        errors.ceiling,
                        onCeiling,
                    )}
                </div>
            </CardBody>
        </Card>
    );
}
