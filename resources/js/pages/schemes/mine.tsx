import { Head, Link, router } from '@inertiajs/react';
import { index as schemesIndex } from '@/actions/App/Http/Controllers/SchemeController';
import { show } from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { dayMonth } from '../../components/fees/ui';
import { StatusPill } from '../../components/schemes/ui';
import {
    capsLabelClass,
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { TableEmptyState } from '../../components/table/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface Row {
    id: string;
    subject: string | null;
    class: string | null;
    status: string;
    weekly_periods: number;
    total: number;
    placed: number;
    taught: number;
    behind: boolean;
    submitted_at: string | null;
    approved_at: string | null;
}

interface MineProps {
    term: { label: string; week: number | null; weeks: number } | null;
    opening: {
        due_on: string;
        approval: string;
        closed: boolean;
        free_changes: boolean;
    } | null;
    schemes: Row[];
    toApprove: number;
}

/** Days from today to a date, never below zero. */
function daysUntil(date: string): number {
    const [year, month, day] = date.split('-').map(Number);
    const due = new Date(year, month - 1, day);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return Math.round((due.getTime() - today.getTime()) / 86_400_000);
}

const ACTIONS: Record<string, { label: string; solid: boolean }> = {
    not_started: { label: 'Begin', solid: false },
    draft: { label: 'Continue', solid: true },
    changes_requested: { label: 'Make changes', solid: true },
    submitted: { label: 'View', solid: false },
    approved: { label: 'Open', solid: false },
    closed: { label: 'View', solid: false },
};

const BAR: Record<string, string> = {
    draft: 'bg-warning',
    changes_requested: 'bg-warning',
    submitted: 'bg-science',
    approved: 'bg-success',
    closed: 'bg-text-muted',
};

function StatusLine({ row, dueOn }: { row: Row; dueOn: string }) {
    if (row.status === 'submitted' && row.submitted_at) {
        return t('submitted :date', {
            date: dayMonth(row.submitted_at, false),
        });
    }

    if (row.status === 'approved' && row.approved_at) {
        return t('approved :date', { date: dayMonth(row.approved_at, false) });
    }

    if (row.status === 'closed') {
        return t('closed with the term');
    }

    const left = daysUntil(dueOn);

    return left >= 0
        ? t('due :date · :days days left', {
              date: dayMonth(dueOn, false),
              days: left,
          })
        : t('was due :date · :days days late', {
              date: dayMonth(dueOn, false),
              days: -left,
          });
}

function Progress({ row }: { row: Row }) {
    const teaching = row.status === 'approved' || row.status === 'closed';
    const done = teaching ? row.taught : row.placed;
    const share = row.total === 0 ? 0 : Math.round((done / row.total) * 100);

    return (
        <span className="flex flex-col gap-[6px]">
            <span className="h-[5px] w-full max-w-[170px] overflow-hidden rounded-full bg-border">
                <span
                    className={`block h-full rounded-full ${BAR[row.status] ?? 'bg-border'}`}
                    style={{ width: `${share}%` }}
                />
            </span>
            <span className="text-[13px] leading-4 text-text-muted">
                {teaching
                    ? t(':done of :total taught · :state', {
                          done,
                          total: row.total,
                          state: row.behind ? t('behind') : t('on track'),
                      })
                    : t(':done of :total sub-topics placed', {
                          done,
                          total: row.total,
                      })}
            </span>
        </span>
    );
}

const STEPS = [
    {
        title: 'Start',
        text: 'From the syllabus, another of your schemes, a template, or blank',
    },
    {
        title: 'Plan the weeks',
        text: 'Add, move and remove sub-topics. It saves as you go',
    },
    {
        title: 'Submit',
        text: 'Your head of department approves or asks for changes',
    },
    {
        title: 'Teach and tick',
        text: 'Tick each sub-topic once it is taught',
    },
];

function MySchemes({ term, opening, schemes, toApprove }: MineProps) {
    const approvalLink = toApprove > 0 && (
        <Link
            href={schemesIndex.url({ query: { state: 'to_approve' } })}
            className="flex items-center justify-between rounded-lg border border-solid border-science bg-science-tint px-4 py-3 text-[14px] text-text hover:underline"
        >
            {t(
                ':count schemes in your department are waiting for your approval.',
                { count: toApprove },
            )}
            <span aria-hidden>→</span>
        </Link>
    );

    return (
        <div className="flex flex-col gap-5">
            <Head title={t('My schemes of work')} />
            <div className="flex min-w-0 flex-col gap-[6px]">
                {term && (
                    <p className="font-mono text-[12px] tracking-[0.06em] text-text-muted uppercase">
                        {t('Scheme of work · :term', { term: t(term.label) })}
                    </p>
                )}
                <h1 className="font-display text-[28px] leading-8 font-extrabold tracking-[-0.02em] text-text sm:text-[40px] sm:leading-[44px]">
                    {t('My schemes of work')}
                </h1>
                {opening && (
                    <p className="text-[13px] leading-[19px] text-text-muted sm:text-[14px]">
                        {opening.closed
                            ? t(
                                  'The term’s schemes are closed. You can still read them.',
                              )
                            : t(
                                  'One for each subject and class you teach this term. Plan them before :date, then tick what you teach.',
                                  { date: dayMonth(opening.due_on, false) },
                              )}
                    </p>
                )}
            </div>

            {approvalLink}

            <div className="flex flex-col gap-6 xl:flex-row xl:items-start">
                <div className="flex min-w-0 flex-1 flex-col gap-3">
                    <div className="overflow-x-auto rounded-xl border border-solid border-border">
                        <div className="flex min-w-[720px] flex-col">
                            <div
                                className={`flex h-[38px] items-center gap-4 border-b border-solid border-border bg-surface px-4 ${capsLabelClass}`}
                            >
                                <span className="min-w-0 flex-1">
                                    {t('Subject · class')}
                                </span>
                                <span className="w-[190px] shrink-0">
                                    {t('Status')}
                                </span>
                                <span className="w-[200px] shrink-0">
                                    {t('Progress')}
                                </span>
                                <span className="w-[120px] shrink-0 text-right">
                                    {t('Action')}
                                </span>
                            </div>
                            {schemes.length === 0 && (
                                <TableEmptyState
                                    title={
                                        !term
                                            ? t('No term is running')
                                            : !opening
                                              ? t('Schemes are not open yet')
                                              : t('Nothing to plan')
                                    }
                                >
                                    {!term
                                        ? t(
                                              'Your schemes appear here once a term is running.',
                                          )
                                        : !opening
                                          ? t(
                                                'The school has not opened schemes for :term yet. You will find them here once it has.',
                                                { term: t(term.label) },
                                            )
                                          : t(
                                                'You have no class and subject to plan for this term.',
                                            )}
                                </TableEmptyState>
                            )}
                            {opening &&
                                schemes.map((row) => {
                                    const action =
                                        ACTIONS[row.status] ?? ACTIONS.draft;
                                    const href = show.url(row.id);

                                    return (
                                        <div
                                            key={row.id}
                                            role="link"
                                            tabIndex={0}
                                            onClick={() => router.visit(href)}
                                            onKeyDown={(event) => {
                                                if (event.key === 'Enter') {
                                                    router.visit(href);
                                                }
                                            }}
                                            className="flex min-h-[72px] cursor-pointer items-center gap-4 border-b border-solid border-border px-4 py-3 last:border-b-0 hover:bg-surface focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary"
                                        >
                                            <span className="flex min-w-0 flex-1 flex-col gap-[2px]">
                                                <span className="text-[14px] leading-[18px] font-medium text-text">
                                                    {row.subject} · {row.class}
                                                </span>
                                                <span className="text-[13px] leading-4 text-text-muted">
                                                    {t(
                                                        ':count periods a week',
                                                        {
                                                            count: row.weekly_periods,
                                                        },
                                                    )}
                                                </span>
                                            </span>
                                            <span className="flex w-[190px] shrink-0 flex-col gap-[6px]">
                                                <StatusPill
                                                    status={row.status}
                                                />
                                                <span className="text-[12px] leading-4 text-text-muted">
                                                    <StatusLine
                                                        row={row}
                                                        dueOn={opening.due_on}
                                                    />
                                                </span>
                                            </span>
                                            <span className="w-[200px] shrink-0">
                                                <Progress row={row} />
                                            </span>
                                            <span className="flex w-[120px] shrink-0 justify-end">
                                                <Link
                                                    href={href}
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                    className={
                                                        action.solid
                                                            ? solidButtonClass
                                                            : outlineButtonClass
                                                    }
                                                >
                                                    {t(action.label)}
                                                </Link>
                                            </span>
                                        </div>
                                    );
                                })}
                        </div>
                    </div>
                    {schemes.length > 0 && (
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {t(
                                'The school opens your schemes from the syllabus. Each row opens its own scheme.',
                            )}
                        </p>
                    )}
                </div>

                <aside className="flex shrink-0 flex-col gap-3 rounded-xl border border-solid border-border p-4 xl:w-[340px]">
                    <span className={capsLabelClass}>
                        {t('How a scheme goes')}
                    </span>
                    <ol className="flex flex-col gap-3">
                        {STEPS.filter(
                            (step) =>
                                step.title !== 'Submit' ||
                                opening?.approval !== 'none',
                        ).map((step, position) => (
                            <li key={step.title} className="flex gap-3">
                                <span className="flex h-[22px] w-[22px] shrink-0 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-white">
                                    {position + 1}
                                </span>
                                <span className="flex flex-col gap-[2px]">
                                    <span className="text-[14px] leading-5 font-semibold text-text">
                                        {t(step.title)}
                                    </span>
                                    <span className="text-[12px] leading-[17px] text-text-muted">
                                        {t(step.text)}
                                    </span>
                                </span>
                            </li>
                        ))}
                    </ol>
                </aside>
            </div>
        </div>
    );
}

export default withAppShell(MySchemes);
