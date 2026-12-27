import { t, tChoice } from '../../../lib/i18n';
import { figure } from '../../fees/ui';
import { capsLabelClass } from '../../structure/ui';

export interface PayTotals {
    fixed: number;
    fixed_count: number;
    due: number;
    paid: number;
    owed: number;
    uncounted: number;
    no_salary: number;
}

/** What the month costs, what was paid of it, and what is left to do. */
export function PayStats({
    totals,
    currency,
}: {
    totals: PayTotals;
    currency: string;
}) {
    const open = [
        totals.no_salary > 0
            ? tChoice(
                  '{1} :count teacher has no salary set|[2,*] :count teachers have no salary set',
                  totals.no_salary,
              )
            : null,
        totals.uncounted > 0
            ? tChoice(
                  '{1} :count teacher needs periods entered|[2,*] :count teachers need periods entered',
                  totals.uncounted,
              )
            : null,
    ].filter(Boolean);
    const stats = [
        {
            label: t('Fixed salaries'),
            value: totals.fixed,
            tone: 'text-text',
            note: tChoice(
                '{0} no teachers|{1} :count teacher|[2,*] :count teachers',
                totals.fixed_count,
            ),
        },
        {
            label: t('Paid'),
            value: totals.paid,
            tone: 'text-success',
            note: t('of :due due', { due: figure(totals.due) }),
        },
        {
            label: t('Still owed'),
            value: totals.owed,
            tone: totals.owed > 0 ? 'text-warning-text' : 'text-text',
            note: t('for this month'),
        },
    ];

    return (
        <div className="flex flex-col gap-3">
            <div className="grid grid-cols-1 border-y border-solid border-border sm:grid-cols-3">
                {stats.map((stat, position) => (
                    <div
                        key={stat.label}
                        className={`flex flex-col gap-[2px] py-3 ${position === 0 ? 'sm:pr-4' : 'border-t border-solid border-border sm:border-t-0 sm:border-l sm:px-4'}`}
                    >
                        <span className={capsLabelClass}>{stat.label}</span>
                        <span
                            className={`font-mono text-[20px] leading-7 ${stat.tone}`}
                        >
                            {figure(stat.value)}
                        </span>
                        <span className="text-[12px] leading-4 text-text-muted">
                            {currency} · {stat.note}
                        </span>
                    </div>
                ))}
            </div>
            {open.length > 0 && (
                <p className="rounded-md bg-surface px-4 py-3 text-[13px] leading-[19px] text-text">
                    {t('Not in these totals yet: :list.', {
                        list: open.join(' · '),
                    })}
                </p>
            )}
        </div>
    );
}
