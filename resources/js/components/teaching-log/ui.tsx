import { dayMonth } from '../fees/ui';
import { t } from '../../lib/i18n';

export interface SchemeSummary {
    id: string;
    title: string;
    status: string;
    taught: number;
    total: number;
    behind: number;
    items: {
        id: string;
        label: string;
        week: number | null;
        taught_on: string | null;
    }[];
}

/** "in 5 hours", "in 2 days": how long a lesson can still be logged. */
export function closesIn(iso: string): string {
    const hours = Math.max(
        0,
        Math.round((new Date(iso).getTime() - Date.now()) / 3_600_000),
    );

    return hours >= 24
        ? t('closes in :count days', { count: Math.round(hours / 24) })
        : hours >= 1
          ? t('closes in :count hours', { count: hours })
          : t('closes within the hour');
}

export function SchemeCard({ scheme }: { scheme: SchemeSummary }) {
    const share =
        scheme.total === 0
            ? 0
            : Math.round((scheme.taught / scheme.total) * 100);
    const nextId = scheme.items.find((item) => !item.taught_on)?.id;

    return (
        <div className="flex flex-col gap-3 rounded-lg border border-solid border-border p-4">
            <div className="flex flex-col gap-1">
                <span className="text-[14px] font-semibold text-text">
                    {t('Scheme of work')}
                </span>
                <span className="text-[12px] text-text-muted">
                    {scheme.title}
                </span>
            </div>
            <div className="flex items-center justify-between text-[13px]">
                <span className="text-text-muted">
                    {t(':taught / :total sub-topics', {
                        taught: scheme.taught,
                        total: scheme.total,
                    })}
                </span>
                {scheme.behind > 0 ? (
                    <span className="font-semibold text-warning-text">
                        {t(':count behind the plan', { count: scheme.behind })}
                    </span>
                ) : (
                    <span className="text-success">{t('on track')}</span>
                )}
            </div>
            <span className="h-[5px] overflow-hidden rounded-full bg-border">
                <span
                    className={`block h-full rounded-full ${scheme.behind > 0 ? 'bg-warning' : 'bg-success'}`}
                    style={{ width: `${share}%` }}
                />
            </span>
            <ul className="flex flex-col gap-2">
                {scheme.items.map((item) => (
                    <li
                        key={item.id}
                        className="flex items-center gap-2 text-[13px] leading-4"
                    >
                        <span
                            aria-hidden
                            className={`flex h-[14px] w-[14px] shrink-0 items-center justify-center rounded-[3px] text-[10px] text-white ${
                                item.taught_on
                                    ? 'bg-success'
                                    : item.id === nextId
                                      ? 'bg-warning'
                                      : 'border border-solid border-border'
                            }`}
                        >
                            {item.taught_on
                                ? '✓'
                                : item.id === nextId
                                  ? '!'
                                  : ''}
                        </span>
                        <span
                            className={`min-w-0 flex-1 truncate ${item.id === nextId ? 'font-semibold text-text' : 'text-text'}`}
                        >
                            {item.label}
                        </span>
                        <span className="shrink-0 text-[12px] text-text-muted">
                            {item.taught_on
                                ? dayMonth(item.taught_on, false)
                                : item.id === nextId
                                  ? t('Next')
                                  : item.week
                                    ? t('W:week', { week: item.week })
                                    : ''}
                        </span>
                    </li>
                ))}
            </ul>
            {scheme.status !== 'approved' && scheme.status !== 'closed' && (
                <p className="text-[12px] leading-[17px] text-text-muted">
                    {t(
                        'This scheme is not approved yet. Logged sub-topics are still ticked in it.',
                    )}
                </p>
            )}
        </div>
    );
}
