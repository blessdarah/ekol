import { router } from '@inertiajs/react';
import {
    add,
    fill,
    place,
    remove,
    shift,
    tick,
} from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { type Item, type Week } from '../ui';

export interface PlanScheme {
    id: string;
    subject: string | null;
    class: string | null;
    status: string;
    weekly_periods: number;
    submitted_at: string | null;
    approved_at: string | null;
}

export interface HistoryEvent {
    on: string;
    action: string;
    by: string | null;
    note: string | null;
}

/** Something the teacher just did that one click can put back. */
export interface Undo {
    message: string;
    run: () => void;
}

type Errors = (errors: Record<string, string>) => void;

const keep = { preserveScroll: true, preserveState: true } as const;

/**
 * Every change to the plan goes straight to the server: there is no
 * separate save, so a teacher never loses a move.
 */
export function planActions(schemeId: string, onError: Errors) {
    const options = { ...keep, onError };

    return {
        place(item: Item, week: number | null) {
            router.patch(
                place.url({ scheme: schemeId, item: item.id }),
                { week },
                options,
            );
        },
        periods(item: Item, periods: number) {
            router.patch(
                place.url({ scheme: schemeId, item: item.id }),
                { periods },
                options,
            );
        },
        shift(item: Item, direction: 'up' | 'down') {
            router.patch(
                shift.url({ scheme: schemeId, item: item.id }),
                { direction },
                options,
            );
        },
        remove(item: Item) {
            router.delete(
                remove.url({ scheme: schemeId, item: item.id }),
                options,
            );
        },
        fill(
            week: number,
            items: string[],
            onSuccess: () => void,
            onFailure: Errors = onError,
        ) {
            router.post(
                fill.url({ scheme: schemeId, week }),
                { items },
                { ...keep, onSuccess, onError: onFailure },
            );
        },
        add(
            data: {
                topic: string;
                name: string | null;
                periods: number;
                week: number | null;
            },
            onSuccess?: () => void,
            onFailure: Errors = onError,
        ) {
            router.post(add.url(schemeId), data, {
                ...keep,
                onSuccess,
                onError: onFailure,
            });
        },
        tick(item: Item, taught: boolean) {
            router.patch(
                tick.url({ scheme: schemeId, item: item.id }),
                { taught },
                options,
            );
        },
    };
}

export type PlanActions = ReturnType<typeof planActions>;

/** Periods planned in a week. */
export function periodsIn(items: Item[], week: number): number {
    return items
        .filter((item) => item.week === week)
        .reduce((sum, item) => sum + item.periods, 0);
}

/**
 * How a week would take one more sub-topic: kept free for tests,
 * already full, room for it, or over once it is in.
 */
export function weekLoad(
    week: Week,
    items: Item[],
    weekly: number,
    adding = 0,
): { used: number; state: 'free' | 'full' | 'fits' | 'over' } {
    const used = periodsIn(items, week.week);

    if (week.free) {
        return { used, state: 'free' };
    }

    if (weekly === 0) {
        return { used, state: 'fits' };
    }

    if (used >= weekly) {
        return { used, state: 'full' };
    }

    return { used, state: used + adding <= weekly ? 'fits' : 'over' };
}

export const HISTORY_ACTIONS: Record<string, string> = {
    opened: 'opened by the school',
    started: 'started',
    submitted: 'submitted',
    withdrawn: 'taken back to edit',
    approved: 'approved',
    changes_requested: 'changes asked for',
    reopened: 'changed after approval',
    note: 'note',
    closed: 'closed with the term',
};
