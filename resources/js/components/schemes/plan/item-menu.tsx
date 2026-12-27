import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { itemLabel, type Item, type Week } from '../ui';
import { t } from '../../../lib/i18n';
import { weekLoad } from './model';

const rowClass =
    'flex h-9 w-full items-center justify-between gap-3 rounded-md px-3 text-left text-[13px] text-text hover:bg-surface focus-visible:bg-surface focus-visible:outline-none';

const LOAD_LABELS: Record<string, string> = {
    free: 'kept free',
    full: 'full',
    fits: 'fits',
    over: 'over',
};

/**
 * What can be done to one sub-topic in the plan: move it to another
 * week, change its periods, move it up or down in its week, or remove
 * it, which asks once first. Works with the keyboard as well as the
 * mouse, so it is the way to move things on a phone.
 */
export function ItemMenu({
    item,
    weeks,
    items,
    weekly,
    canMoveUp,
    canMoveDown,
    onMove,
    onPeriods,
    onShift,
    onRemove,
    onClose,
}: {
    item: Item;
    weeks: Week[];
    items: Item[];
    weekly: number;
    canMoveUp: boolean;
    canMoveDown: boolean;
    onMove: (week: number | null) => void;
    onPeriods: (periods: number) => void;
    onShift: (direction: 'up' | 'down') => void;
    onRemove: () => void;
    onClose: () => void;
}) {
    const [view, setView] = useState<'menu' | 'weeks' | 'remove'>('menu');
    const root = useRef<HTMLDivElement>(null);
    const [place, setPlace] = useState<{ top: number; left: number } | null>(
        null,
    );

    // Pinned to the screen under the sub-topic, so a table that scrolls
    // sideways on small screens never clips it.
    useLayoutEffect(() => {
        const anchor = root.current?.parentElement;

        if (!anchor) {
            return;
        }

        const follow = () => {
            const box = anchor.getBoundingClientRect();
            const width = root.current?.offsetWidth ?? 260;
            const height = root.current?.offsetHeight ?? 0;
            const below = box.bottom + 4;

            setPlace({
                left: Math.max(
                    8,
                    Math.min(box.left, window.innerWidth - width - 8),
                ),
                top:
                    below + height > window.innerHeight - 8 && box.top > height
                        ? box.top - height - 4
                        : below,
            });
        };
        follow();
        window.addEventListener('scroll', follow, true);
        window.addEventListener('resize', follow);

        return () => {
            window.removeEventListener('scroll', follow, true);
            window.removeEventListener('resize', follow);
        };
    }, [view]);

    useEffect(() => {
        root.current
            ?.querySelector<HTMLElement>('[role="menuitem"], button')
            ?.focus();
    }, [view]);

    useEffect(() => {
        const outside = (event: MouseEvent) => {
            if (
                event.target instanceof Node &&
                !(root.current?.parentElement ?? root.current)?.contains(
                    event.target,
                )
            ) {
                onClose();
            }
        };
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                if (view === 'menu') {
                    onClose();
                } else {
                    setView('menu');
                }
            }
        };
        document.addEventListener('mousedown', outside);
        document.addEventListener('keydown', escape);

        return () => {
            document.removeEventListener('mousedown', outside);
            document.removeEventListener('keydown', escape);
        };
    }, [onClose, view]);

    function arrows(event: React.KeyboardEvent<HTMLDivElement>) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') {
            return;
        }

        event.preventDefault();
        const entries = [
            ...(root.current?.querySelectorAll<HTMLElement>(
                '[role="menuitem"]:not([disabled])',
            ) ?? []),
        ];
        const at = entries.indexOf(document.activeElement as HTMLElement);
        const next =
            event.key === 'ArrowDown'
                ? entries[(at + 1) % entries.length]
                : entries[(at - 1 + entries.length) % entries.length];
        next?.focus();
    }

    const own = item.added;
    const taught = item.taught_on !== null;

    return (
        <div
            ref={root}
            role="menu"
            aria-label={itemLabel(item)}
            onKeyDown={arrows}
            onClick={(event) => event.stopPropagation()}
            style={place ?? { visibility: 'hidden' }}
            className="fixed z-40 flex w-[260px] flex-col rounded-lg border border-solid border-border bg-white p-1 shadow-lg"
        >
            <p className="px-3 pt-2 pb-1 font-mono text-[11px] tracking-[0.04em] text-text-muted uppercase">
                {itemLabel(item)} ·{' '}
                {t(item.periods === 1 ? ':count period' : ':count periods', {
                    count: item.periods,
                })}
            </p>

            {view === 'menu' && (
                <>
                    <button
                        type="button"
                        role="menuitem"
                        disabled={taught && item.week !== null}
                        onClick={() => setView('weeks')}
                        className={`${rowClass} disabled:opacity-40`}
                    >
                        {t('Move to week')}
                        <span aria-hidden>›</span>
                    </button>
                    <div className="flex h-9 items-center justify-between gap-3 px-3 text-[13px] text-text">
                        {t('Periods')}
                        <span className="flex items-center gap-1">
                            <button
                                type="button"
                                role="menuitem"
                                aria-label={t('One period less')}
                                disabled={item.periods <= 1}
                                onClick={() => onPeriods(item.periods - 1)}
                                className="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface disabled:opacity-40"
                            >
                                −
                            </button>
                            <span className="w-5 text-center font-mono">
                                {item.periods}
                            </span>
                            <button
                                type="button"
                                role="menuitem"
                                aria-label={t('One period more')}
                                disabled={item.periods >= 30}
                                onClick={() => onPeriods(item.periods + 1)}
                                className="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface disabled:opacity-40"
                            >
                                +
                            </button>
                        </span>
                    </div>
                    {item.week !== null && (
                        <div className="flex h-9 items-center justify-between gap-3 px-3 text-[13px] text-text">
                            {t('Up / down in the week')}
                            <span className="flex items-center gap-1">
                                <button
                                    type="button"
                                    role="menuitem"
                                    aria-label={t('Move up')}
                                    disabled={!canMoveUp}
                                    onClick={() => onShift('up')}
                                    className="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface disabled:opacity-40"
                                >
                                    ↑
                                </button>
                                <button
                                    type="button"
                                    role="menuitem"
                                    aria-label={t('Move down')}
                                    disabled={!canMoveDown}
                                    onClick={() => onShift('down')}
                                    className="flex h-7 w-7 items-center justify-center rounded-md hover:bg-surface disabled:opacity-40"
                                >
                                    ↓
                                </button>
                            </span>
                        </div>
                    )}
                    {(item.week !== null || own) && (
                        <>
                            <span className="my-1 h-px bg-border" />
                            <button
                                type="button"
                                role="menuitem"
                                disabled={taught}
                                onClick={() => setView('remove')}
                                className={`${rowClass} text-danger disabled:opacity-40`}
                            >
                                {own && item.week === null
                                    ? t('Delete this sub-topic')
                                    : t('Remove from this week')}
                            </button>
                            {taught && (
                                <p className="px-3 pt-1 pb-2 text-[12px] leading-4 text-text-muted">
                                    {t(
                                        'Already taught, so it stays in its week.',
                                    )}
                                </p>
                            )}
                        </>
                    )}
                </>
            )}

            {view === 'weeks' && (
                <>
                    <button
                        type="button"
                        role="menuitem"
                        onClick={() => setView('menu')}
                        className={`${rowClass} text-text-muted`}
                    >
                        <span>‹ {t('Back')}</span>
                    </button>
                    <div className="flex max-h-[280px] flex-col overflow-y-auto">
                        {weeks.map((week) => {
                            const load = weekLoad(
                                week,
                                items,
                                weekly,
                                item.periods,
                            );
                            const here = week.week === item.week;

                            return (
                                <button
                                    key={week.week}
                                    type="button"
                                    role="menuitem"
                                    disabled={here}
                                    onClick={() => onMove(week.week)}
                                    className={`${rowClass} ${load.state === 'fits' && !here ? 'font-medium' : ''} disabled:opacity-50`}
                                >
                                    <span>
                                        {t('Week :week', { week: week.week })}
                                        {week.free && (
                                            <span className="text-text-muted">
                                                {' '}
                                                · {week.free}
                                            </span>
                                        )}
                                    </span>
                                    <span
                                        className={`font-mono text-[12px] ${
                                            load.state === 'fits'
                                                ? 'text-success'
                                                : load.state === 'free'
                                                  ? 'text-text-muted'
                                                  : 'text-warning-text'
                                        }`}
                                    >
                                        {here
                                            ? t('here')
                                            : load.state === 'free'
                                              ? t(LOAD_LABELS.free)
                                              : `${weekly > 0 ? `${load.used}/${weekly} · ` : ''}${t(LOAD_LABELS[load.state])}`}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                    {item.week !== null && (
                        <>
                            <span className="my-1 h-px bg-border" />
                            <button
                                type="button"
                                role="menuitem"
                                onClick={() => onMove(null)}
                                className={rowClass}
                            >
                                {t('Back to “Not placed”')}
                            </button>
                        </>
                    )}
                </>
            )}

            {view === 'remove' && (
                <div className="flex flex-col gap-3 p-3">
                    <p className="text-[13px] leading-[19px] text-text">
                        {own
                            ? t(
                                  'Delete “:label”? It is your own sub-topic, so it goes for good.',
                                  { label: itemLabel(item) },
                              )
                            : t(
                                  'Take “:label” out of week :week? It goes back to “Not placed”, so you can put it in another week.',
                                  {
                                      label: itemLabel(item),
                                      week: item.week ?? '',
                                  },
                              )}
                    </p>
                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            onClick={() => setView('menu')}
                            className="flex h-8 items-center rounded-md border border-solid border-border px-3 text-[13px] font-medium text-text hover:bg-surface"
                        >
                            {t('Cancel')}
                        </button>
                        <button
                            type="button"
                            onClick={onRemove}
                            className="flex h-8 items-center rounded-md bg-danger px-3 text-[13px] font-semibold text-white hover:opacity-90"
                        >
                            {own ? t('Delete') : t('Remove')}
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
