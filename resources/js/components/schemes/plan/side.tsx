import { useState, type DragEvent } from 'react';
import { dayMonth } from '../../fees/ui';
import { capsLabelClass } from '../../structure/ui';
import { itemLabel, type Item, type Week } from '../ui';
import { t } from '../../../lib/i18n';
import { ItemMenu } from './item-menu';
import { HISTORY_ACTIONS, type HistoryEvent, type PlanActions } from './model';

export interface Check {
    ok: boolean;
    text: string;
}

/**
 * Sub-topics not in any week yet. Drag one onto a week, or pick it and
 * choose the week. Dropping a sub-topic here takes it out of its week.
 */
export function NotPlaced({
    items,
    weeks,
    weekly,
    editable,
    dragging,
    actions,
    onDragStart,
    onDragEnd,
}: {
    items: Item[];
    weeks: Week[];
    weekly: number;
    editable: boolean;
    dragging: string | null;
    actions: PlanActions;
    onDragStart: (item: Item) => void;
    onDragEnd: () => void;
}) {
    const waiting = items.filter((item) => item.week === null);
    const topics = [...new Set(waiting.map((item) => item.topic))];
    const [menu, setMenu] = useState<string | null>(null);
    const [over, setOver] = useState(false);
    const draggedFromWeek =
        dragging !== null &&
        items.find((item) => item.id === dragging)?.week !== null;

    function drop(event: DragEvent) {
        event.preventDefault();
        setOver(false);
        const item = items.find(
            (candidate) =>
                candidate.id === event.dataTransfer.getData('text/plain'),
        );

        if (item && item.week !== null) {
            actions.place(item, null);
        }
    }

    return (
        <div
            onDragOver={(event) => {
                if (draggedFromWeek) {
                    event.preventDefault();
                    setOver(true);
                }
            }}
            onDragLeave={() => setOver(false)}
            onDrop={drop}
            className={`flex flex-col gap-3 rounded-lg border border-solid p-4 ${
                over
                    ? 'border-primary bg-primary-tint'
                    : 'border-border bg-surface'
            }`}
        >
            <div className="flex items-center justify-between gap-2">
                <span className={capsLabelClass}>{t('Not placed')}</span>
                <span
                    className={`font-mono text-[12px] ${waiting.length > 0 ? 'text-warning-text' : 'text-success'}`}
                >
                    {t(':count left', { count: waiting.length })}
                </span>
            </div>
            {waiting.length === 0 && (
                <p className="text-[13px] text-text-muted">
                    {draggedFromWeek
                        ? t('Drop here to take it out of its week.')
                        : t('Everything is placed in a week.')}
                </p>
            )}
            {topics.map((topic) => (
                <div key={topic} className="flex flex-col gap-2">
                    <span className="text-[14px] font-semibold text-text">
                        {topic}
                    </span>
                    {waiting
                        .filter((item) => item.topic === topic)
                        .map((item) => (
                            <div key={item.id} className="relative">
                                <button
                                    type="button"
                                    draggable={editable}
                                    disabled={!editable}
                                    aria-haspopup="menu"
                                    aria-expanded={menu === item.id}
                                    onDragStart={(event) => {
                                        event.dataTransfer.setData(
                                            'text/plain',
                                            item.id,
                                        );
                                        event.dataTransfer.effectAllowed =
                                            'move';
                                        onDragStart(item);
                                    }}
                                    onDragEnd={onDragEnd}
                                    onClick={() =>
                                        setMenu(
                                            menu === item.id ? null : item.id,
                                        )
                                    }
                                    className={`flex w-full items-center gap-2 rounded-md border border-solid bg-white px-3 py-2 text-left ${
                                        item.added
                                            ? 'border-science/40'
                                            : 'border-border'
                                    } ${editable ? 'cursor-grab hover:border-primary' : ''}`}
                                >
                                    {editable && (
                                        <span
                                            aria-hidden
                                            className="text-[12px] text-text-muted"
                                        >
                                            ⠿
                                        </span>
                                    )}
                                    <span className="min-w-0 flex-1 text-[13px] text-text">
                                        {itemLabel(item)}
                                    </span>
                                    <span className="font-mono text-[11px] text-text-muted">
                                        {t(
                                            item.periods === 1
                                                ? ':count period'
                                                : ':count periods',
                                            { count: item.periods },
                                        )}
                                    </span>
                                </button>
                                {menu === item.id && (
                                    <ItemMenu
                                        item={item}
                                        weeks={weeks}
                                        items={items}
                                        weekly={weekly}
                                        canMoveUp={false}
                                        canMoveDown={false}
                                        onMove={(week) => {
                                            setMenu(null);
                                            actions.place(item, week);
                                        }}
                                        onPeriods={(periods) =>
                                            actions.periods(item, periods)
                                        }
                                        onShift={() => undefined}
                                        onRemove={() => {
                                            setMenu(null);
                                            actions.remove(item);
                                        }}
                                        onClose={() => setMenu(null)}
                                    />
                                )}
                            </div>
                        ))}
                </div>
            ))}
            {editable && (
                <p className="text-[12px] leading-[17px] text-text-muted">
                    {t(
                        'Drag a sub-topic onto a week, or pick it and choose the week. “+ Add” on a week also adds a sub-topic of your own.',
                    )}
                </p>
            )}
        </div>
    );
}

export function Checks({
    checks,
    approval,
}: {
    checks: Check[];
    approval: string;
}) {
    return (
        <div className="flex flex-col gap-2 rounded-lg border border-solid border-border p-4">
            <span className="text-[14px] font-semibold text-text">
                {t('Before you submit')}
            </span>
            <ul className="flex flex-col gap-2 text-[13px] leading-[19px] text-text">
                {checks.map((check) => (
                    <li key={check.text} className="flex gap-2">
                        <span
                            className={`mt-[6px] h-[7px] w-[7px] shrink-0 rounded-full ${check.ok ? 'bg-success' : 'bg-warning'}`}
                        />
                        {check.text}
                    </li>
                ))}
            </ul>
            {approval !== 'none' && (
                <p className="text-[12px] text-text-muted">
                    {t(
                        'You can submit with warnings. The approver sees them too.',
                    )}
                </p>
            )}
        </div>
    );
}

export function History({ events }: { events: HistoryEvent[] }) {
    return (
        <div className="flex flex-col gap-2 rounded-lg border border-dashed border-border p-4">
            <span className="text-[14px] font-semibold text-text">
                {t('History')}
            </span>
            {events.length === 0 && (
                <p className="text-[12px] text-text-muted">
                    {t('Nothing yet.')}
                </p>
            )}
            {[...events].reverse().map((event, position) => (
                <div
                    key={position}
                    className="flex flex-col text-[12px] leading-[17px] text-text-muted"
                >
                    <span>
                        {dayMonth(event.on, false)} ·{' '}
                        {t(HISTORY_ACTIONS[event.action] ?? event.action)}
                        {event.by && ` ${t('by :name', { name: event.by })}`}
                    </span>
                    {event.note &&
                        !['opened', 'started'].includes(event.action) && (
                            <span className="text-text">“{event.note}”</span>
                        )}
                </div>
            ))}
        </div>
    );
}
