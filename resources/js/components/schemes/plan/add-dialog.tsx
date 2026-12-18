import { useEffect, useRef, useState } from 'react';
import { itemLabel, weekDates, type Item, type Week } from '../ui';
import {
    ErrorText,
    fieldInputClass,
    fieldLabelClass,
    outlineButtonClass,
    solidButtonClass,
} from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { periodsIn, type PlanActions } from './model';

/**
 * Add sub-topics to one week: tick those from the syllabus that are
 * not placed yet, or write one of your own. The footer shows how full
 * the week will be before anything is saved.
 */
export function AddDialog({
    week,
    weeks,
    items,
    weekly,
    actions,
    onClose,
}: {
    week: Week;
    weeks: Week[];
    items: Item[];
    weekly: number;
    actions: PlanActions;
    onClose: () => void;
}) {
    const waiting = items.filter((item) => item.week === null);
    const [tab, setTab] = useState<'syllabus' | 'own'>(
        waiting.length > 0 ? 'syllabus' : 'own',
    );
    const [picked, setPicked] = useState<string[]>([]);
    const [own, setOwn] = useState({
        topic: '',
        name: '',
        periods: 1,
        week: week.week,
    });
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);
    const dialog = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        document.addEventListener('keydown', escape);
        dialog.current?.querySelector<HTMLElement>('input, button')?.focus();

        return () => document.removeEventListener('keydown', escape);
    }, [onClose]);

    const used = periodsIn(items, week.week);
    const adding =
        tab === 'syllabus'
            ? waiting
                  .filter((item) => picked.includes(item.id))
                  .reduce((sum, item) => sum + item.periods, 0)
            : own.week === week.week
              ? own.periods
              : 0;
    const after = used + adding;
    const over = weekly > 0 && after > weekly;
    const topics = [...new Set(waiting.map((item) => item.topic))];
    const knownTopics = [...new Set(items.map((item) => item.topic))];

    function save() {
        setBusy(true);
        const done = () => {
            setBusy(false);
            onClose();
        };
        const failed = (failures: Record<string, string>) => {
            setBusy(false);
            setErrors(failures);
        };

        if (tab === 'syllabus') {
            actions.fill(week.week, picked, done, failed);

            return;
        }

        actions.add(
            {
                topic: own.topic,
                name: own.name.trim() === '' ? null : own.name,
                periods: own.periods,
                week: own.week,
            },
            done,
            failed,
        );
    }

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Add to week :week', { week: week.week })}
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                ref={dialog}
                className="flex max-h-[90vh] w-full max-w-[560px] flex-col overflow-hidden rounded-lg bg-white"
            >
                <div className="flex flex-col gap-1 px-6 pt-6 pb-4">
                    <h2 className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text">
                        {t('Add to week :week', { week: week.week })}
                    </h2>
                    <p className="text-[13px] text-text-muted">
                        {weekDates(week)}
                        {weekly > 0 &&
                            ` · ${t(':used of :weekly periods planned', { used, weekly })}`}
                        {week.free && ` · ${week.free}`}
                    </p>
                </div>
                <div
                    role="tablist"
                    className="flex gap-1 border-b border-solid border-border px-6"
                >
                    {(
                        [
                            ['syllabus', t('From the syllabus')],
                            ['own', t('My own sub-topic')],
                        ] as const
                    ).map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            role="tab"
                            aria-selected={tab === key}
                            onClick={() => setTab(key)}
                            className={`-mb-px border-b-2 border-solid px-3 py-2 text-[13px] font-medium ${
                                tab === key
                                    ? 'border-primary text-primary'
                                    : 'border-transparent text-text-muted hover:text-text'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                <div className="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto px-6 py-4">
                    {tab === 'syllabus' &&
                        (waiting.length === 0 ? (
                            <p className="rounded-md bg-surface p-4 text-[13px] text-text-muted">
                                {t(
                                    'Every syllabus sub-topic is already in a week. Move one from its week, or add one of your own.',
                                )}
                            </p>
                        ) : (
                            topics.map((topic) => (
                                <fieldset
                                    key={topic}
                                    className="flex flex-col gap-2"
                                >
                                    <legend className="pb-2 text-[14px] font-semibold text-text">
                                        {topic}
                                    </legend>
                                    {waiting
                                        .filter((item) => item.topic === topic)
                                        .map((item) => (
                                            <label
                                                key={item.id}
                                                className={`flex cursor-pointer items-center gap-3 rounded-md border border-solid px-3 py-2 ${
                                                    picked.includes(item.id)
                                                        ? 'border-primary bg-primary-tint'
                                                        : 'border-border hover:bg-surface'
                                                }`}
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={picked.includes(
                                                        item.id,
                                                    )}
                                                    onChange={() =>
                                                        setPicked(
                                                            picked.includes(
                                                                item.id,
                                                            )
                                                                ? picked.filter(
                                                                      (id) =>
                                                                          id !==
                                                                          item.id,
                                                                  )
                                                                : [
                                                                      ...picked,
                                                                      item.id,
                                                                  ],
                                                        )
                                                    }
                                                    className="h-4 w-4 accent-primary"
                                                />
                                                <span className="min-w-0 flex-1 text-[13px] text-text">
                                                    {itemLabel(item)}
                                                    {item.added && (
                                                        <span className="text-science">
                                                            {' '}
                                                            · {t('yours')}
                                                        </span>
                                                    )}
                                                </span>
                                                <span className="font-mono text-[12px] text-text-muted">
                                                    {t(
                                                        item.periods === 1
                                                            ? ':count period'
                                                            : ':count periods',
                                                        {
                                                            count: item.periods,
                                                        },
                                                    )}
                                                </span>
                                            </label>
                                        ))}
                                </fieldset>
                            ))
                        ))}

                    {tab === 'own' && (
                        <div className="flex flex-col gap-4">
                            <p className="text-[13px] leading-[19px] text-text-muted">
                                {t(
                                    'For something the syllabus does not have: revision, past questions, a project. It shows as “Added by you” and the approver sees it.',
                                )}
                            </p>
                            <label className="flex flex-col gap-[6px]">
                                <span className={fieldLabelClass}>
                                    {t('Sub-topic')}
                                </span>
                                <input
                                    value={own.name}
                                    onChange={(event) =>
                                        setOwn({
                                            ...own,
                                            name: event.target.value,
                                        })
                                    }
                                    placeholder={t(
                                        'e.g. Past GCE questions on differentiation',
                                    )}
                                    className={fieldInputClass}
                                />
                            </label>
                            <label className="flex flex-col gap-[6px]">
                                <span className={fieldLabelClass}>
                                    {t('Under the topic')}
                                </span>
                                <input
                                    list="scheme-topics"
                                    value={own.topic}
                                    onChange={(event) =>
                                        setOwn({
                                            ...own,
                                            topic: event.target.value,
                                        })
                                    }
                                    placeholder={t(
                                        'Pick one or write a new one',
                                    )}
                                    className={fieldInputClass}
                                />
                                <datalist id="scheme-topics">
                                    {knownTopics.map((topic) => (
                                        <option key={topic} value={topic} />
                                    ))}
                                </datalist>
                                <ErrorText message={errors.topic} />
                            </label>
                            <div className="flex flex-wrap gap-4">
                                <label className="flex w-[120px] flex-col gap-[6px]">
                                    <span className={fieldLabelClass}>
                                        {t('Periods')}
                                    </span>
                                    <input
                                        type="number"
                                        min={1}
                                        max={30}
                                        value={own.periods}
                                        onChange={(event) =>
                                            setOwn({
                                                ...own,
                                                periods: Math.max(
                                                    1,
                                                    Math.min(
                                                        30,
                                                        Number(
                                                            event.target.value,
                                                        ) || 1,
                                                    ),
                                                ),
                                            })
                                        }
                                        className={fieldInputClass}
                                    />
                                    <ErrorText message={errors.periods} />
                                </label>
                                <label className="flex min-w-[200px] flex-1 flex-col gap-[6px]">
                                    <span className={fieldLabelClass}>
                                        {t('Week')}
                                    </span>
                                    <select
                                        value={own.week}
                                        onChange={(event) =>
                                            setOwn({
                                                ...own,
                                                week: Number(
                                                    event.target.value,
                                                ),
                                            })
                                        }
                                        className={fieldInputClass}
                                    >
                                        {weeks.map((option) => (
                                            <option
                                                key={option.week}
                                                value={option.week}
                                            >
                                                {t('Week :week', {
                                                    week: option.week,
                                                })}{' '}
                                                · {weekDates(option)}
                                                {option.free
                                                    ? ` · ${option.free}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            </div>
                        </div>
                    )}
                    <ErrorText message={errors.items ?? errors.week} />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-solid border-border bg-surface px-6 py-4">
                    <span
                        className={`text-[13px] ${over ? 'text-warning-text' : 'text-text-muted'}`}
                    >
                        {weekly > 0
                            ? over
                                ? t(
                                      'Week :week will have :after of :weekly periods: :extra more than it has.',
                                      {
                                          week: week.week,
                                          after,
                                          weekly,
                                          extra: after - weekly,
                                      },
                                  )
                                : t(
                                      'Week :week will have :after of :weekly periods.',
                                      { week: week.week, after, weekly },
                                  )
                            : null}
                    </span>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className={outlineButtonClass}
                        >
                            {t('Cancel')}
                        </button>
                        <button
                            type="button"
                            disabled={
                                busy ||
                                (tab === 'syllabus'
                                    ? picked.length === 0
                                    : own.topic.trim() === '')
                            }
                            onClick={save}
                            className={solidButtonClass}
                        >
                            {tab === 'syllabus'
                                ? t('Add :count to week :week', {
                                      count: picked.length,
                                      week: week.week,
                                  })
                                : t('Add to week :week', { week: own.week })}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
