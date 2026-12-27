import { Head, Link, router } from '@inertiajs/react';
import { teachingLog } from '@/routes';
import { useCallback, useEffect, useMemo, useState } from 'react';
import {
    index,
    withdraw,
} from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { dayMonth } from '../../components/fees/ui';
import { AddDialog } from '../../components/schemes/plan/add-dialog';
import {
    planActions,
    type HistoryEvent,
    type PlanScheme,
    type Undo,
} from '../../components/schemes/plan/model';
import {
    Checks,
    History,
    NotPlaced,
    type Check,
} from '../../components/schemes/plan/side';
import {
    StartScheme,
    type CopySource,
} from '../../components/schemes/plan/start';
import { SubmitDialog } from '../../components/schemes/plan/submit-dialog';
import {
    WeekTable,
    type PlanMode,
} from '../../components/schemes/plan/week-table';
import {
    StatusPill,
    itemLabel,
    type Item,
    type Week,
} from '../../components/schemes/ui';
import PageHeader from '../../components/shell/page-header';
import {
    ErrorText,
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface PlanProps {
    term: { label: string; week: number | null; weeks: number } | null;
    opening: {
        due_on: string;
        approval: string;
        closed: boolean;
        free_changes: boolean;
    } | null;
    scheme: PlanScheme;
    weeks: Week[];
    items: Item[];
    syllabus: number;
    copyFrom: CopySource[];
    history: HistoryEvent[];
}

/** The level a class belongs to, "Form 5" from "Form 5 A", for the start page. */
function levelOf(className: string | null): string | null {
    return className?.replace(/\s+[A-Z]$/, '') ?? null;
}

function SchemePlan({
    term,
    opening,
    scheme,
    weeks,
    items,
    syllabus,
    copyFrom,
    history,
}: PlanProps) {
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [adding, setAdding] = useState<Week | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [changing, setChanging] = useState(false);
    const [dragging, setDragging] = useState<string | null>(null);
    const [undo, setUndo] = useState<Undo | null>(null);
    const actions = useMemo(
        () => planActions(scheme.id, setErrors),
        [scheme.id],
    );
    const closeAdding = useCallback(() => setAdding(null), []);
    const closeSubmitting = useCallback(() => setSubmitting(false), []);

    useEffect(() => {
        if (!undo) {
            return;
        }

        const timer = window.setTimeout(() => setUndo(null), 8000);

        return () => window.clearTimeout(timer);
    }, [undo]);

    const title = `${scheme.subject} · ${scheme.class}`;
    const closed = scheme.status === 'closed' || opening?.closed === true;
    const approval = opening?.approval ?? 'head_of_department';
    const mode: PlanMode = closed
        ? 'read'
        : scheme.status === 'submitted'
          ? 'read'
          : scheme.status === 'approved' && !changing
            ? 'teach'
            : 'plan';
    const weekly = scheme.weekly_periods;
    const freeWeeks = new Set(
        weeks.filter((week) => week.free).map((week) => week.week),
    );
    const unplaced = items.filter((item) => item.week === null);
    const overfull = weeks.filter(
        (week) =>
            weekly > 0 &&
            items
                .filter((item) => item.week === week.week)
                .reduce((sum, item) => sum + item.periods, 0) > weekly,
    );
    const inFree = items.filter(
        (item) => item.week !== null && freeWeeks.has(item.week),
    );
    const checks: Check[] = [
        {
            ok: unplaced.length === 0,
            text:
                unplaced.length === 0
                    ? t('All :total sub-topics are placed.', {
                          total: items.length,
                      })
                    : t(
                          ':placed of :total sub-topics are placed. :left left.',
                          {
                              placed: items.length - unplaced.length,
                              total: items.length,
                              left: unplaced.length,
                          },
                      ),
        },
        {
            ok: overfull.length === 0,
            text:
                overfull.length === 0
                    ? t('No week has more periods than the timetable gives.')
                    : t(
                          'Weeks :weeks have more periods than the timetable gives.',
                          {
                              weeks: overfull
                                  .map((week) => week.week)
                                  .join(', '),
                          },
                      ),
        },
        {
            ok: inFree.length === 0,
            text:
                inFree.length === 0
                    ? t('Test and exam weeks are free of new topics.')
                    : t(':count sub-topics are in a test or exam week.', {
                          count: inFree.length,
                      }),
        },
    ];
    const lastRequest = [...history]
        .reverse()
        .find((event) => event.action === 'changes_requested');
    const lastSubmit = [...history]
        .reverse()
        .find((event) => event.action === 'submitted');

    function move(item: Item, week: number | null) {
        const from = item.week;
        actions.place(item, week);
        setUndo({
            message:
                week === null
                    ? t('“:label” is back in “Not placed”.', {
                          label: itemLabel(item),
                      })
                    : t('“:label” moved to week :week.', {
                          label: itemLabel(item),
                          week,
                      }),
            run: () => actions.place({ ...item, week }, from),
        });
    }

    function removeItem(item: Item) {
        actions.remove(item);
        setUndo(
            item.added
                ? {
                      message: t('“:label” deleted.', {
                          label: itemLabel(item),
                      }),
                      run: () =>
                          actions.add({
                              topic: item.topic,
                              name: item.name,
                              periods: item.periods,
                              week: item.week,
                          }),
                  }
                : {
                      message: t(
                          '“:label” taken out of week :week. It is back in “Not placed”.',
                          { label: itemLabel(item), week: item.week ?? '' },
                      ),
                      run: () =>
                          actions.place({ ...item, week: null }, item.week),
                  },
        );
    }

    const editableStatus = ['draft', 'changes_requested'].includes(
        scheme.status,
    );

    const headerAction = closed ? null : scheme.status ===
      'not_started' ? null : scheme.status === 'submitted' ? (
        <button
            type="button"
            onClick={() =>
                router.post(
                    withdraw.url(scheme.id),
                    {},
                    { preserveScroll: true, onError: setErrors },
                )
            }
            className={outlineButtonClass}
        >
            {t('Take it back to edit')}
        </button>
    ) : scheme.status === 'approved' ? (
        <>
            <button
                type="button"
                onClick={() => setChanging(!changing)}
                className={outlineButtonClass}
            >
                {changing ? t('Back to ticking') : t('Ask for a change')}
            </button>
            {!changing && (
                <Link href={teachingLog.url()} className={solidButtonClass}>
                    {t('Log today’s lesson')} <span aria-hidden>→</span>
                </Link>
            )}
        </>
    ) : editableStatus ? (
        <>
            <span className="text-[12px] text-text-muted">
                {t('Saved as you go')}
            </span>
            <button
                type="button"
                onClick={() => setSubmitting(true)}
                className={solidButtonClass}
            >
                {approval === 'none'
                    ? t('Submit')
                    : scheme.status === 'changes_requested'
                      ? t('Submit again')
                      : t('Submit for approval')}
            </button>
        </>
    ) : null;

    return (
        <div className="flex flex-col gap-5">
            <Head title={title} />
            <PageHeader
                root={{ label: t('My schemes of work'), href: index.url() }}
                title={title}
                badge={<StatusPill status={scheme.status} />}
                tag={
                    term
                        ? t('Scheme of work · :term', { term: t(term.label) })
                        : undefined
                }
                meta={
                    opening && !closed
                        ? t('due :date', {
                              date: dayMonth(opening.due_on, false),
                          })
                        : undefined
                }
                sub={
                    scheme.status === 'not_started'
                        ? t(
                              'Not started yet. Choose how to begin: you can change everything afterwards.',
                          )
                        : mode === 'teach'
                          ? t(
                                'Tick each sub-topic once it is taught. :weeks weeks · :periods periods a week.',
                                {
                                    weeks: weeks.length,
                                    periods: weekly,
                                },
                            )
                          : t(
                                'Place each sub-topic in the week you will teach it. :weeks weeks · :periods periods a week.',
                                {
                                    weeks: weeks.length,
                                    periods: weekly,
                                },
                            )
                }
                action={headerAction}
            />

            {scheme.status === 'not_started' && !closed ? (
                <StartScheme
                    schemeId={scheme.id}
                    level={levelOf(scheme.class)}
                    syllabus={syllabus}
                    copyFrom={copyFrom}
                />
            ) : (
                <>
                    {scheme.status === 'changes_requested' && lastRequest && (
                        <div className="flex flex-col gap-1 rounded-lg border border-solid border-warning bg-warning-tint px-4 py-3 text-[14px]">
                            <p className="text-[12px] font-semibold text-warning-text">
                                {t('Changes asked for')}
                                {lastRequest.by &&
                                    ` · ${lastRequest.by}`} ·{' '}
                                {dayMonth(lastRequest.on, false)}
                            </p>
                            {lastRequest.note && (
                                <p className="text-text">
                                    “{lastRequest.note}”
                                </p>
                            )}
                            <p className="text-[12px] text-text-muted">
                                {t(
                                    'Make the changes below, then submit again.',
                                )}
                            </p>
                        </div>
                    )}
                    {scheme.status === 'submitted' && (
                        <div className="flex flex-col gap-1 rounded-lg bg-science-tint px-4 py-3 text-[14px] text-text">
                            <p>
                                {t(
                                    'Waiting for approval since :date. The plan is read-only until it is decided; take it back if you need to change something.',
                                    {
                                        date: dayMonth(
                                            scheme.submitted_at ??
                                                lastSubmit?.on ??
                                                null,
                                            false,
                                        ),
                                    },
                                )}
                            </p>
                            {lastSubmit?.note && (
                                <p className="text-[13px] text-text-muted">
                                    {t('Your note')}: “{lastSubmit.note}”
                                </p>
                            )}
                        </div>
                    )}
                    {changing && (
                        <p className="rounded-lg bg-warning-tint px-4 py-3 text-[13px] leading-[19px] text-text">
                            {opening?.free_changes
                                ? t(
                                      'Change what you need. This term the approved plan can change without approval.',
                                  )
                                : t(
                                      'Your first change makes the scheme a draft again, and you submit it for approval. What is already ticked stays ticked.',
                                  )}
                        </p>
                    )}
                    <ErrorText
                        message={
                            errors.scheme ??
                            errors.item ??
                            errors.week ??
                            errors.items ??
                            errors.periods
                        }
                    />

                    <div className="flex flex-col gap-6 xl:flex-row xl:items-start">
                        <div className="min-w-0 flex-1">
                            <WeekTable
                                weeks={weeks}
                                items={items}
                                weekly={weekly}
                                currentWeek={term?.week ?? null}
                                mode={mode}
                                dragging={dragging}
                                actions={actions}
                                onAdd={setAdding}
                                onRemove={removeItem}
                                onMove={move}
                                onDragStart={(item) => setDragging(item.id)}
                                onDragEnd={() => setDragging(null)}
                            />
                        </div>

                        <aside className="flex shrink-0 flex-col gap-4 xl:sticky xl:top-4 xl:w-[330px]">
                            {(mode === 'plan' || unplaced.length > 0) && (
                                <NotPlaced
                                    items={items}
                                    weeks={weeks}
                                    weekly={weekly}
                                    editable={mode === 'plan'}
                                    dragging={dragging}
                                    actions={actions}
                                    onDragStart={(item) => setDragging(item.id)}
                                    onDragEnd={() => setDragging(null)}
                                />
                            )}
                            {mode === 'plan' && (
                                <Checks checks={checks} approval={approval} />
                            )}
                            {mode === 'teach' && (
                                <div className="flex flex-col gap-2 rounded-lg border border-solid border-border p-4">
                                    <span className="text-[14px] font-semibold text-text">
                                        {t('Progress')}
                                    </span>
                                    <p className="text-[13px] leading-[19px] text-text">
                                        {t(
                                            ':taught of :total sub-topics taught.',
                                            {
                                                taught: items.filter(
                                                    (item) => item.taught_on,
                                                ).length,
                                                total: items.length,
                                            },
                                        )}
                                    </p>
                                    <p className="text-[12px] text-text-muted">
                                        {t(
                                            'Approved :date. A change to the plan needs approval again.',
                                            {
                                                date: dayMonth(
                                                    scheme.approved_at,
                                                    false,
                                                ),
                                            },
                                        )}
                                    </p>
                                </div>
                            )}
                            <History events={history} />
                        </aside>
                    </div>
                </>
            )}

            {adding && (
                <AddDialog
                    week={adding}
                    weeks={weeks}
                    items={items}
                    weekly={weekly}
                    actions={actions}
                    onClose={closeAdding}
                />
            )}
            {submitting && (
                <SubmitDialog
                    schemeId={scheme.id}
                    title={title}
                    checks={checks}
                    approval={approval}
                    again={scheme.status === 'changes_requested'}
                    onClose={closeSubmitting}
                />
            )}
            {undo && (
                <div
                    role="status"
                    className="fixed bottom-6 left-1/2 z-40 flex max-w-[calc(100vw-32px)] -translate-x-1/2 items-center gap-4 rounded-lg bg-text px-4 py-3 text-[13px] text-white shadow-lg"
                >
                    <span>{undo.message}</span>
                    <button
                        type="button"
                        onClick={() => {
                            undo.run();
                            setUndo(null);
                        }}
                        className="font-semibold text-primary-tint underline"
                    >
                        {t('Undo')}
                    </button>
                </div>
            )}
        </div>
    );
}

export default withAppShell(SchemePlan);
