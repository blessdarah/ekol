import { useState, type DragEvent } from 'react';
import { capsLabelClass } from '../../structure/ui';
import { itemLabel, weekDates, type Item, type Week } from '../ui';
import { t } from '../../../lib/i18n';
import { ItemMenu } from './item-menu';
import { periodsIn, type PlanActions } from './model';

export type PlanMode = 'plan' | 'teach' | 'read';

/**
 * The term week by week. While planning, every sub-topic can be
 * dragged by its handle to another week or opened for its menu, and
 * each week has “+ Add”. Once approved, each one is ticked as taught.
 */
export function WeekTable({
    weeks,
    items,
    weekly,
    currentWeek,
    mode,
    dragging,
    actions,
    onAdd,
    onRemove,
    onMove,
    onDragStart,
    onDragEnd,
}: {
    weeks: Week[];
    items: Item[];
    weekly: number;
    currentWeek: number | null;
    mode: PlanMode;
    dragging: string | null;
    actions: PlanActions;
    onAdd: (week: Week) => void;
    onRemove: (item: Item) => void;
    onMove: (item: Item, week: number | null) => void;
    onDragStart: (item: Item) => void;
    onDragEnd: () => void;
}) {
    const [menu, setMenu] = useState<string | null>(null);
    const [over, setOver] = useState<number | null>(null);
    const planning = mode === 'plan';
    const dragged = items.find((item) => item.id === dragging) ?? null;

    function drop(event: DragEvent, week: number) {
        event.preventDefault();
        setOver(null);
        const item = items.find(
            (candidate) =>
                candidate.id === event.dataTransfer.getData('text/plain'),
        );

        if (item && item.week !== week) {
            onMove(item, week);
        }
    }

    return (
        <div className="overflow-x-auto rounded-lg border border-solid border-border">
            <div className="flex min-w-[680px] flex-col">
                <div
                    className={`flex h-9 items-center gap-4 border-b border-solid border-border bg-surface px-4 ${capsLabelClass}`}
                >
                    <span className="w-10 shrink-0">{t('Week')}</span>
                    <span className="w-[100px] shrink-0">{t('Dates')}</span>
                    <span className="flex-1">{t('Topic and sub-topics')}</span>
                    <span className="w-[64px] shrink-0 text-right">
                        {t('Periods')}
                    </span>
                </div>
                {weeks.map((week) => {
                    const rows = items.filter(
                        (item) => item.week === week.week,
                    );
                    const used = periodsIn(items, week.week);
                    const target =
                        over === week.week &&
                        dragged &&
                        dragged.week !== week.week;
                    const after = target
                        ? used + (dragged?.periods ?? 0)
                        : used;
                    const overfull = weekly > 0 && after > weekly;
                    const current = currentWeek === week.week;

                    return (
                        <div
                            key={week.week}
                            onDragOver={(event) => {
                                if (planning && dragging) {
                                    event.preventDefault();
                                    event.dataTransfer.dropEffect = 'move';
                                    setOver(week.week);
                                }
                            }}
                            onDragLeave={(event) => {
                                if (
                                    !(event.relatedTarget instanceof Node) ||
                                    !event.currentTarget.contains(
                                        event.relatedTarget,
                                    )
                                ) {
                                    setOver(null);
                                }
                            }}
                            onDrop={(event) => drop(event, week.week)}
                            className={`group flex items-start gap-4 border-b border-solid border-border px-4 py-3 last:border-b-0 ${
                                target
                                    ? overfull
                                        ? 'bg-warning-tint ring-2 ring-warning ring-inset'
                                        : 'bg-primary-tint ring-2 ring-primary ring-inset'
                                    : overfull
                                      ? 'bg-warning-tint'
                                      : week.free
                                        ? 'bg-surface'
                                        : current
                                          ? 'bg-primary-tint/40'
                                          : ''
                            }`}
                        >
                            <span className="w-10 shrink-0 font-mono text-[12px] leading-6 text-text-muted">
                                W{week.week}
                            </span>
                            <span className="w-[100px] shrink-0 text-[13px] leading-6 text-text-muted">
                                {weekDates(week)}
                                {current && (
                                    <span className="block text-[11px] text-primary">
                                        {t('this week')}
                                    </span>
                                )}
                            </span>
                            <div className="flex min-w-0 flex-1 flex-col gap-2">
                                {week.free && rows.length === 0 && (
                                    <span className="text-[13px] leading-6 text-text-muted">
                                        {t(':name · kept free of new topics', {
                                            name: week.free,
                                        })}
                                    </span>
                                )}
                                {[
                                    ...new Set(rows.map((item) => item.topic)),
                                ].map((topic) => (
                                    <div
                                        key={topic}
                                        className="flex flex-col gap-1"
                                    >
                                        <span className="text-[14px] leading-5 font-semibold text-text">
                                            {topic}
                                        </span>
                                        <div className="flex flex-wrap gap-2">
                                            {rows
                                                .filter(
                                                    (item) =>
                                                        item.topic === topic,
                                                )
                                                .map((item) => {
                                                    const at =
                                                        rows.indexOf(item);

                                                    return mode === 'teach' ? (
                                                        <label
                                                            key={item.id}
                                                            className={`flex cursor-pointer items-center gap-2 rounded-md px-2 py-1 text-[12px] ${
                                                                item.taught_on
                                                                    ? 'bg-success-tint text-success'
                                                                    : 'border border-solid border-border bg-white text-text'
                                                            }`}
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                checked={
                                                                    item.taught_on !==
                                                                    null
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    actions.tick(
                                                                        item,
                                                                        event
                                                                            .target
                                                                            .checked,
                                                                    )
                                                                }
                                                                className="h-3 w-3 accent-primary"
                                                            />
                                                            {itemLabel(item)}
                                                        </label>
                                                    ) : (
                                                        <span
                                                            key={item.id}
                                                            className="relative"
                                                        >
                                                            <button
                                                                type="button"
                                                                disabled={
                                                                    !planning
                                                                }
                                                                draggable={
                                                                    planning &&
                                                                    !item.taught_on
                                                                }
                                                                aria-haspopup="menu"
                                                                aria-expanded={
                                                                    menu ===
                                                                    item.id
                                                                }
                                                                onDragStart={(
                                                                    event,
                                                                ) => {
                                                                    setMenu(
                                                                        null,
                                                                    );
                                                                    event.dataTransfer.setData(
                                                                        'text/plain',
                                                                        item.id,
                                                                    );
                                                                    event.dataTransfer.effectAllowed =
                                                                        'move';
                                                                    onDragStart(
                                                                        item,
                                                                    );
                                                                }}
                                                                onDragEnd={() => {
                                                                    setOver(
                                                                        null,
                                                                    );
                                                                    onDragEnd();
                                                                }}
                                                                onClick={() =>
                                                                    setMenu(
                                                                        menu ===
                                                                            item.id
                                                                            ? null
                                                                            : item.id,
                                                                    )
                                                                }
                                                                className={`flex items-center gap-[6px] rounded-md px-2 py-1 text-left text-[12px] ${
                                                                    menu ===
                                                                    item.id
                                                                        ? 'bg-primary text-white'
                                                                        : item.taught_on
                                                                          ? 'bg-success-tint text-success'
                                                                          : item.added
                                                                            ? 'bg-science-tint text-science'
                                                                            : 'bg-primary-tint text-primary'
                                                                } ${planning && !item.taught_on ? 'cursor-grab' : 'cursor-default'} ${dragging === item.id ? 'opacity-40' : ''}`}
                                                            >
                                                                {planning && (
                                                                    <span
                                                                        aria-hidden
                                                                        className="opacity-60"
                                                                    >
                                                                        ⠿
                                                                    </span>
                                                                )}
                                                                {item.taught_on && (
                                                                    <span
                                                                        aria-hidden
                                                                    >
                                                                        ✓
                                                                    </span>
                                                                )}
                                                                {item.name ??
                                                                    t(
                                                                        'Whole topic',
                                                                    )}
                                                                {item.added &&
                                                                    ` · ${t('yours')}`}
                                                                {item.carried &&
                                                                    ` · ${t('from last term')}`}
                                                            </button>
                                                            {menu ===
                                                                item.id && (
                                                                <ItemMenu
                                                                    item={item}
                                                                    weeks={
                                                                        weeks
                                                                    }
                                                                    items={
                                                                        items
                                                                    }
                                                                    weekly={
                                                                        weekly
                                                                    }
                                                                    canMoveUp={
                                                                        at > 0
                                                                    }
                                                                    canMoveDown={
                                                                        at <
                                                                        rows.length -
                                                                            1
                                                                    }
                                                                    onMove={(
                                                                        next,
                                                                    ) => {
                                                                        setMenu(
                                                                            null,
                                                                        );
                                                                        onMove(
                                                                            item,
                                                                            next,
                                                                        );
                                                                    }}
                                                                    onPeriods={(
                                                                        periods,
                                                                    ) =>
                                                                        actions.periods(
                                                                            item,
                                                                            periods,
                                                                        )
                                                                    }
                                                                    onShift={(
                                                                        direction,
                                                                    ) =>
                                                                        actions.shift(
                                                                            item,
                                                                            direction,
                                                                        )
                                                                    }
                                                                    onRemove={() => {
                                                                        setMenu(
                                                                            null,
                                                                        );
                                                                        onRemove(
                                                                            item,
                                                                        );
                                                                    }}
                                                                    onClose={() =>
                                                                        setMenu(
                                                                            null,
                                                                        )
                                                                    }
                                                                />
                                                            )}
                                                        </span>
                                                    );
                                                })}
                                        </div>
                                    </div>
                                ))}
                                {overfull && (
                                    <span className="text-[12px] text-warning-text">
                                        {target
                                            ? t(
                                                  'Dropping it here makes :count periods more than the week has.',
                                                  { count: after - weekly },
                                              )
                                            : t(
                                                  ':count periods more than the week has. Move a sub-topic to a week with room.',
                                                  { count: after - weekly },
                                              )}
                                    </span>
                                )}
                                {planning && (
                                    <button
                                        type="button"
                                        onClick={() => onAdd(week)}
                                        className={`self-start text-[12px] font-medium text-primary hover:underline focus-visible:opacity-100 ${
                                            rows.length === 0
                                                ? ''
                                                : 'opacity-0 group-hover:opacity-100'
                                        }`}
                                    >
                                        {t('+ Add sub-topics')}
                                    </button>
                                )}
                            </div>
                            <span
                                className={`w-[64px] shrink-0 text-right font-mono text-[13px] leading-6 ${overfull ? 'text-warning-text' : 'text-text'}`}
                            >
                                {week.free && rows.length === 0
                                    ? '—'
                                    : weekly > 0
                                      ? `${after} / ${weekly}`
                                      : after}
                            </span>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
